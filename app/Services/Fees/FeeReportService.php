<?php

namespace App\Services\Fees;

use App\Models\FeeConcessionRequest;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fee reports. Every report has the same shape so the page and the CSV export share it:
 *   ['title' => string, 'columns' => [label, ...], 'rows' => [[cell, ...], ...], 'totals' => [cell, ...]|null,
 *    'money' => [column indexes shown as rupees]]
 *
 * Collection reports cover receipts dated in [from, to] and leave reverted receipts out, so the
 * totals of "by head", "by class", "by cashier" and "by mode" all equal the same receipts total.
 */
class FeeReportService
{
    public const REPORTS = [
        'heads' => 'Collection by fee head',
        'classes' => 'Collection by class',
        'cashiers' => 'Collection by cashier',
        'modes' => 'Collection by payment mode',
        'concessions' => 'Concession register',
        'fines' => 'Late fine register',
        'outstanding' => 'Outstanding by class (as on today)',
        'receipts' => 'All receipts',
    ];

    public function __construct(private LateFineCalculator $fines)
    {
    }

    /**
     * @param  array{from: Carbon, to: Carbon, class_id?: ?int, cashier_id?: ?int, mode?: ?string}  $f
     */
    public function build(string $key, array $f): array
    {
        return match ($key) {
            'heads' => $this->byHead($f),
            'classes' => $this->byClass($f),
            'cashiers' => $this->byCashier($f),
            'modes' => $this->byMode($f),
            'concessions' => $this->concessions($f),
            'fines' => $this->fineRegister($f),
            'outstanding' => $this->outstanding($f),
            'receipts' => $this->receipts($f),
            default => throw new \InvalidArgumentException("Unknown report {$key}"),
        };
    }

    /** Receipts counted in the collection reports. @return Collection<int, object> */
    public function payments(array $f): Collection
    {
        $q = DB::table('fee_payments')->where('status', '!=', FeePayment::STATUS_VOIDED)
            ->whereDate('payment_date', '>=', $f['from']->toDateString())->whereDate('payment_date', '<=', $f['to']->toDateString());

        if (!empty($f['cashier_id'])) {
            $q->where('received_by', $f['cashier_id']);
        }
        if (!empty($f['mode'])) {
            $q->where('payment_method', $f['mode']);
        }
        if (!empty($f['class_id'])) {
            $q->whereIn('student_id', $this->studentIdsOfClass((int) $f['class_id']));
        }

        return $q->orderBy('payment_date')->orderBy('id')->get(['id', 'student_id', 'invoice_no', 'manual_receipt_no', 'amount_paid', 'advance_amount', 'payment_method', 'payment_date', 'received_by', 'transaction_id']);
    }

    // ------------------------------------------------------------------ collection reports

    private function byHead(array $f): array
    {
        $payments = $this->payments($f);
        $ids = $payments->pluck('id');

        $lines = $ids->isEmpty() ? collect() : DB::table('fee_payment_items as i')
            ->join('student_fee_allocations as a', 'a.id', '=', 'i.allocation_id')
            ->join('fee_masters as m', 'm.id', '=', 'a.fee_master_id')
            ->join('fee_types as t', 't.id', '=', 'm.fee_type_id')
            ->leftJoin('fee_heads as h', 'h.id', '=', 't.fee_head_id')
            ->whereIn('i.fee_payment_id', $ids)
            ->groupBy(DB::raw('COALESCE(h.name, t.name)'))
            ->selectRaw('COALESCE(h.name, t.name) as head, SUM(i.amount) as fee, SUM(i.fine) as fine, COUNT(DISTINCT i.fee_payment_id) as receipts')
            ->orderByRaw('SUM(i.amount) DESC')->get();

        $rows = $lines->map(fn ($l) => [$l->head, (int) $l->receipts, round((float) $l->fee, 2)])->all();
        $fine = round((float) $lines->sum('fine'), 2);
        if ($fine > 0) {
            $rows[] = ['Late fine', null, $fine];
        }
        $advance = round((float) $payments->sum('advance_amount'), 2);
        if ($advance > 0) {
            $rows[] = ['Advance kept as fee credit', $payments->where('advance_amount', '>', 0)->count(), $advance];
        }
        $total = round((float) $payments->sum('amount_paid'), 2);
        $shown = round(array_sum(array_column($rows, 2)), 2);
        if (abs($total - $shown) > 0.009) {
            $rows[] = ['Receipts not split by fee (older data)', null, round($total - $shown, 2)];
        }

        return $this->shape('Collection by fee head', ['Fee head', 'Receipts', 'Amount'], $rows, ['Total', $payments->count(), $total], [2]);
    }

    private function byClass(array $f): array
    {
        $payments = $this->payments($f);
        $classes = $this->classNames($payments->pluck('student_id')->unique());

        $rows = $payments->groupBy(fn ($p) => $classes[$p->student_id] ?? 'No class')
            ->map(fn ($g, $name) => [$name, $g->count(), round((float) $g->sum('amount_paid'), 2)])
            ->sortByDesc(fn ($r) => $r[2])->values()->all();

        return $this->shape('Collection by class', ['Class', 'Receipts', 'Amount'], $rows, ['Total', $payments->count(), round((float) $payments->sum('amount_paid'), 2)], [2]);
    }

    private function byCashier(array $f): array
    {
        $payments = $this->payments($f);
        $names = DB::table('users')->whereIn('id', $payments->pluck('received_by')->filter()->unique())->pluck('name', 'id');

        $rows = $payments->groupBy(fn ($p) => $p->received_by ? ($names[$p->received_by] ?? "User #{$p->received_by}") : 'No cashier (online, bank challan or imported)')
            ->map(fn ($g, $name) => [$name, $g->count(), round((float) $g->sum('amount_paid'), 2)])
            ->sortByDesc(fn ($r) => $r[2])->values()->all();

        return $this->shape('Collection by cashier', ['Cashier', 'Receipts', 'Amount'], $rows, ['Total', $payments->count(), round((float) $payments->sum('amount_paid'), 2)], [2]);
    }

    private function byMode(array $f): array
    {
        $payments = $this->payments($f);
        $totals = [];
        $counts = [];

        $splitModes = [FeeCollectionService::SPLIT_MODE, 'Split Tender'];
        $splitIds = $payments->whereIn('payment_method', $splitModes)->pluck('id');
        $splits = $splitIds->isEmpty() ? collect() : DB::table('fee_payment_splits')->whereIn('fee_payment_id', $splitIds)->get(['fee_payment_id', 'tender_mode', 'amount']);

        foreach ($payments->whereNotIn('payment_method', $splitModes) as $p) {
            $totals[$p->payment_method] = ($totals[$p->payment_method] ?? 0) + (float) $p->amount_paid;
            $counts[$p->payment_method] = ($counts[$p->payment_method] ?? 0) + 1;
        }
        foreach ($splits as $s) {
            $totals[$s->tender_mode] = ($totals[$s->tender_mode] ?? 0) + (float) $s->amount;
            $counts[$s->tender_mode] = ($counts[$s->tender_mode] ?? 0) + 1;
        }
        arsort($totals);

        $rows = [];
        foreach ($totals as $mode => $amount) {
            $rows[] = [$mode, $counts[$mode], round($amount, 2)];
        }

        return $this->shape('Collection by payment mode', ['Payment mode', 'Payments', 'Amount'], $rows,
            ['Total', array_sum($counts), round(array_sum($totals), 2)], [2], 'A split receipt is counted once for each part, by the mode of that part.');
    }

    // ------------------------------------------------------------------ registers

    private function concessions(array $f): array
    {
        $rows = FeeConcessionRequest::with(['student', 'discount', 'requester', 'decider'])
            ->where('status', FeeConcessionRequest::APPROVED)
            ->whereDate('decided_at', '>=', $f['from']->toDateString())->whereDate('decided_at', '<=', $f['to']->toDateString())
            ->when(!empty($f['class_id']), fn ($q) => $q->whereIn('student_id', $this->studentIdsOfClass((int) $f['class_id'])))
            ->orderBy('decided_at')->get();

        $out = $rows->map(fn ($c) => [
            $c->decided_at?->format('Y-m-d'), $c->student ? trim($c->student->first_name . ' ' . $c->student->last_name) : '—', $c->student?->admission_no,
            $c->discount?->name ?? '—', $c->reason ?: '—', $c->requester?->name ?? '—', $c->decider?->name ?? '—', round((float) $c->amount, 2),
        ])->all();

        return $this->shape('Concession register', ['Date', 'Student', 'Admission no', 'Concession', 'Reason', 'Asked by', 'Approved by', 'Amount'], $out,
            ['Total', null, null, null, null, null, null, round((float) $rows->sum('amount'), 2)], [7],
            'Concessions given since the register started. Older ones are not listed.');
    }

    private function fineRegister(array $f): array
    {
        $payments = $this->payments($f);
        $collected = $payments->isEmpty() ? 0.0 : (float) DB::table('fee_payment_items')->whereIn('fee_payment_id', $payments->pluck('id'))->sum('fine');

        $waivers = DB::table('fee_fine_waivers as w')
            ->join('student_fee_allocations as a', 'a.id', '=', 'w.allocation_id')->join('students as s', 's.id', '=', 'a.student_id')
            ->leftJoin('users as u', 'u.id', '=', 'w.approved_by')
            ->whereNull('w.voided_at')
            ->whereDate('w.created_at', '>=', $f['from']->toDateString())->whereDate('w.created_at', '<=', $f['to']->toDateString())
            ->when(!empty($f['class_id']), fn ($q) => $q->whereIn('a.student_id', $this->studentIdsOfClass((int) $f['class_id'])))
            ->orderBy('w.created_at')->get(['w.created_at', 's.first_name', 's.last_name', 's.admission_no', 'w.amount', 'w.reason', 'w.note', 'u.name as by_name']);

        $rows = [['Late fine collected in the period', null, null, null, round($collected, 2)]];
        foreach ($waivers as $w) {
            $rows[] = [substr((string) $w->created_at, 0, 10), trim($w->first_name . ' ' . $w->last_name) . ' (' . $w->admission_no . ')',
                \App\Models\FeeFineWaiver::REASONS[$w->reason] ?? $w->reason, trim(($w->note ?: '') . ($w->by_name ? ' — ' . $w->by_name : '')), -round((float) $w->amount, 2)];
        }

        return $this->shape('Late fine register', ['Date', 'Student', 'Reason', 'Note / by', 'Amount'], $rows,
            ['Net fine charged in the period', null, null, null, round($collected - (float) $waivers->sum('amount'), 2)], [4],
            'Collected is a positive amount; waivers are negative.');
    }

    private function outstanding(array $f): array
    {
        $today = now()->toDateString();
        $items = StudentFeeAllocation::with('feeMaster:id,due_date')->whereIn('status', StudentFeeAllocation::OUTSTANDING)->get(['id', 'student_id', 'fee_master_id', 'final_amount', 'paid_amount', 'status'])
            ->filter(fn ($a) => $a->balance > 0);
        $classes = $this->classNames($items->pluck('student_id')->unique());
        $left = Student::whereIn('id', $items->pluck('student_id')->unique())->where('status', '!=', 'active')->pluck('id')->flip();

        $rows = $items->groupBy(fn ($a) => $classes[$a->student_id] ?? 'No class')->map(function ($g, $name) use ($today, $left) {
            $overdue = $g->filter(fn ($a) => $a->feeMaster?->due_date && substr((string) $a->feeMaster->due_date, 0, 10) < $today);

            return [$name, $g->pluck('student_id')->unique()->count(), round($g->sum(fn ($a) => $a->balance), 2), round($overdue->sum(fn ($a) => $a->balance), 2),
                round($g->filter(fn ($a) => isset($left[$a->student_id]))->sum(fn ($a) => $a->balance), 2)];
        })->sortByDesc(fn ($r) => $r[2])->values()->all();

        return $this->shape('Outstanding by class (as on today)', ['Class', 'Students owing', 'Unpaid fees', 'Of which past due date', 'Of which students who left'], $rows,
            ['Total', $items->pluck('student_id')->unique()->count(), round($items->sum(fn ($a) => $a->balance), 2), round(array_sum(array_column($rows, 3)), 2), round(array_sum(array_column($rows, 4)), 2)], [2, 3, 4],
            'Unpaid fee only; late fine is not included. This report ignores the date range.');
    }

    private function receipts(array $f): array
    {
        $payments = $this->payments($f);
        $students = Student::whereIn('id', $payments->pluck('student_id')->unique())->get()->keyBy('id');
        $classes = $this->classNames($payments->pluck('student_id')->unique());
        $names = DB::table('users')->whereIn('id', $payments->pluck('received_by')->filter()->unique())->pluck('name', 'id');

        $rows = $payments->map(fn ($p) => [
            substr((string) $p->payment_date, 0, 10), $p->invoice_no, $p->manual_receipt_no ?: '', ($s = $students[$p->student_id] ?? null) ? trim($s->first_name . ' ' . $s->last_name) : '—',
            $s?->admission_no, $classes[$p->student_id] ?? '—', $p->payment_method, $p->transaction_id ?: '', $names[$p->received_by] ?? '', round((float) $p->amount_paid, 2),
        ])->all();

        return $this->shape('All receipts', ['Date', 'Receipt no', 'School receipt no', 'Student', 'Admission no', 'Class', 'Mode', 'Reference', 'Received by', 'Amount'], $rows,
            ['Total', null, null, null, null, null, null, null, null, round((float) $payments->sum('amount_paid'), 2)], [9]);
    }

    // ------------------------------------------------------------------ helpers

    private function shape(string $title, array $columns, array $rows, ?array $totals, array $money, ?string $note = null): array
    {
        return ['title' => $title, 'columns' => $columns, 'rows' => $rows, 'totals' => $totals, 'money' => $money, 'note' => $note];
    }

    /** @return array<int, string> student id => class name (from the latest enrolment) */
    private function classNames(Collection $studentIds): array
    {
        if ($studentIds->isEmpty()) {
            return [];
        }
        $out = [];
        foreach ($studentIds->chunk(500) as $chunk) {
            foreach (Student::with('latestEnrollment.schoolClass')->whereIn('id', $chunk)->get() as $s) {
                $out[$s->id] = $s->latestEnrollment?->schoolClass?->name ?? 'No class';
            }
        }

        return $out;
    }

    /** @return list<int> */
    private function studentIdsOfClass(int $classId): array
    {
        return Student::whereHas('latestEnrollment', fn ($q) => $q->where('class_id', $classId))->pluck('id')->all();
    }

    /** CSV text (UTF-8 with a byte-order mark so Excel reads ₹ and accents correctly). */
    public function toCsv(array $report): string
    {
        $cell = function ($v) {
            if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $v = "'" . $v; // a spreadsheet must never run a name or note as a formula
            }

            return $v === null ? '' : (is_float($v) ? number_format($v, 2, '.', '') : (string) $v);
        };

        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_map($cell, $report['columns']));
        foreach ($report['rows'] as $row) {
            fputcsv($out, array_map($cell, $row));
        }
        if ($report['totals']) {
            fputcsv($out, array_map($cell, $report['totals']));
        }
        rewind($out);

        return "\xEF\xBB\xBF" . stream_get_contents($out);
    }
}
