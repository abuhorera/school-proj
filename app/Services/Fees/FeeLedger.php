<?php

namespace App\Services\Fees;

use App\Models\FeeLedgerEntry;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Writes the fee ledger.
 *
 * The StudentFeeAllocation model calls onCreated / onUpdated / onDeleted whenever one of
 * its six money columns changes, so no code path can move fee money without a ledger
 * entry. Services say WHAT is happening by wrapping their work in within():
 *
 *     FeeLedger::within(['type' => 'payment', 'fee_payment_id' => $id], fn () => $allocation->save());
 *
 * A change made with no context is recorded as an "adjustment". Changes made with raw SQL
 * bypass the model and are not recorded, which is exactly what fees:reconcile then reports.
 */
class FeeLedger
{
    /** @var list<array<string, mixed>> */
    private static array $context = [];

    /** Run $work and tag every ledger entry written inside it. */
    public static function within(array $context, callable $work)
    {
        self::$context[] = $context;
        try {
            return $work();
        } finally {
            array_pop(self::$context);
        }
    }

    public static function onCreated(StudentFeeAllocation $a): void
    {
        $deltas = [];
        foreach (FeeLedgerEntry::COLUMNS as $ledgerColumn => $column) {
            $deltas[$ledgerColumn] = round((float) $a->getAttribute($column), 2);
        }
        self::write($a->id, (int) $a->student_id, $deltas, 'charge');
    }

    public static function onUpdated(StudentFeeAllocation $a): void
    {
        $changes = $a->getChanges();
        $deltas = [];
        foreach (FeeLedgerEntry::COLUMNS as $ledgerColumn => $column) {
            if (array_key_exists($column, $changes)) {
                $deltas[$ledgerColumn] = round((float) $changes[$column] - (float) ($a->getOriginal($column) ?? 0), 2);
            }
        }
        self::write($a->id, (int) $a->student_id, $deltas, 'adjustment');
    }

    /** A removed fee item: reverse everything it holds so it nets to zero. */
    public static function onDeleted(StudentFeeAllocation $a): void
    {
        if (!self::ready()) {
            return;
        }
        $sums = self::sums($a->id);
        self::write($a->id, (int) $a->student_id, array_map(fn ($v) => -$v, $sums), 'removal');
    }

    /** For code that inserts fee items without the model (bulk assignment). */
    public static function recordCharge(int $allocationId, int $studentId, float $amount): void
    {
        self::write($allocationId, $studentId, ['delta_final' => round($amount, 2)], 'charge');
    }

    /** @return array<string, float> ledger column => sum for one fee item */
    public static function sums(int $allocationId): array
    {
        $select = collect(array_keys(FeeLedgerEntry::COLUMNS))->map(fn ($c) => "COALESCE(SUM({$c}), 0) as {$c}")->implode(', ');
        $row = DB::table('fee_ledger_entries')->where('allocation_id', $allocationId)->selectRaw($select)->first();

        return collect(array_keys(FeeLedgerEntry::COLUMNS))->mapWithKeys(fn ($c) => [$c => round((float) $row->{$c}, 2)])->all();
    }

    private static ?bool $ready = null;

    private static function ready(): bool
    {
        return self::$ready ??= \Illuminate\Support\Facades\Schema::hasTable('fee_ledger_entries');
    }

    private static function write(int $allocationId, int $studentId, array $deltas, string $defaultType): void
    {
        // Before the ledger migration has run (fresh installs, old backups) nothing can be recorded.
        if (!self::ready()) {
            return;
        }
        $deltas = array_filter($deltas, fn ($v) => abs($v) > 0.0001);
        if (!$deltas) {
            return;
        }
        $ctx = self::$context ? end(self::$context) : [];

        FeeLedgerEntry::create(array_merge(array_fill_keys(array_keys(FeeLedgerEntry::COLUMNS), 0), $deltas, [
            'allocation_id' => $allocationId,
            'student_id' => $studentId,
            'entry_type' => $ctx['type'] ?? $defaultType,
            'fee_payment_id' => $ctx['fee_payment_id'] ?? null,
            'reference' => isset($ctx['reference']) ? mb_substr((string) $ctx['reference'], 0, 100) : null,
            'note' => isset($ctx['note']) ? mb_substr((string) $ctx['note'], 0, 500) : null,
            'user_id' => $ctx['user_id'] ?? Auth::id(),
            'created_at' => now(),
        ]));
    }
}
