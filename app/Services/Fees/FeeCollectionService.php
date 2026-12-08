<?php

namespace App\Services\Fees;

use App\Models\FeeFineWaiver;
use App\Models\FeePayment;
use App\Models\FeePaymentItem;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and voids fee payments at the counter.
 *
 * All amounts are decided server-side from the selected fee heads; the client
 * only says which heads and how much fee / late fine to take on each. Everything
 * is written in one transaction with the affected rows locked, so a failure or a
 * concurrent payment can never leave a head over-paid or half-recorded.
 */
class FeeCollectionService
{
    public const SPLIT_MODE = 'Split (Mixed)';

    /** Tender keys accepted for split payments => label stored on the split row. */
    public const TENDERS = [
        'cash' => 'Cash',
        'upi' => 'UPI / QR',
        'card' => 'Card / POS',
        'cheque' => 'Cheque',
        'bank' => 'Bank Transfer',
        'wallet' => 'Wallet',
    ];

    /** Split tender label => cashier shift column. */
    private const TENDER_SHIFT_COLUMNS = [
        'cash' => 'expected_cash',
        'upi' => 'expected_upi',
        'card' => 'expected_card',
        'cheque' => 'expected_cheque',
        'bank' => 'expected_bank',
    ];

    private const SHIFT_COLUMNS = ['expected_cash', 'expected_upi', 'expected_card', 'expected_bank', 'expected_cheque', 'expected_other'];

    /**
     * Maps what was typed or imported ("cash", "UPI", "qr/upi", "Credit Card"…) to
     * one of config('fees.payment_modes') or the split mode. Unknown text is returned
     * trimmed so the caller can refuse it.
     */
    public static function normaliseMode(?string $mode): string
    {
        $raw = trim((string) $mode);
        $key = preg_replace('/[^a-z]+/', '', strtolower($raw));
        if ($key === '') {
            return 'Cash';
        }

        foreach (array_keys(config('fees.payment_modes')) as $known) {
            if (preg_replace('/[^a-z]+/', '', strtolower($known)) === $key) {
                return $known;
            }
        }

        return match (true) {
            str_starts_with($key, 'split') => self::SPLIT_MODE,
            in_array($key, ['upi', 'qr', 'upiqr', 'qrupi', 'gpay', 'phonepe', 'paytm'], true) => 'QR / UPI',
            in_array($key, ['card', 'pos', 'cardpos', 'creditcard', 'debitcard'], true) => 'Card / POS',
            in_array($key, ['bank', 'neft', 'imps', 'rtgs', 'banktransfer', 'onlinetransfer'], true) => 'Bank Transfer',
            in_array($key, ['cheque', 'check', 'dd', 'demanddraft'], true) => 'Cheque',
            default => $raw,
        };
    }

    public function __construct(
        private ReceiptNumberGenerator $receipts,
        private LateFineCalculator $fines,
        private AccountsPoster $accounts,
        private FeeCredit $credit,
    ) {
    }

    /**
     * @param  array<int|string, float|string|array{amount?: float|string|null, fine?: float|string|null}>  $items
     *         allocation_id => amount, or allocation_id => ['amount' => fee, 'fine' => late fine]
     * @param  array{
     *     payment_date?: string|null,
     *     payment_mode?: string|null,
     *     transaction_id?: string|null,
     *     remarks?: string|null,
     *     manual_receipt_no?: string|null,
     *     tenders?: array<string, array{amount: float|string|null, reference?: string|null}>,
     *     fine_waiver_reason?: string|null,
     *     fine_waiver_note?: string|null,
     *     send_whatsapp?: bool,
     *     received_by?: int|null,
     *     idempotency_key?: string|null,
     *     skip_shift?: bool,
     *     skip_accounts?: bool,          do not post to Accounts (already in the books)
     *     advance?: float|string|null,   money received beyond the fee items, kept as fee credit
     * }  $data
     */
    public function collect(Student $student, array $items, array $data = []): FeePayment
    {
        // The same form submitted twice (double click, back button, retry) records one receipt.
        $key = trim((string) ($data['idempotency_key'] ?? '')) ?: null;
        if ($key && $existing = FeePayment::withVoided()->where('idempotency_key', $key)->where('student_id', $student->id)->first()) {
            return $existing;
        }

        try {
            return $this->record($student, $items, $data, $key);
        } catch (\Illuminate\Database\QueryException $e) {
            if (!str_contains(strtolower($e->getMessage()), 'unique') && !str_contains(strtolower($e->getMessage()), 'duplicate')) {
                throw $e;
            }
            // A concurrent submit with the same key won the race.
            if ($key && $existing = FeePayment::withVoided()->where('idempotency_key', $key)->first()) {
                if ((int) $existing->student_id !== (int) $student->id) {
                    throw ValidationException::withMessages(['idempotency_key' => 'Duplicate payment token mismatch. Refresh the page and try again.']);
                }
                return $existing;
            }
            if (!empty($data['manual_receipt_no'])) {
                throw ValidationException::withMessages(['school_receipt_no' => "School receipt no. {$data['manual_receipt_no']} is already used."]);
            }
            throw $e;
        }
    }

    private function record(Student $student, array $items, array $data, ?string $key): FeePayment
    {
        $advance = round((float) ($data['advance'] ?? 0), 2);
        if ($advance < 0) {
            throw ValidationException::withMessages(['advance' => 'The advance cannot be negative.']);
        }
        // An advance on its own (no fee items) is fine; otherwise at least one item must be paid.
        $items = ($advance > 0 && empty($items)) ? [] : $this->normaliseItems($items);
        $tenders = $this->normaliseTenders($data['tenders'] ?? []);
        $total = round(array_sum(array_map(fn ($i) => $i['amount'] + $i['fine'], $items)) + $advance, 2);

        $mode = self::normaliseMode($data['payment_mode'] ?? 'Cash');

        if (!empty($tenders)) {
            if (isset($tenders['wallet'])) {
                throw ValidationException::withMessages([
                    'tender_wallet' => 'Wallet payments are not available for school fees yet.',
                ]);
            }
            $tendered = round(array_sum(array_column($tenders, 'amount')), 2);
            if (abs($tendered - $total) >= 0.01) {
                throw ValidationException::withMessages([
                    'tenders' => sprintf('Split amounts add up to ₹%s but the payment is ₹%s.', number_format($tendered, 2), number_format($total, 2)),
                ]);
            }
            $mode = self::SPLIT_MODE;
        } elseif ($mode === self::SPLIT_MODE) {
            throw ValidationException::withMessages(['tenders' => 'Enter at least one split payment amount.']);
        } elseif (!array_key_exists($mode, config('fees.payment_modes'))) {
            throw ValidationException::withMessages(['payment_mode' => 'Unknown payment mode.']);
        }

        $waiverReason = ($data['fine_waiver_reason'] ?? null) ?: null;
        $waiverNote = trim((string) ($data['fine_waiver_note'] ?? '')) ?: null;
        if ($waiverReason && $waiverReason !== 'later' && !array_key_exists($waiverReason, FeeFineWaiver::REASONS)) {
            throw ValidationException::withMessages(['fine_waiver_reason' => 'Unknown reason for the late fine.']);
        }
        if ($waiverReason === 'other' && !$waiverNote) {
            throw ValidationException::withMessages(['fine_waiver_note' => 'Write a note when the fine is waived for "Other".']);
        }

        $manualNo = trim((string) ($data['manual_receipt_no'] ?? '')) ?: null;
        if ($manualNo && FeePayment::withVoided()->where('manual_receipt_no', $manualNo)->exists()) {
            throw ValidationException::withMessages(['school_receipt_no' => "School receipt no. {$manualNo} is already used."]);
        }

        $paymentDate = !empty($data['payment_date']) ? Carbon::parse($data['payment_date']) : now();
        $userId = $data['received_by'] ?? null;

        return DB::transaction(function () use ($student, $items, $tenders, $total, $mode, $manualNo, $paymentDate, $data, $userId, $waiverReason, $waiverNote, $key, $advance) {
            if ($advance > 0) {
                // Lock student before allocations (matching FeeCredit::apply) to prevent deadlocks.
                $this->credit->lockStudent($student->id);
            }

            /** @var Collection<int, StudentFeeAllocation> $allocations */
            $allocations = StudentFeeAllocation::with('feeMaster.feeType')
                ->whereIn('id', array_keys($items))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $finesDue = $this->assertPayable($student, $items, $allocations, $paymentDate, $waiverReason, $userId);

            // Bank / gateway money is not cash in anyone's drawer, so it skips the shift.
            $shift = empty($data['skip_shift']) ? $this->openShiftFor($userId) : null;
            if (!$shift && $userId && empty($data['skip_shift']) && config('fees.require_open_shift')) {
                throw ValidationException::withMessages(['shift' => 'Open your cashier shift before taking payments (Fees > Shift Register).']);
            }

            $payment = FeePayment::create([
                'student_id' => $student->id,
                'allocation_id' => count($items) === 1 ? array_key_first($items) : null,
                'invoice_no' => $this->receipts->next(), // numbered when issued, not by the payment date
                'manual_receipt_no' => $manualNo,
                'amount_paid' => $total,
                'advance_amount' => $advance,
                'payment_method' => $mode,
                'transaction_id' => ($data['transaction_id'] ?? null) ?: null,
                'payment_date' => $paymentDate,
                'remarks' => ($data['remarks'] ?? null) ?: 'Counter POS Collection',
                'received_by' => $userId,
                'status' => FeePayment::STATUS_ACTIVE,
                'cashier_shift_id' => $shift?->id,
                'idempotency_key' => $key,
            ]);

            foreach ($items as $allocationId => $line) {
                $allocation = $allocations[$allocationId];

                // Freeze the fine accrued up to the payment date before the fee
                // is reduced, so paying the fee off never erases its fine.
                $this->fines->freeze($allocation, $paymentDate);

                FeePaymentItem::create([
                    'fee_payment_id' => $payment->id,
                    'allocation_id' => $allocationId,
                    'amount' => $line['amount'],
                    'fine' => $line['fine'],
                ]);

                $allocation->paid_amount = round((float) $allocation->paid_amount + $line['amount'], 2);
                $allocation->fine_paid = round((float) $allocation->fine_paid + $line['fine'], 2);

                $shortfall = round($finesDue[$allocationId] - $line['fine'], 2);
                if ($shortfall > 0 && $waiverReason && $waiverReason !== 'later') {
                    FeeFineWaiver::create([
                        'allocation_id' => $allocationId,
                        'fee_payment_id' => $payment->id,
                        'amount' => $shortfall,
                        'reason' => $waiverReason,
                        'note' => $waiverNote,
                        'approved_by' => $userId,
                    ]);
                    $allocation->fine_waived = round((float) $allocation->fine_waived + $shortfall, 2);
                }

                $allocation->syncStatus();
                \App\Services\Fees\FeeLedger::within(
                    ['type' => 'payment', 'fee_payment_id' => $payment->id, 'reference' => $payment->invoice_no, 'user_id' => $userId],
                    fn () => $allocation->save()
                );
            }

            foreach ($tenders as $key => $tender) {
                DB::table('fee_payment_splits')->insert([
                    'fee_payment_id' => $payment->id,
                    'tender_mode' => self::TENDERS[$key],
                    'amount' => $tender['amount'],
                    'reference_no' => $tender['reference'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($shift) {
                $this->adjustShift($shift->id, $this->shiftAmounts($mode, $total, $tenders), +1);
            }

            if ($advance > 0) {
                $this->credit->lockStudent($student->id);
                $this->credit->add($student->id, $advance, 'advance', ['fee_payment_id' => $payment->id, 'note' => "Receipt {$payment->invoice_no}", 'user_id' => $userId]);
            }

            // The receipt and its Accounts entries stand or fall together.
            if (!empty($data['skip_accounts'])) {
                // Past receipts imported from the school's old books are already in its accounts.
                DB::table('fee_payments')->where('id', $payment->id)->update(['accounts_legacy' => true]);
            } else {
                $this->accounts->post($payment);
            }

            if (!empty($data['send_whatsapp'])) {
                $this->queueReceiptDelivery($payment, $student);
            }

            return $payment;
        });
    }

    /**
     * Voids a payment: the receipt stays on record (marked VOID, with who/when/why),
     * its amounts come back off each fee head, waivers made with it are cancelled,
     * and the cashier shift it was taken on is corrected while that shift is open.
     */
    public function void(FeePayment $payment, string $reason, ?string $note, ?int $userId): void
    {
        if (!array_key_exists($reason, FeePayment::VOID_REASONS)) {
            throw ValidationException::withMessages(['revert_reason' => 'Choose a reason for reverting this payment.']);
        }
        if ($reason === 'other' && !trim((string) $note)) {
            throw ValidationException::withMessages(['revert_note' => 'Write a note when the reason is "Other".']);
        }

        DB::transaction(function () use ($payment, $reason, $note, $userId) {
            $payment = FeePayment::withVoided()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->isVoided()) {
                throw ValidationException::withMessages(['revert_reason' => "Receipt {$payment->invoice_no} is already reverted."]);
            }

            $items = $payment->items()->get();
            $waivers = FeeFineWaiver::where('fee_payment_id', $payment->id)->whereNull('voided_at')->get();

            $allocations = StudentFeeAllocation::whereIn('id', $items->pluck('allocation_id')->merge($waivers->pluck('allocation_id')))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                if ($allocation = $allocations[$item->allocation_id] ?? null) {
                    $allocation->paid_amount = max(0, round((float) $allocation->paid_amount - (float) $item->amount, 2));
                    $allocation->fine_paid = max(0, round((float) $allocation->fine_paid - (float) $item->fine, 2));
                }
            }

            foreach ($waivers as $waiver) {
                if ($allocation = $allocations[$waiver->allocation_id] ?? null) {
                    $allocation->fine_waived = max(0, round((float) $allocation->fine_waived - (float) $waiver->amount, 2));
                }
                $waiver->update(['voided_at' => now()]);
            }

            foreach ($allocations as $allocation) {
                $allocation->syncStatus(force: $allocation->isAdjustedAway());
                \App\Services\Fees\FeeLedger::within(
                    ['type' => 'void', 'fee_payment_id' => $payment->id, 'reference' => $payment->invoice_no, 'note' => $reason, 'user_id' => $userId],
                    fn () => $allocation->save()
                );
            }

            if ($payment->cashier_shift_id) {
                $tenders = DB::table('fee_payment_splits')->where('fee_payment_id', $payment->id)->get()
                    ->mapWithKeys(function ($s) {
                        $tKey = array_search($s->tender_mode, self::TENDERS, true);
                        return $tKey !== false ? [$tKey => ['amount' => (float) $s->amount]] : [];
                    })
                    ->all();
                $amounts = $this->shiftAmounts($payment->payment_method, (float) $payment->amount_paid, $tenders);

                $shift = DB::table('cashier_shifts')->where('id', $payment->cashier_shift_id)->lockForUpdate()->first();
                if ($shift && $shift->status === 'open') {
                    $this->adjustShift($shift->id, $amounts, -1);
                } elseif ($shift) {
                    // The shift is closed and its Z-report must not change. The refund
                    // comes out of today's drawer, so the correction lands on the voider's open shift.
                    $applied = $this->openShiftFor($userId);
                    if ($applied) {
                        $this->adjustShift($applied->id, $amounts, -1);
                    }
                    DB::table('fee_shift_adjustments')->insert(array_merge(
                        [
                            'fee_payment_id' => $payment->id,
                            'original_shift_id' => $shift->id,
                            'applied_shift_id' => $applied?->id,
                            'created_by' => $userId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        array_map(fn ($a) => -$a, $amounts)
                    ));
                }
            }

            $advance = round((float) $payment->advance_amount, 2);
            if ($advance > 0) {
                $this->credit->lockStudent((int) $payment->student_id);
                if ($advance - $this->credit->balance((int) $payment->student_id) > 0.009) {
                    throw ValidationException::withMessages(['revert_reason' => sprintf('₹%s of this receipt was kept as fee credit, and that credit has been used or refunded. Revert that first.', number_format($advance, 2))]);
                }
                $this->credit->add((int) $payment->student_id, -$advance, 'advance_reversed', ['fee_payment_id' => $payment->id, 'note' => "Receipt {$payment->invoice_no} reverted", 'user_id' => $userId]);
            }

            $this->accounts->reverse($payment);

            $payment->update([
                'status' => FeePayment::STATUS_VOIDED,
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
                'void_note' => $note ?: null,
            ]);
        });
    }

    /** @return array<int, array{amount: float, fine: float}> */
    private function normaliseItems(array $items): array
    {
        $clean = [];
        foreach ($items as $allocationId => $line) {
            $allocationId = (int) $allocationId;
            if ($allocationId <= 0) {
                continue;
            }
            $amount = round((float) (is_array($line) ? ($line['amount'] ?? 0) : $line), 2);
            $fine = round((float) (is_array($line) ? ($line['fine'] ?? 0) : 0), 2);

            if ($amount < 0 || $fine < 0) {
                throw ValidationException::withMessages(['fees' => 'Amounts cannot be negative.']);
            }
            if ($amount + $fine <= 0) {
                continue; // a selected head with nothing entered is simply not paid
            }
            $clean[$allocationId]['amount'] = ($clean[$allocationId]['amount'] ?? 0) + $amount;
            $clean[$allocationId]['fine'] = ($clean[$allocationId]['fine'] ?? 0) + $fine;
        }

        if (empty($clean)) {
            throw ValidationException::withMessages(['fees' => 'Select at least one fee item and enter an amount greater than zero.']);
        }

        return $clean;
    }

    /** @return array<string, array{amount: float, reference: string|null}> */
    private function normaliseTenders(array $tenders): array
    {
        $clean = [];
        foreach ($tenders as $key => $tender) {
            if (!array_key_exists($key, self::TENDERS)) {
                continue;
            }
            $amount = round((float) ($tender['amount'] ?? 0), 2);
            if ($amount < 0) {
                throw ValidationException::withMessages(["tender_{$key}" => 'Split amounts cannot be negative.']);
            }
            if ($amount > 0) {
                $clean[$key] = ['amount' => $amount, 'reference' => ($tender['reference'] ?? null) ?: null];
            }
        }

        return $clean;
    }

    /**
     * @return array<int, float> late fine due on each head as of the payment date
     */
    private function assertPayable(Student $student, array $items, Collection $allocations, CarbonInterface $date, ?string $waiverReason, ?int $userId = null): array
    {
        $errors = [];
        $finesDue = [];
        $unresolvedFine = 0.0;

        foreach ($items as $allocationId => $line) {
            $allocation = $allocations[$allocationId] ?? null;

            if (!$allocation || (int) $allocation->student_id !== (int) $student->id) {
                $errors[] = "Fee item #{$allocationId} does not belong to this student.";
                continue;
            }

            $name = $allocation->feeMaster?->feeType?->name ?? "Fee item #{$allocationId}";

            if (($line['amount'] > 0 || $line['fine'] > 0) && \App\Models\AcademicSession::feesLocked($allocation->feeMaster?->session_id)) {
                $errors[] = "{$name}: fees for this session are closed (year-end done), so nothing more can be collected on it.";
                continue;
            }
            $fineDue = $this->fines->due($allocation, $date);
            $finesDue[$allocationId] = $fineDue;

            if ($line['amount'] > 0 && $allocation->isSettled()) {
                $errors[] = "{$name} is already {$allocation->status}.";
            } elseif ($line['amount'] - $allocation->balance > 0.009) {
                $errors[] = sprintf('%s: paying ₹%s but only ₹%s is due.', $name, number_format($line['amount'], 2), number_format($allocation->balance, 2));
            }

            if ($line['fine'] - $fineDue > 0.009) {
                $errors[] = sprintf('%s: late fine entered ₹%s but only ₹%s is due.', $name, number_format($line['fine'], 2), number_format($fineDue, 2));
            }

            $unresolvedFine += max(0, $fineDue - $line['fine']);
        }

        if (!$errors && $unresolvedFine > 0.009) {
            if (!$waiverReason) {
                $errors[] = sprintf('The late fine is ₹%s more than entered. Choose whether to collect it later or waive it.', number_format($unresolvedFine, 2));
            } elseif ($waiverReason !== 'later') {
                $maxWaiver = config('fees.fine_waiver_approval_above');
                if ($maxWaiver !== null && $unresolvedFine > $maxWaiver) {
                    $user = $userId ? \App\Models\User::find($userId) : auth()->user();
                    $canApprove = $user && (
                        \Illuminate\Support\Facades\Gate::forUser($user)->allows('fees.concession.approve') ||
                        in_array($user->role, ['SUPER_ADMIN', 'ADMIN', 'SCHOOL_ADMIN'], true)
                    );

                    if (!$canApprove) {
                        $errors[] = sprintf(
                            'Late fine waiver of ₹%s exceeds the cashier authorization threshold (₹%s). Approval from an administrator or accountant is required.',
                            number_format($unresolvedFine, 2),
                            number_format($maxWaiver, 2)
                        );
                    }
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['fees' => $errors]);
        }

        return $finesDue;
    }

    /** The open shift of the cashier taking the payment, if they have one. */
    private function openShiftFor(?int $userId): ?object
    {
        if (!$userId) {
            return null;
        }

        return DB::table('cashier_shifts')
            ->where('status', 'open')
            ->where('user_id', $userId)
            ->latest('id')
            ->lockForUpdate()
            ->first();
    }

    /** @return array<string, float> shift column => amount */
    private function shiftAmounts(string $mode, float $total, array $tenders): array
    {
        $add = array_fill_keys(self::SHIFT_COLUMNS, 0.0);

        if ($mode === self::SPLIT_MODE) {
            foreach (self::TENDER_SHIFT_COLUMNS as $key => $column) {
                $add[$column] += (float) ($tenders[$key]['amount'] ?? 0);
            }
        } elseif ($column = config("fees.payment_modes.{$mode}")) {
            $add[$column] += $total;
        }

        return $add;
    }

    private function adjustShift(int $shiftId, array $amounts, int $sign): void
    {
        $update = ['updated_at' => now()];
        foreach ($amounts as $column => $amount) {
            if ($amount != 0) {
                $update[$column] = DB::raw("{$column} + " . ($sign * (float) $amount));
            }
        }
        DB::table('cashier_shifts')->where('id', $shiftId)->update($update);
    }

    private function queueReceiptDelivery(FeePayment $payment, Student $student): void
    {
        $phone = $student->guardian?->father_phone ?: $student->guardian?->mother_phone;
        if (!$phone) {
            return;
        }

        // No WhatsApp provider is connected yet, so the receipt is only queued.
        // sent_at holds the time it was queued.
        DB::table('fee_receipt_deliveries')->insert([
            'fee_payment_id' => $payment->id,
            'recipient_phone' => $phone,
            'channel' => 'whatsapp',
            'status' => 'queued',
            'message_id' => null,
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
