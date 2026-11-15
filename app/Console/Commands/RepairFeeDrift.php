<?php

namespace App\Console\Commands;

use App\Models\FeePayment;
use App\Models\StudentFeeAllocation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up for fee items whose paid amount disagrees with their receipts
 * (the "paid amount" check of fees:reconcile). Dry run unless --apply is given.
 *
 * For each such fee item the receipts are taken as the truth about *what was
 * recorded*, and the item's paid amount as the truth about *what the app counted*:
 *  - paid amount HIGHER than receipts: the paid amount is lowered to the receipts.
 *  - paid amount LOWER than receipts: the surplus receipts never counted towards the
 *    item. If exactly one set of its receipts adds up to the surplus, those receipts are
 *    marked void (kept on record) WITHOUT touching the item; otherwise the item is listed
 *    for manual review. Receipts that also pay other fee items are never touched.
 *
 * Use this only on data you have confirmed is test/seed data.
 */
class RepairFeeDrift extends Command
{
    protected $signature = 'fees:repair-drift {--apply : Make the changes (default is a dry run)} {--reason=Test data: never counted towards the fee item : Note stored on voided receipts}';

    protected $description = 'Correct fee items whose paid amount disagrees with their receipts (dry run unless --apply)';

    public function handle(): int
    {
        $plan = $this->plan();

        if (empty($plan['lower']) && empty($plan['void']) && empty($plan['manual'])) {
            $this->info('No fee item disagrees with its receipts. Nothing to do.');

            return self::SUCCESS;
        }

        $this->line('<fg=cyan>Fee items whose paid amount is lowered to match receipts</>');
        $this->table(['Fee item', 'Student', 'Paid now', 'Receipts say', 'Status after'],
            array_map(fn ($r) => [$r['id'], $r['student'], $r['paid'], $r['receipts'], $r['status']], $plan['lower']));

        $this->line('<fg=cyan>Receipts marked void (item left as is, receipt kept on record)</>');
        $this->table(['Receipt', 'Amount', 'Mode', 'Date', 'Fee item', 'Remark'],
            array_map(fn ($r) => [$r['invoice'], $r['amount'], $r['mode'], $r['date'], $r['item'], $r['remark']], $plan['void']));

        if ($plan['manual']) {
            $this->line('<fg=yellow>Needs a person (not touched)</>');
            foreach ($plan['manual'] as $m) {
                $this->line("  Fee item #{$m['id']}: {$m['why']}");
            }
        }

        if (!$this->option('apply')) {
            $this->newLine();
            $this->warn('Dry run: nothing was changed. Run again with --apply to make these changes.');

            return self::SUCCESS;
        }

        $this->backup();

        DB::transaction(function () use ($plan) {
            foreach ($plan['lower'] as $r) {
                $a = StudentFeeAllocation::findOrFail($r['id']);
                $a->paid_amount = $r['receipts_raw'];
                $a->syncStatus();
                \App\Services\Fees\FeeLedger::within(
                    ['type' => 'correction', 'note' => 'fees:repair-drift: paid amount set to what the receipts show'],
                    fn () => $a->save()
                );
            }
            foreach ($plan['void'] as $r) {
                FeePayment::withVoided()->where('id', $r['payment_id'])->update([
                    'status' => FeePayment::STATUS_VOIDED,
                    'voided_at' => now(),
                    'void_reason' => 'other',
                    'void_note' => $this->option('reason'),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->info('Done. Run php artisan fees:reconcile to confirm.');

        return self::SUCCESS;
    }

    private function plan(): array
    {
        $plan = ['lower' => [], 'void' => [], 'manual' => []];

        // Active receipt lines per fee item.
        $lines = DB::table('fee_payment_items as i')
            ->join('fee_payments as p', 'p.id', '=', 'i.fee_payment_id')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
            ->get(['i.allocation_id', 'i.fee_payment_id', 'i.amount', 'p.invoice_no', 'p.payment_method', 'p.payment_date', 'p.remarks'])
            ->groupBy('allocation_id');

        $linesPerReceipt = DB::table('fee_payment_items')->select('fee_payment_id', DB::raw('COUNT(DISTINCT allocation_id) as n'))->groupBy('fee_payment_id')->pluck('n', 'fee_payment_id');

        $legacy = DB::table('fee_payments as p')->where('p.status', '!=', FeePayment::STATUS_VOIDED)->whereNotNull('p.allocation_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('fee_payment_items')->whereColumn('fee_payment_items.fee_payment_id', 'p.id'))
            ->groupBy('p.allocation_id')->selectRaw('p.allocation_id, SUM(p.amount_paid) as amount')->pluck('amount', 'allocation_id');

        foreach (StudentFeeAllocation::with('student:id,first_name,last_name,admission_no')->orderBy('id')->get() as $a) {
            $mine = $lines[$a->id] ?? collect();
            $receipts = round((float) $mine->sum('amount') + (float) ($legacy[$a->id] ?? 0), 2);
            $paid = round((float) $a->paid_amount, 2);
            $diff = round($paid - $receipts, 2);
            if (abs($diff) <= 0.009) {
                continue;
            }

            $who = trim(($a->student?->first_name ?? '') . ' ' . ($a->student?->last_name ?? '')) . ' (' . ($a->student?->admission_no ?? '?') . ')';

            if ($diff > 0) {
                $copy = $a->replicate();
                $copy->paid_amount = $receipts;
                $copy->status = $a->isAdjustedAway() ? $a->status : $copy->status;
                $copy->syncStatus();
                $plan['lower'][] = [
                    'id' => $a->id, 'student' => $who, 'paid' => number_format($paid, 2), 'receipts' => number_format($receipts, 2),
                    'status' => $copy->status, 'receipts_raw' => $receipts,
                ];
                continue;
            }

            // Receipts exceed the paid amount: find the receipts that account for the surplus.
            $surplus = round(-$diff, 2);
            $candidates = $mine->filter(fn ($l) => (int) ($linesPerReceipt[$l->fee_payment_id] ?? 0) === 1)->values();
            $solutions = $this->subsetsSumming($candidates->all(), $surplus);

            if (count($solutions) !== 1) {
                $plan['manual'][] = ['id' => $a->id, 'why' => "{$who}: receipts exceed the paid amount by ₹" . number_format($surplus, 2) . ', and ' . (count($solutions) ? 'more than one set of receipts fits' : 'no set of receipts fits') . '.'];
                continue;
            }
            foreach ($solutions[0] as $l) {
                $plan['void'][] = [
                    'payment_id' => $l->fee_payment_id, 'invoice' => $l->invoice_no, 'amount' => number_format((float) $l->amount, 2),
                    'mode' => $l->payment_method, 'date' => substr((string) $l->payment_date, 0, 10), 'item' => "#{$a->id} {$who}", 'remark' => $l->remarks,
                ];
            }
        }

        return $plan;
    }

    /** All subsets of receipt lines (max 12 lines) that add up to $target. */
    private function subsetsSumming(array $lines, float $target): array
    {
        $n = count($lines);
        if ($n === 0 || $n > 12) {
            return [];
        }
        $found = [];
        for ($mask = 1; $mask < (1 << $n); $mask++) {
            $sum = 0.0;
            $set = [];
            for ($i = 0; $i < $n; $i++) {
                if ($mask & (1 << $i)) {
                    $sum += (float) $lines[$i]->amount;
                    $set[] = $lines[$i];
                }
            }
            if (abs($sum - $target) <= 0.009) {
                $found[] = $set;
            }
        }

        return $found;
    }

    private function backup(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->warn('Not SQLite: no automatic backup made. Make sure you have a database backup.');

            return;
        }
        $path = config('database.connections.sqlite.database');
        if ($path && $path !== ':memory:' && is_file($path)) {
            $copy = $path . '.bak-before-drift-repair-' . now()->format('Ymd-His');
            copy($path, $copy);
            $this->line("Backup written: {$copy}");
        }
    }
}
