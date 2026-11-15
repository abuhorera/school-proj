<?php

namespace App\Services\Fees;

use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Late fines for a fee head.
 *
 * Which fine applies:
 *  - If the head's fee master has its own fine_amount > 0, that is a one-time
 *    fine once the head is past its due date.
 *  - Otherwise the active rules in fee_fine_rules for the most specific scope
 *    that has any: rules for the fee head, else for the fee group, else the
 *    school-wide rules (a narrower rule replaces broader ones):
 *      Daily      amount × days late beyond the grace period
 *      Fixed      amount once, when more than grace_days late
 *      Percentage amount % of the unpaid fee, when more than grace_days late
 *    Each rule can be capped (max_amount). Rules of the same scope are added
 *    up, or the highest is taken (config fees.fine_combine = sum | max).
 *
 * Fines keep growing only while the fee itself is unpaid. Whatever has accrued
 * is "frozen" into fine_assessed whenever money or a waiver is recorded, so a
 * fine is never lost once the fee is paid off.
 */
class LateFineCalculator
{
    private ?Collection $rules = null;

    /** Total fine accrued on the head as of $asOf (before payments and waivers). */
    public function accrued(StudentFeeAllocation $allocation, ?CarbonInterface $asOf = null): float
    {
        $stored = (float) $allocation->fine_assessed;

        if (!config('fees.late_fines_enabled') || $allocation->isAdjustedAway()) {
            return $stored;
        }

        $live = $allocation->balance > 0 ? $this->compute($allocation, $asOf ?? now()) : 0.0;

        return round(max($stored, $live), 2);
    }

    /** Fine still to be paid on the head as of $asOf. */
    public function due(StudentFeeAllocation $allocation, ?CarbonInterface $asOf = null): float
    {
        $due = $this->accrued($allocation, $asOf) - (float) $allocation->fine_paid - (float) $allocation->fine_waived;

        return max(0.0, round($due, 2));
    }

    /** Persist the accrued fine so it survives the fee being paid off. Caller saves. */
    public function freeze(StudentFeeAllocation $allocation, ?CarbonInterface $asOf = null): void
    {
        $allocation->fine_assessed = $this->accrued($allocation, $asOf);
    }

    private function compute(StudentFeeAllocation $allocation, CarbonInterface $asOf): float
    {
        $master = $allocation->feeMaster;
        if (!$master || !$master->due_date) {
            return 0.0;
        }

        $daysLate = Carbon::parse($master->due_date)->startOfDay()->diffInDays(Carbon::parse($asOf)->startOfDay(), false);
        if ($daysLate <= 0) {
            return 0.0;
        }

        if ((float) $master->fine_amount > 0) {
            return (float) $master->fine_amount;
        }

        $fines = $this->applicableRules($master)->map(function ($rule) use ($daysLate, $allocation) {
            $grace = (int) $rule->grace_days;
            $amount = (float) $rule->amount;

            $value = match (strtolower($rule->fine_type)) {
                'daily' => max(0, $daysLate - $grace) * $amount,
                'fixed' => $daysLate > $grace ? $amount : 0,
                'percentage' => $daysLate > $grace ? $allocation->balance * $amount / 100 : 0,
                default => 0,
            };

            return $rule->max_amount !== null ? min($value, (float) $rule->max_amount) : $value;
        });

        $fine = config('fees.fine_combine') === 'max' ? (float) ($fines->max() ?? 0) : (float) $fines->sum();

        return round($fine, 2);
    }

    /**
     * Rules for this fee: those for its fee head if any exist, otherwise those for
     * its fee group, otherwise the school-wide rules. A narrower rule replaces the
     * broader ones instead of adding to them.
     */
    private function applicableRules($master): Collection
    {
        $type = $master->feeType;
        $headId = (int) ($type?->fee_head_id ?? 0);
        $groupId = (int) ($type?->fee_group_id ?? 0);
        $rules = $this->rules();

        $forHead = $rules->filter(fn ($r) => $r->fee_head_id && (int) $r->fee_head_id === $headId);
        if ($forHead->isNotEmpty()) {
            return $forHead;
        }
        $forGroup = $rules->filter(fn ($r) => !$r->fee_head_id && $r->fee_group_id && (int) $r->fee_group_id === $groupId);
        if ($forGroup->isNotEmpty()) {
            return $forGroup;
        }

        return $rules->filter(fn ($r) => !$r->fee_head_id && !$r->fee_group_id);
    }

    private function rules(): Collection
    {
        return $this->rules ??= DB::table('fee_fine_rules')->where('is_active', true)->orderBy('id')->get();
    }
}
