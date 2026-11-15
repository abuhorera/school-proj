<?php

namespace App\Services\Fees;

use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Ageing of unpaid fee items and the lines of a monthly due slip.
 * Pure calculation over fee items; it never writes.
 */
class DueService
{
    public const BUCKETS = [
        'current' => 'Not yet due',
        'd30' => '1–30 days late',
        'd60' => '31–60 days late',
        'd90' => '61–90 days late',
        'd90p' => 'Over 90 days late',
    ];

    public static function bucketFor($dueDate, ?CarbonInterface $today = null): string
    {
        if (!$dueDate) {
            return 'current';
        }
        $days = Carbon::parse($dueDate)->startOfDay()->diffInDays(Carbon::parse($today ?? now())->startOfDay(), false);

        return match (true) {
            $days <= 0 => 'current',
            $days <= 30 => 'd30',
            $days <= 60 => 'd60',
            $days <= 90 => 'd90',
            default => 'd90p',
        };
    }

    /** Constrains a fee-item query to items whose due date falls in the bucket. */
    public static function whereInBucket($query, string $bucket, ?CarbonInterface $today = null)
    {
        $t = Carbon::parse($today ?? now())->startOfDay();
        $range = match ($bucket) {
            'current' => fn ($m) => $m->where(fn ($w) => $w->whereNull('due_date')->orWhere('due_date', '>=', $t->toDateString())),
            'd30' => fn ($m) => $m->whereBetween('due_date', [$t->copy()->subDays(30)->toDateString(), $t->copy()->subDay()->toDateString()]),
            'd60' => fn ($m) => $m->whereBetween('due_date', [$t->copy()->subDays(60)->toDateString(), $t->copy()->subDays(31)->toDateString()]),
            'd90' => fn ($m) => $m->whereBetween('due_date', [$t->copy()->subDays(90)->toDateString(), $t->copy()->subDays(61)->toDateString()]),
            'd90p' => fn ($m) => $m->where('due_date', '<', $t->copy()->subDays(90)->toDateString()),
            default => null,
        };

        return $range ? $query->whereHas('feeMaster', $range) : $query;
    }

    /**
     * Outstanding money per ageing bucket.
     *
     * @param  Collection<int, StudentFeeAllocation>  $allocations  with feeMaster loaded
     * @return array<string, float>
     */
    public function ageing(Collection $allocations, ?CarbonInterface $today = null): array
    {
        $out = array_fill_keys(array_keys(self::BUCKETS), 0.0);
        foreach ($allocations as $a) {
            if ($a->balance > 0) {
                $out[self::bucketFor($a->feeMaster?->due_date, $today)] += $a->balance;
            }
        }

        return array_map(fn ($v) => round($v, 2), $out);
    }

    /**
     * Lines for a monthly due slip. "Arrears" are unpaid items due before the month
     * starts; "current" are unpaid items due in the month (items with no due date count
     * as current). Items due after the month are not billed yet.
     *
     * @param  Collection<int, StudentFeeAllocation>  $allocations  with feeMaster.feeType loaded
     * @return array{previous: float, current: float, total: float, lines: list<array{name: string, due_date: ?string, amount: float, kind: string}>}
     */
    public function slipLines(Collection $allocations, Carbon $month, string $basis = 'both'): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $previous = $current = 0.0;
        $lines = [];

        foreach ($allocations as $a) {
            $balance = $a->balance;
            if ($balance <= 0) {
                continue;
            }
            $due = $a->feeMaster?->due_date ? Carbon::parse($a->feeMaster->due_date) : null;
            $kind = match (true) {
                $due && $due->lt($start) => 'arrears',
                !$due || $due->lte($end) => 'current',
                default => null,
            };
            if ($kind === null || ($basis === 'arrears' && $kind !== 'arrears') || ($basis === 'current' && $kind !== 'current')) {
                continue;
            }
            $kind === 'arrears' ? $previous += $balance : $current += $balance;
            $lines[] = [
                'name' => $a->feeMaster?->feeType?->name ?? 'Fee',
                'due_date' => $due?->toDateString(),
                'amount' => round($balance, 2),
                'kind' => $kind,
            ];
        }

        usort($lines, fn ($x, $y) => [$x['kind'], $x['due_date']] <=> [$y['kind'], $y['due_date']]);

        return ['previous' => round($previous, 2), 'current' => round($current, 2), 'total' => round($previous + $current, 2), 'lines' => $lines];
    }
}
