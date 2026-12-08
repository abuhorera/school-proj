<?php

namespace App\Services\Fees;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeImport;
use App\Models\FeeMaster;
use App\Models\FeePayment;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Import Center: bring in money that already exists outside this system.
 *
 *  - opening_balances: old dues (become an Arrears-style fee in a chosen session) and advance
 *    credit, one student per row.
 *  - past_receipts: payments already taken (recorded as receipts against the oldest dues; they
 *    do NOT touch Accounts, cashier shifts or bank balances, because those books already exist).
 *
 * Every file is checked first without changing anything (row-level messages), is imported
 * all-or-nothing, and can be rolled back while nothing has been built on top of it.
 */
class FeeImportService
{
    public const MAX_ROWS = 5000;
    public const MAX_BYTES = 2_000_000;

    public const COLUMNS = [
        'opening_balances' => ['required' => ['admission_no'], 'all' => ['admission_no', 'arrears_amount', 'advance_amount', 'note']],
        'past_receipts' => ['required' => ['admission_no', 'amount', 'payment_date'], 'all' => ['admission_no', 'amount', 'payment_date', 'payment_mode', 'school_receipt_no', 'reference']],
    ];

    public function __construct(
        private FeeCollectionService $collector,
        private ExternalPaymentService $external,
        private FeeCredit $credit,
    ) {
    }

    public function template(string $type): string
    {
        $cols = self::COLUMNS[$type]['all'] ?? [];
        $example = match ($type) {
            'opening_balances' => ['YISADM-001', '4500.00', '0.00', 'Previous session bus fee arrears'],
            'past_receipts' => ['YISADM-001', '3000.00', now()->subMonth()->toDateString(), 'Cash', 'BK-1042', ''],
            default => [],
        };

        return implode(',', $cols) . "\r\n" . implode(',', array_map(fn ($v) => str_contains($v, ',') ? '"' . $v . '"' : $v, $example)) . "\r\n";
    }

    // ------------------------------------------------------------------ check (dry run)

    /** Reads and checks a file. Saves the check result, changes no fee data. */
    public function check(string $type, string $filename, string $csv, ?int $sessionId, ?string $dueDate, ?int $userId): FeeImport
    {
        if (!isset(self::COLUMNS[$type])) {
            throw ValidationException::withMessages(['type' => 'Choose what kind of file this is.']);
        }
        if (strlen($csv) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => 'The file is bigger than 2 MB. Split it into smaller files.']);
        }
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv); // Excel's byte-order mark

        if ($type === 'opening_balances') {
            if (!$sessionId || !AcademicSession::whereKey($sessionId)->exists()) {
                throw ValidationException::withMessages(['session_id' => 'Choose the session the old dues belong to.']);
            }
            if (!$dueDate || !strtotime($dueDate)) {
                throw ValidationException::withMessages(['due_date' => 'Enter the date the old dues are payable by.']);
            }
            if (AcademicSession::feesLocked($sessionId)) {
                throw ValidationException::withMessages(['session_id' => 'Fees for that session are closed. Choose a session that is open.']);
            }
        }

        [$rows, $headerError] = $this->parse($csv, $type);
        if ($headerError) {
            throw ValidationException::withMessages(['file' => $headerError]);
        }
        if (!$rows) {
            throw ValidationException::withMessages(['file' => 'The file has a header but no data rows.']);
        }
        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => sprintf('At most %s rows per file (this one has %s).', number_format(self::MAX_ROWS), number_format(count($rows)))]);
        }

        $hash = hash('sha256', $type . '|' . $sessionId . '|' . $dueDate . '|' . $csv);
        $report = $type === 'opening_balances' ? $this->checkOpening($rows) : $this->checkReceipts($rows);

        $already = FeeImport::where('file_hash', $hash)->where('status', FeeImport::IMPORTED)->first();
        if ($already) {
            throw ValidationException::withMessages(['file' => "This exact file was already imported (import #{$already->id}). Importing it again would count the money twice."]);
        }

        $errors = collect($report)->where('status', 'error')->count();
        $total = round(collect($report)->where('status', 'ok')->sum('amount'), 2);

        return FeeImport::create([
            'type' => $type, 'filename' => mb_substr($filename, 0, 200), 'file_hash' => $hash, 'status' => FeeImport::CHECKED,
            'session_id' => $sessionId, 'due_date' => $dueDate ?: null, 'row_count' => count($rows), 'error_count' => $errors,
            'total_amount' => $total, 'payload' => $csv, 'report' => json_encode($report), 'created_by' => $userId,
        ]);
    }

    /** @return array{0: list<array<string, string>>, 1: ?string} rows (with row_no) and a header problem, if any */
    private function parse(string $csv, string $type): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv));
        $header = str_getcsv(array_shift($lines) ?? '');
        $header = array_map(fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))), $header);

        $missing = array_diff(self::COLUMNS[$type]['required'], $header);
        if ($missing) {
            return [[], 'The first line must name the columns. Missing: ' . implode(', ', $missing) . '. Download the template to see the layout.'];
        }
        $unknown = array_diff(array_filter($header), self::COLUMNS[$type]['all']);
        if ($unknown) {
            return [[], 'Unknown column(s): ' . implode(', ', $unknown) . '. Allowed: ' . implode(', ', self::COLUMNS[$type]['all']) . '.'];
        }

        $rows = [];
        foreach ($lines as $i => $line) {
            if (trim($line) === '' || trim(str_replace(',', '', $line)) === '') {
                continue; // blank line
            }
            $cells = str_getcsv($line);
            $row = ['row_no' => $i + 2];
            foreach ($header as $k => $name) {
                if ($name !== '') {
                    $row[$name] = trim((string) ($cells[$k] ?? ''));
                }
            }
            $rows[] = $row;
        }

        return [$rows, null];
    }

    private function checkOpening(array $rows): array
    {
        $students = $this->studentsByAdmission(array_column($rows, 'admission_no'));
        $seen = [];
        $report = [];

        foreach ($rows as $r) {
            $errs = [];
            $adm = $r['admission_no'] ?? '';
            $student = $students[strtolower($adm)] ?? null;
            if ($adm === '') {
                $errs[] = 'No admission number.';
            } elseif (!$student) {
                $errs[] = "No student with admission number {$adm}.";
            } elseif (isset($seen[strtolower($adm)])) {
                $errs[] = "Admission number {$adm} is already on row {$seen[strtolower($adm)]}; one row per student.";
            }
            $seen[strtolower($adm)] ??= $r['row_no'];

            $arrears = $this->money($r['arrears_amount'] ?? '', 'arrears_amount', $errs);
            $advance = $this->money($r['advance_amount'] ?? '', 'advance_amount', $errs);
            if (!$errs && $arrears + $advance <= 0) {
                $errs[] = 'Both amounts are empty or zero; nothing to import.';
            }

            $report[] = [
                'row' => $r['row_no'], 'admission_no' => $adm, 'student' => $student ? trim($student->first_name . ' ' . $student->last_name) : null,
                'status' => $errs ? 'error' : 'ok', 'amount' => $errs ? 0 : round($arrears + $advance, 2),
                'detail' => $errs ? implode(' ', $errs) : trim(($arrears > 0 ? "old dues ₹" . number_format($arrears, 2) : '') . ($arrears > 0 && $advance > 0 ? ' + ' : '') . ($advance > 0 ? "advance credit ₹" . number_format($advance, 2) : '')),
            ];
        }

        return $report;
    }

    private function checkReceipts(array $rows): array
    {
        $students = $this->studentsByAdmission(array_column($rows, 'admission_no'));
        $remaining = [];   // student id => unpaid fees left after the rows above
        $books = [];       // school receipt numbers seen in this file
        $report = [];

        foreach ($rows as $r) {
            $errs = [];
            $adm = $r['admission_no'] ?? '';
            $student = $students[strtolower($adm)] ?? null;
            if (!$student) {
                $errs[] = $adm === '' ? 'No admission number.' : "No student with admission number {$adm}.";
            }

            $amount = $this->money($r['amount'] ?? '', 'amount', $errs);
            if (!$errs && $amount <= 0) {
                $errs[] = 'The amount must be more than zero.';
            }

            $date = null;
            try {
                $date = Carbon::parse($r['payment_date'] ?? '');
                if ($date->isFuture()) {
                    $errs[] = 'The payment date is in the future.';
                }
            } catch (\Throwable $e) {
                $errs[] = 'The payment date is not a valid date (use YYYY-MM-DD).';
            }

            $mode = FeeCollectionService::normaliseMode($r['payment_mode'] ?? '') ;
            if (!array_key_exists($mode, config('fees.payment_modes'))) {
                $errs[] = "Unknown payment mode \"{$r['payment_mode']}\".";
            }

            $book = $r['school_receipt_no'] ?? '';
            if ($book !== '') {
                if (isset($books[strtolower($book)])) {
                    $errs[] = "School receipt no. {$book} is also on row {$books[strtolower($book)]}.";
                } elseif (FeePayment::withVoided()->where('manual_receipt_no', $book)->exists()) {
                    $errs[] = "School receipt no. {$book} is already used by a receipt.";
                }
                $books[strtolower($book)] ??= $r['row_no'];
            }

            if ($student && !$errs) {
                if (!isset($remaining[$student->id])) {
                    $openAllocs = StudentFeeAllocation::with('feeMaster.feeType')
                        ->where('student_id', $student->id)
                        ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
                        ->get()
                        ->filter(fn ($a) => !\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id));
                    $remaining[$student->id] = round($openAllocs->sum(fn ($a) => $a->balance), 2);
                }
                if ($amount - $remaining[$student->id] > 0.009) {
                    $errs[] = sprintf('₹%s is more than the ₹%s this student owes at this point in the file. Import the old dues first.', number_format($amount, 2), number_format(max(0, $remaining[$student->id]), 2));
                } else {
                    $remaining[$student->id] = round($remaining[$student->id] - $amount, 2);
                }
            }

            $report[] = [
                'row' => $r['row_no'], 'admission_no' => $adm, 'student' => $student ? trim($student->first_name . ' ' . $student->last_name) : null,
                'status' => $errs ? 'error' : 'ok', 'amount' => $errs ? 0 : $amount, 'date' => $date?->toDateString(), 'mode' => $mode,
                'book' => $book, 'reference' => $r['reference'] ?? '',
                'detail' => $errs ? implode(' ', $errs) : "₹" . number_format($amount, 2) . " by {$mode} on " . $date->format('d M Y'),
            ];
        }

        return $report;
    }

    // ------------------------------------------------------------------ import

    public function import(FeeImport $import, ?int $userId): FeeImport
    {
        return DB::transaction(function () use ($import, $userId) {
            $import = FeeImport::lockForUpdate()->findOrFail($import->id);
            if ($import->status !== FeeImport::CHECKED) {
                throw ValidationException::withMessages(['import' => "This file is already {$import->status}."]);
            }
            if ($import->error_count > 0) {
                throw ValidationException::withMessages(['import' => "The file still has {$import->error_count} row(s) with problems. Fix them and check the file again."]);
            }
            if (FeeImport::where('file_hash', $import->file_hash)->where('status', FeeImport::IMPORTED)->exists()) {
                throw ValidationException::withMessages(['import' => 'This exact file was already imported.']);
            }

            // Check again against today's data: things may have changed since the check.
            $fresh = $this->check($import->type, $import->filename, $import->payload, $import->session_id, $import->due_date?->toDateString(), $userId);
            $problems = $fresh->error_count;
            $fresh->delete();
            if ($problems) {
                throw ValidationException::withMessages(['import' => "Fee data changed since the check and {$problems} row(s) no longer fit. Check the file again."]);
            }

            [$rows] = $this->parse($import->payload, $import->type);
            $import->type === 'opening_balances' ? $this->importOpening($import, $rows, $userId) : $this->importReceipts($import, $rows, $userId);

            $import->update(['status' => FeeImport::IMPORTED, 'imported_by' => $userId, 'imported_at' => now()]);

            return $import->fresh();
        });
    }

    private function importOpening(FeeImport $import, array $rows, ?int $userId): void
    {
        $session = AcademicSession::findOrFail($import->session_id);
        $schoolId = $session->school_id ?? 1;
        $students = $this->studentsByAdmission(array_column($rows, 'admission_no'));

        $master = null;
        foreach ($rows as $r) {
            $student = $students[strtolower($r['admission_no'])];
            $arrears = (float) $this->parseMoney($r['arrears_amount'] ?? '');
            $advance = (float) $this->parseMoney($r['advance_amount'] ?? '');
            $note = ($r['note'] ?? '') !== '' ? $r['note'] : 'Opening balance import';

            if ($arrears > 0) {
                $master ??= $this->openingMaster($import, $session, $schoolId);
                $a = FeeLedger::within(
                    ['type' => 'charge', 'reference' => "import #{$import->id}", 'note' => $note, 'user_id' => $userId],
                    fn () => StudentFeeAllocation::create([
                        'student_id' => $student->id, 'fee_master_id' => $master->id, 'discount_amount' => 0,
                        'final_amount' => $arrears, 'paid_amount' => 0, 'status' => StudentFeeAllocation::STATUS_UNPAID,
                    ])
                );
                $this->result($import, $r['row_no'], $student->id, 'allocation', $a->id, $arrears);
            }
            if ($advance > 0) {
                $this->credit->lockStudent($student->id);
                $id = $this->credit->add($student->id, $advance, 'advance', ['note' => "Opening credit (import #{$import->id}): {$note}", 'user_id' => $userId]);
                $this->result($import, $r['row_no'], $student->id, 'credit_entry', $id, $advance);
            }
        }
    }

    private function importReceipts(FeeImport $import, array $rows, ?int $userId): void
    {
        $students = $this->studentsByAdmission(array_column($rows, 'admission_no'));

        foreach ($rows as $r) {
            $student = $students[strtolower($r['admission_no'])];
            $amount = (float) $this->parseMoney($r['amount']);
            [$lines, $leftover] = $this->external->splitDues($student, $amount);
            if ($leftover > 0.009) {
                throw ValidationException::withMessages(['import' => "Row {$r['row_no']}: ₹" . number_format($amount, 2) . ' is more than the student owes.']);
            }

            $payment = $this->collector->collect($student, array_map(fn ($v) => ['amount' => $v, 'fine' => 0], $lines), [
                'payment_date' => Carbon::parse($r['payment_date'])->toDateString(),
                'payment_mode' => FeeCollectionService::normaliseMode($r['payment_mode'] ?? ''),
                'transaction_id' => ($r['reference'] ?? '') ?: null,
                'manual_receipt_no' => ($r['school_receipt_no'] ?? '') ?: null,
                'remarks' => "Imported past receipt (import #{$import->id})",
                'received_by' => $userId,
                'skip_shift' => true,
                'skip_accounts' => true,   // these payments are already in the school's books
                'fine_waiver_reason' => 'later',
                'idempotency_key' => "import-{$import->id}-{$r['row_no']}",
            ]);
            $this->result($import, $r['row_no'], $student->id, 'payment', $payment->id, $amount);
        }
    }

    // ------------------------------------------------------------------ rollback

    /** Undoes an import if nothing has been built on it. Returns how many records were undone. */
    public function rollback(FeeImport $import, string $note, ?int $userId): int
    {
        if (mb_strlen(trim($note)) < 3) {
            throw ValidationException::withMessages(['note' => 'Write why the import is being undone.']);
        }

        return DB::transaction(function () use ($import, $note, $userId) {
            $import = FeeImport::lockForUpdate()->findOrFail($import->id);
            if ($import->status !== FeeImport::IMPORTED) {
                throw ValidationException::withMessages(['import' => 'Only an imported file can be undone.']);
            }

            $results = DB::table('fee_import_results')->where('import_id', $import->id)->orderByDesc('id')->get();
            if ($import->session_id && \App\Models\AcademicSession::feesLocked($import->session_id)) {
                throw ValidationException::withMessages(['import' => 'Fees for this import\'s session are closed (year-end done), so it cannot be undone.']);
            }
            $blockers = [];

            foreach ($results as $res) {
                if ($res->result_type === 'allocation') {
                    $a = StudentFeeAllocation::with('feeMaster')->find($res->result_id);
                    if ($a && \App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id)) {
                        $blockers[] = "Row {$res->row_no}: fees for that session are closed (year-end done).";
                    } elseif ($a && ((float) $a->paid_amount > 0 || (float) $a->discount_amount > 0 || $a->status !== StudentFeeAllocation::STATUS_UNPAID
                        || abs((float) $a->final_amount - (float) $res->amount) > 0.009 || (float) $a->fine_paid > 0 || (float) $a->fine_waived > 0)) {
                        $blockers[] = "Row {$res->row_no}: the imported old dues have been paid on, changed or written off since.";
                    }
                } elseif ($res->result_type === 'credit_entry') {
                    if ($this->credit->balance((int) $res->student_id) + 0.009 < (float) $res->amount) {
                        $blockers[] = "Row {$res->row_no}: the imported credit has been used or refunded since.";
                    }
                } elseif ($res->result_type === 'payment') {
                    $p = FeePayment::with(['items.allocation.feeMaster', 'allocation.feeMaster'])->find($res->result_id);
                    if ($p) {
                        foreach ($p->items as $item) {
                            if (\App\Models\AcademicSession::feesLocked($item->allocation?->feeMaster?->session_id)) {
                                $blockers[] = "Row {$res->row_no}: receipt {$p->invoice_no} belongs to a closed session.";
                                break;
                            }
                        }
                    }
                }
            }
            if ($blockers) {
                throw ValidationException::withMessages(['import' => array_slice($blockers, 0, 5)]);
            }

            $undone = 0;
            foreach ($results as $res) {
                switch ($res->result_type) {
                    case 'allocation':
                        if ($a = StudentFeeAllocation::find($res->result_id)) {
                            FeeLedger::within(['type' => 'removal', 'reference' => "import #{$import->id}", 'note' => 'Import undone', 'user_id' => $userId], fn () => $a->delete());
                        }
                        break;
                    case 'credit_entry':
                        $this->credit->lockStudent((int) $res->student_id);
                        $this->credit->add((int) $res->student_id, -(float) $res->amount, 'advance_reversed', ['note' => "Import #{$import->id} undone", 'user_id' => $userId]);
                        break;
                    case 'payment':
                        $payment = FeePayment::withVoided()->find($res->result_id);
                        if ($payment && !$payment->isVoided()) {
                            $this->collector->void($payment, 'other', "Import #{$import->id} undone: {$note}", $userId);
                        }
                        break;
                }
                $undone++;
            }

            $import->update(['status' => FeeImport::ROLLED_BACK, 'rolled_back_by' => $userId, 'rolled_back_at' => now(), 'rollback_note' => mb_substr(trim($note), 0, 500)]);

            return $undone;
        });
    }

    // ------------------------------------------------------------------ helpers

    private function openingMaster(FeeImport $import, AcademicSession $session, int $schoolId): FeeMaster
    {
        $head = FeeHead::firstOrCreate(['name' => 'Opening balance'], ['school_id' => $schoolId, 'description' => 'Dues brought in from before this system', 'is_active' => true]);
        $group = FeeGroup::create(['school_id' => $schoolId, 'session_id' => $session->id, 'name' => "Opening balances (import #{$import->id})", 'description' => 'Created by the Import Center. Amounts differ for every student.']);
        $type = FeeType::create(['fee_group_id' => $group->id, 'fee_head_id' => $head->id, 'name' => 'Opening dues']);

        return FeeMaster::create([
            'school_id' => $schoolId, 'session_id' => $session->id, 'fee_type_id' => $type->id, 'class_id' => null,
            'amount' => 0, 'due_date' => $import->due_date?->toDateString(), 'fine_amount' => 0, 'is_arrears' => true,
        ]);
    }

    private function result(FeeImport $import, int $row, int $studentId, string $type, int $id, float $amount): void
    {
        DB::table('fee_import_results')->insert([
            'import_id' => $import->id, 'row_no' => $row, 'student_id' => $studentId, 'result_type' => $type, 'result_id' => $id,
            'amount' => round($amount, 2), 'created_at' => now(),
        ]);
    }

    /** @return array<string, Student> lower-case admission number => student */
    private function studentsByAdmission(array $numbers): array
    {
        $numbers = array_values(array_unique(array_filter(array_map('trim', $numbers))));
        $found = [];
        foreach (array_chunk($numbers, 400) as $chunk) {
            $lower = array_values(array_unique(array_map('strtolower', $chunk)));
            $placeholders = implode(',', array_fill(0, count($lower), '?'));
            foreach (Student::whereRaw("LOWER(admission_no) IN ({$placeholders})", $lower)->get() as $s) {
                $found[strtolower($s->admission_no)] = $s;
            }
        }

        return $found;
    }

    private function money(string $raw, string $name, array &$errs): float
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0.0;
        }
        $v = $this->parseMoney($raw);
        if ($v === null) {
            $errs[] = "{$name} \"{$raw}\" is not a number.";

            return 0.0;
        }
        if ($v < 0) {
            $errs[] = "{$name} cannot be negative.";

            return 0.0;
        }
        if ($v > 10_000_000) {
            $errs[] = "{$name} is unreasonably large.";

            return 0.0;
        }

        return round($v, 2);
    }

    private function parseMoney(string $raw): ?float
    {
        $clean = str_replace([',', '₹', ' '], '', trim($raw));

        return $clean === '' ? 0.0 : (is_numeric($clean) ? (float) $clean : null);
    }
}
