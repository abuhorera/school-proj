<?php

namespace App\Services\Fees;

use App\Models\FeePayment;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Facades\DB;

/**
 * Read-only consistency checks over the fee records (FEES_UPGRADE_PLAN V2).
 *
 * Balances on a fee item (paid_amount, fine_paid, status) and the totals on a
 * cashier shift are running figures that the collection service updates next to
 * the receipt rows. This re-adds the receipt rows and reports every place where
 * the running figure and the receipts disagree. It never changes anything.
 */
class FeeReconciler
{
    /** Differences smaller than this are rounding, not drift. */
    private const TOLERANCE = 0.009;

    public const CHECKS = [
        'receipt_total' => 'Receipt total differs from its lines',
        'split_total' => 'Split parts differ from the receipt total',
        'ledger' => "A fee item's amounts differ from its ledger",
        'paid_amount' => "A fee item's paid amount differs from its receipt lines",
        'fine_paid' => "A fee item's fine paid differs from its receipt lines",
        'overpaid' => 'A fee item is paid beyond what is payable',
        'status' => "A fee item's status does not match its amounts",
        'shift_totals' => "A cashier shift's totals differ from its receipts",
        'unknown_mode' => 'Receipt with a payment mode the system does not know',
        'external_unposted' => 'Online or bank money received but not turned into a receipt',
        'credit' => "Fee credit that does not add up",
        'refund' => 'Refund missing from, or different in, Accounts',
        'accounts_posting' => 'Fee receipt missing from, or different in, Accounts',
        'accounts_orphan' => 'Accounts income from a fee receipt that no longer counts',
        'external_link' => 'Online or bank payment linked to a missing or reverted receipt',
    ];

    /**
     * @return array<string, list<array{ref: string, detail: string, url?: string}>> issues per check key (empty = clean)
     */
    public function run(): array
    {
        $issues = array_fill_keys(array_keys(self::CHECKS), []);

        $this->receiptTotals($issues);
        $this->splitTotals($issues);
        $this->ledger($issues);
        $this->allocations($issues);
        $this->shifts($issues);
        $this->modes($issues);
        $this->external($issues);
        $this->accounts($issues);
        $this->credit($issues);

        return $issues;
    }

    public function total(array $issues): int
    {
        return array_sum(array_map('count', $issues));
    }

    private function money(float $v): string
    {
        return '₹' . number_format($v, 2);
    }

    /**
     * The fee ledger records every change to a fee item's money. Its sums must equal the six
     * amounts stored on the item; a difference means the item was changed behind the app's
     * back (raw SQL, manual edit), or a code path skipped the ledger.
     */
    private function ledger(array &$issues): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('fee_ledger_entries')) {
            return;
        }
        $cols = \App\Models\FeeLedgerEntry::COLUMNS;
        $select = collect($cols)->map(fn ($stored, $ledger) => "SUM({$ledger}) as {$ledger}")->implode(', ');
        $sums = DB::table('fee_ledger_entries')->groupBy('allocation_id')->selectRaw("allocation_id, {$select}")->get()->keyBy('allocation_id');

        $label = [
            'final_amount' => 'payable', 'paid_amount' => 'paid', 'discount_amount' => 'concession',
            'fine_assessed' => 'fine charged', 'fine_paid' => 'fine paid', 'fine_waived' => 'fine waived',
        ];
        $seen = [];

        \App\Models\StudentFeeAllocation::query()->with('student:id,first_name,last_name,admission_no')->orderBy('id')->chunkById(500, function ($chunk) use (&$issues, $sums, $cols, $label, &$seen) {
            foreach ($chunk as $a) {
                $seen[$a->id] = true;
                $diffs = [];
                foreach ($cols as $ledger => $stored) {
                    $inLedger = (float) ($sums[$a->id]->{$ledger} ?? 0);
                    if (abs((float) $a->{$stored} - $inLedger) > self::TOLERANCE) {
                        $diffs[] = "{$label[$stored]} is {$this->money((float) $a->{$stored})} on the item but {$this->money($inLedger)} in the ledger";
                    }
                }
                if ($diffs) {
                    $who = trim(($a->student?->first_name ?? '') . ' ' . ($a->student?->last_name ?? '')) . ' (' . ($a->student?->admission_no ?? '?') . ')';
                    $issues['ledger'][] = [
                        'ref' => "Fee item #{$a->id} — {$who}",
                        'detail' => implode('; ', $diffs) . '.',
                        'url' => $a->student ? route('fees.statement', $a->student->id) : null,
                    ];
                }
            }
        });

        // Removed items must net to zero.
        foreach ($sums as $id => $row) {
            if (isset($seen[$id])) {
                continue;
            }
            $net = collect(array_keys($cols))->sum(fn ($c) => abs((float) $row->{$c}));
            if ($net > self::TOLERANCE) {
                $issues['ledger'][] = ['ref' => "Removed fee item #{$id}", 'detail' => 'The item no longer exists but its ledger does not net to zero.'];
            }
        }
    }

    private function receiptTotals(array &$issues): void
    {
        // LEFT JOIN on purpose: a receipt with no lines at all is the worst case of this
        // check, not a row to skip. An inner join can never report a missing row.
        $rows = DB::table('fee_payments as p')
            ->leftJoin('fee_payment_items as i', 'i.fee_payment_id', '=', 'p.id')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
            ->groupBy('p.id', 'p.invoice_no', 'p.amount_paid', 'p.advance_amount')
            ->selectRaw('p.id, p.invoice_no, p.amount_paid, p.advance_amount, COUNT(i.id) as line_count, COALESCE(SUM(i.amount + i.fine), 0) + p.advance_amount as lines')
            ->get();

        foreach ($rows as $r) {
            if (abs((float) $r->amount_paid - (float) $r->lines) <= self::TOLERANCE) {
                continue;
            }

            $detail = (int) $r->line_count === 0
                ? "Receipt says {$this->money((float) $r->amount_paid)} but has no fee lines at all, so it is not against any fee head."
                : "Receipt says {$this->money((float) $r->amount_paid)}, lines add to {$this->money((float) $r->lines)}.";

            $issues['receipt_total'][] = [
                'ref' => $r->invoice_no,
                'detail' => $detail,
                'url' => route('fees.receipt', $r->id),
            ];
        }
    }

    private function splitTotals(array &$issues): void
    {
        $rows = DB::table('fee_payments as p')
            ->leftJoin('fee_payment_splits as s', 's.fee_payment_id', '=', 'p.id')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
            ->groupBy('p.id', 'p.invoice_no', 'p.payment_method', 'p.amount_paid')
            ->havingRaw("p.payment_method IN ('Split (Mixed)', 'Split Tender') OR COUNT(s.id) > 0")
            ->selectRaw('p.id, p.invoice_no, p.amount_paid, COALESCE(SUM(s.amount), 0) as parts')
            ->get();

        foreach ($rows as $r) {
            if (abs((float) $r->amount_paid - (float) $r->parts) > self::TOLERANCE) {
                $issues['split_total'][] = [
                    'ref' => $r->invoice_no,
                    'detail' => "Receipt says {$this->money((float) $r->amount_paid)}, split parts add to {$this->money((float) $r->parts)}.",
                    'url' => route('fees.receipt', $r->id),
                ];
            }
        }
    }

    private function allocations(array &$issues): void
    {
        $paid = DB::table('fee_payment_items as i')
            ->join('fee_payments as p', 'p.id', '=', 'i.fee_payment_id')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
            ->groupBy('i.allocation_id')
            ->selectRaw('i.allocation_id, SUM(i.amount) as amount, SUM(i.fine) as fine')
            ->get()->keyBy('allocation_id');

        // Fee items that predate receipt lines were paid through the old single-head link.
        $viaCredit = DB::table('fee_credit_entries')->whereNotNull('allocation_id')->whereIn('entry_type', ['applied', 'applied_reversed'])
            ->groupBy('allocation_id')->selectRaw('allocation_id, -SUM(amount) as paid')->pluck('paid', 'allocation_id');

        $legacy = DB::table('fee_payments as p')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
            ->whereNotNull('p.allocation_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('fee_payment_items')->whereColumn('fee_payment_items.fee_payment_id', 'p.id'))
            ->groupBy('p.allocation_id')
            ->selectRaw('p.allocation_id, SUM(p.amount_paid) as amount')
            ->pluck('amount', 'allocation_id');

        StudentFeeAllocation::query()->with('student:id,first_name,last_name,admission_no')->orderBy('id')->chunkById(500, function ($chunk) use (&$issues, $paid, $legacy, $viaCredit) {
            foreach ($chunk as $a) {
                $who = trim(($a->student?->first_name ?? '') . ' ' . ($a->student?->last_name ?? '')) . ' (' . ($a->student?->admission_no ?? '?') . ')';
                $ref = "Fee item #{$a->id} — {$who}";
                $url = $a->student ? route('fees.collect', ['admission_no' => $a->student->admission_no]) : null;

                $expectedPaid = (float) ($paid[$a->id]->amount ?? 0) + (float) ($legacy[$a->id] ?? 0) + (float) ($viaCredit[$a->id] ?? 0);
                $expectedFine = (float) ($paid[$a->id]->fine ?? 0);

                if (abs((float) $a->paid_amount - $expectedPaid) > self::TOLERANCE) {
                    $issues['paid_amount'][] = ['ref' => $ref, 'detail' => "Item says paid {$this->money((float) $a->paid_amount)}, receipts add to {$this->money($expectedPaid)}.", 'url' => $url];
                }
                if (abs((float) $a->fine_paid - $expectedFine) > self::TOLERANCE) {
                    $issues['fine_paid'][] = ['ref' => $ref, 'detail' => "Item says fine paid {$this->money((float) $a->fine_paid)}, receipts add to {$this->money($expectedFine)}.", 'url' => $url];
                }
                if ((float) $a->paid_amount - (float) $a->final_amount > self::TOLERANCE) {
                    $issues['overpaid'][] = ['ref' => $ref, 'detail' => "Paid {$this->money((float) $a->paid_amount)} against {$this->money((float) $a->final_amount)} payable.", 'url' => $url];
                }

                $copy = $a->replicate();
                $copy->status = $a->status;
                if (!$a->isAdjustedAway()) {
                    $copy->syncStatus();
                    if ($copy->status !== $a->status) {
                        $issues['status'][] = ['ref' => $ref, 'detail' => "Marked {$a->status} but the amounts say {$copy->status}.", 'url' => $url];
                    }
                }
            }
        });
    }

    private function shifts(array &$issues): void
    {
        $columns = ['expected_cash', 'expected_upi', 'expected_card', 'expected_bank', 'expected_cheque', 'expected_other'];

        $shifts = DB::table('cashier_shifts')->get();
        if ($shifts->isEmpty()) {
            return;
        }

        $payments = DB::table('fee_payments')
            ->where('status', '!=', FeePayment::STATUS_VOIDED)
            ->whereNotNull('cashier_shift_id')
            ->get(['id', 'cashier_shift_id', 'payment_method', 'amount_paid'])
            ->groupBy('cashier_shift_id');

        $splits = DB::table('fee_payment_splits')->get()->groupBy('fee_payment_id');
        $applied = DB::table('fee_shift_adjustments')->whereNotNull('applied_shift_id')->get()->groupBy('applied_shift_id');
        $original = DB::table('fee_shift_adjustments')->get()->groupBy('original_shift_id');
        $refunds = \Illuminate\Support\Facades\Schema::hasTable('fee_refunds')
            ? DB::table('fee_refunds')->where('status', 'approved')->whereNotNull('cashier_shift_id')->get()->groupBy('cashier_shift_id') : collect();
        $tenderColumn = [
            'Cash' => 'expected_cash', 'UPI / QR' => 'expected_upi', 'Card / POS' => 'expected_card',
            'Cheque' => 'expected_cheque', 'Bank Transfer' => 'expected_bank',
        ];

        foreach ($shifts as $shift) {
            $expected = array_fill_keys($columns, 0.0);

            foreach ($payments[$shift->id] ?? [] as $p) {
                if ($p->payment_method === FeeCollectionService::SPLIT_MODE) {
                    foreach ($splits[$p->id] ?? [] as $s) {
                        if ($col = $tenderColumn[$s->tender_mode] ?? null) {
                            $expected[$col] += (float) $s->amount;
                        }
                    }
                } elseif ($col = config("fees.payment_modes.{$p->payment_method}")) {
                    $expected[$col] += (float) $p->amount_paid;
                }
            }
            // A receipt reverted after its shift closed stays in that closed report (so it is
            // added back here) and comes off the shift that paid the refund.
            foreach ($refunds[$shift->id] ?? [] as $rf) {
                if ($col = config("fees.payment_modes.{$rf->mode}")) {
                    $expected[$col] -= (float) $rf->amount;
                }
            }
            foreach ($original[$shift->id] ?? [] as $adj) {
                foreach ($columns as $c) {
                    $expected[$c] -= (float) $adj->{$c};
                }
            }
            foreach ($applied[$shift->id] ?? [] as $adj) {
                foreach ($columns as $c) {
                    $expected[$c] += (float) $adj->{$c};
                }
            }

            $diffs = [];
            foreach ($columns as $c) {
                $actual = (float) ($shift->{$c} ?? 0);
                if (abs($actual - $expected[$c]) > self::TOLERANCE) {
                    $diffs[] = str_replace('expected_', '', $c) . " shows {$this->money($actual)}, receipts add to {$this->money($expected[$c])}";
                }
            }
            if ($diffs) {
                $issues['shift_totals'][] = [
                    'ref' => "Shift #{$shift->id} — {$shift->cashier_name}",
                    'detail' => implode('; ', $diffs) . '.',
                    'url' => route('fees.shifts.z-report', $shift->id),
                ];
            }
        }
    }

    /**
     * Each receipt made since Accounts posting began must have incomes that add up to its
     * amount; and no income may point at a reverted or missing receipt.
     */
    /** Fee credit: never negative, advances match their receipts, refunds match Accounts. */
    private function credit(array &$issues): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('fee_credit_entries')) {
            return;
        }

        foreach (DB::table('fee_credit_entries')->groupBy('student_id')->havingRaw('SUM(amount) < -0.009')->selectRaw('student_id, SUM(amount) as balance')->get() as $r) {
            $issues['credit'][] = ['ref' => "Student #{$r->student_id}", 'detail' => "Fee credit is {$this->money((float) $r->balance)}: more was used or refunded than was received.", 'url' => route('fees.statement', $r->student_id)];
        }

        $advances = DB::table('fee_credit_entries')->whereIn('entry_type', ['advance', 'advance_reversed'])->whereNotNull('fee_payment_id')
            ->groupBy('fee_payment_id')->selectRaw('fee_payment_id, SUM(amount) as total')->pluck('total', 'fee_payment_id');
        foreach (DB::table('fee_payments')->where('advance_amount', '>', 0)->get(['id', 'invoice_no', 'advance_amount', 'status']) as $p) {
            $expected = $p->status === FeePayment::STATUS_VOIDED ? 0.0 : (float) $p->advance_amount;
            if (abs((float) ($advances[$p->id] ?? 0) - $expected) > self::TOLERANCE) {
                $issues['credit'][] = [
                    'ref' => $p->invoice_no,
                    'detail' => "Receipt kept {$this->money($expected)} as credit but the credit records show {$this->money((float) ($advances[$p->id] ?? 0))}.",
                    'url' => route('fees.receipt', $p->id),
                ];
            }
        }

        $refunded = DB::table('fee_credit_entries')->where('entry_type', 'refund')->whereNotNull('refund_id')->groupBy('refund_id')->selectRaw('refund_id, -SUM(amount) as total')->pluck('total', 'refund_id');
        $expenses = DB::table('expenses')->where('source_type', 'fee_refund')->pluck('amount', 'source_id');
        foreach (DB::table('fee_refunds')->where('status', 'approved')->get(['id', 'amount']) as $r) {
            if (abs((float) ($refunded[$r->id] ?? 0) - (float) $r->amount) > self::TOLERANCE) {
                $issues['credit'][] = ['ref' => "Refund #{$r->id}", 'detail' => "Approved for {$this->money((float) $r->amount)} but the credit shows {$this->money((float) ($refunded[$r->id] ?? 0))} taken."];
            }
            if (abs((float) ($expenses[$r->id] ?? 0) - (float) $r->amount) > self::TOLERANCE) {
                $issues['refund'][] = ['ref' => "Refund #{$r->id}", 'detail' => "Approved for {$this->money((float) $r->amount)} but Accounts has {$this->money((float) ($expenses[$r->id] ?? 0))} for it."];
            }
        }
    }

    private function accounts(array &$issues): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('fee_payments', 'accounts_legacy')) {
            return;
        }
        $posted = DB::table('incomes')->where('source_type', 'fee_payment')->groupBy('source_id')->selectRaw('source_id, SUM(amount) as total')->pluck('total', 'source_id');

        $receipts = DB::table('fee_payments')->where('status', '!=', FeePayment::STATUS_VOIDED)->where('accounts_legacy', false)->get(['id', 'invoice_no', 'amount_paid']);
        foreach ($receipts as $r) {
            $got = (float) ($posted[$r->id] ?? 0);
            if (abs($got - (float) $r->amount_paid) > self::TOLERANCE) {
                $issues['accounts_posting'][] = [
                    'ref' => $r->invoice_no,
                    'detail' => "Receipt is {$this->money((float) $r->amount_paid)} but Accounts has {$this->money($got)} for it.",
                    'url' => route('fees.receipt', $r->id),
                ];
            }
        }

        $active = DB::table('fee_payments')->where('status', '!=', FeePayment::STATUS_VOIDED)->pluck('id')->flip();
        foreach ($posted as $paymentId => $total) {
            if (!isset($active[$paymentId])) {
                $issues['accounts_orphan'][] = ['ref' => "Fee receipt #{$paymentId}", 'detail' => "Accounts still has {$this->money((float) $total)} from a receipt that was reverted or does not exist."];
            }
        }
    }

    private function external(array &$issues): void
    {
        foreach (\App\Models\OnlinePayment::awaitingPosting()->with('student:id,first_name,last_name,admission_no')->get() as $op) {
            $issues['external_unposted'][] = [
                'ref' => "Online {$op->order_id} — " . ($op->student?->admission_no ?? '?'),
                'detail' => "{$this->money((float) $op->amount)} received " . ($op->payment_date?->format('d M Y') ?? '') . '; no receipt and not settled outside the system.',
                'url' => route('fees.online'),
            ];
        }
        foreach (\App\Models\FeeChallan::awaitingPosting()->with('student:id,first_name,last_name,admission_no')->get() as $ch) {
            $issues['external_unposted'][] = [
                'ref' => "Challan {$ch->challan_no} — " . ($ch->student?->admission_no ?? '?'),
                'detail' => "{$this->money((float) $ch->amount)} marked paid; no receipt and not settled outside the system.",
                'url' => route('fees.challans'),
            ];
        }

        $linked = [
            ['Online', \App\Models\OnlinePayment::whereNotNull('fee_payment_id')->get(['id', 'order_id', 'fee_payment_id'])],
            ['Challan', \App\Models\FeeChallan::whereNotNull('fee_payment_id')->get(['id', 'challan_no', 'fee_payment_id'])],
        ];
        foreach ($linked as [$kind, $rows]) {
            foreach ($rows as $r) {
                $receipt = DB::table('fee_payments')->where('id', $r->fee_payment_id)->first(['status', 'invoice_no']);
                if (!$receipt || $receipt->status === FeePayment::STATUS_VOIDED) {
                    $issues['external_link'][] = [
                        'ref' => "{$kind} " . ($r->order_id ?? $r->challan_no),
                        'detail' => $receipt ? "Its receipt {$receipt->invoice_no} was reverted, so the money is no longer counted." : 'Its receipt no longer exists.',
                    ];
                }
            }
        }
    }

    private function modes(array &$issues): void
    {
        $known = array_merge(array_keys(config('fees.payment_modes')), [FeeCollectionService::SPLIT_MODE]);

        $rows = DB::table('fee_payments')->where('status', '!=', FeePayment::STATUS_VOIDED)->whereNotIn('payment_method', $known)
            ->groupBy('payment_method')->selectRaw('payment_method, COUNT(*) as n, SUM(amount_paid) as total')->get();

        foreach ($rows as $r) {
            $issues['unknown_mode'][] = [
                'ref' => '"' . $r->payment_method . '"',
                'detail' => "{$r->n} receipt(s), {$this->money((float) $r->total)}. Reports and shift totals cannot place this mode.",
            ];
        }
    }
}
