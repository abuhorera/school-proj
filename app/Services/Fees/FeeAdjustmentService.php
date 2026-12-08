<?php

namespace App\Services\Fees;

use App\Models\FeeDiscount;
use App\Models\FeeFineWaiver;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Concessions and fine waivers on a student's fee heads.
 */
class FeeAdjustmentService
{
    public function __construct(private LateFineCalculator $fines)
    {
    }

    /**
     * Applies a discount to the given heads. The concession is worked out from the
     * gross fee (never from an already-discounted amount) and replaces any earlier
     * discount on the head, so applying it twice changes nothing.
     *
     * @param  int[]  $allocationIds
     * @return Collection<int, StudentFeeAllocation> the updated heads
     */
    public function applyDiscount(FeeDiscount $discount, array $allocationIds): Collection
    {
        if (!$discount->is_active || !$discount->isUsable()) {
            throw ValidationException::withMessages(['fee_discount_id' => "{$discount->name} is not active or not valid today."]);
        }

        return DB::transaction(function () use ($discount, $allocationIds) {
            $allocations = StudentFeeAllocation::with('feeMaster.feeType')
                ->whereIn('id', $allocationIds)
                ->lockForUpdate()
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages(['fee_discount_id' => 'No fee items selected for the discount.']);
            }
            if ($allocations->pluck('student_id')->unique()->count() > 1) {
                throw ValidationException::withMessages(['fee_discount_id' => 'A discount can only be applied to one student at a time.']);
            }

            $errors = [];
            foreach ($allocations as $allocation) {
                $name = $allocation->feeMaster?->feeType?->name ?? "Fee item #{$allocation->id}";
                if ($allocation->isAdjustedAway()) {
                    $errors[] = "{$name} has already been {$allocation->status} and cannot take a concession.";
                    continue;
                }
                if (!$discount->appliesToHead($allocation->feeMaster?->feeType?->fee_head_id)) {
                    $errors[] = "{$discount->name} does not apply to {$name}.";
                    continue;
                }
                if (\App\Models\AcademicSession::feesLocked($allocation->feeMaster?->session_id)) {
                    $errors[] = "{$name}: fees for this session are closed (year-end done).";
                    continue;
                }
                $gross = $allocation->gross_amount;
                $concession = $discount->amountFor($gross);
                $newFinal = round($gross - $concession, 2);

                if ($newFinal + 0.009 < (float) $allocation->paid_amount) {
                    $errors[] = sprintf('%s: ₹%s is already paid, more than the ₹%s left after this discount. Revert a payment first.',
                        $name, number_format((float) $allocation->paid_amount, 2), number_format($newFinal, 2));
                    continue;
                }

                $allocation->discount_amount = $concession;
                $allocation->final_amount = $newFinal;
                $allocation->fee_discount_id = $discount->id;
                $allocation->syncStatus(force: true);
            }

            if ($errors) {
                throw ValidationException::withMessages(['fee_discount_id' => $errors]);
            }

            $allocations->each(fn ($a) => \App\Services\Fees\FeeLedger::within(
                ['type' => 'concession', 'reference' => $discount->name],
                fn () => $a->save()
            ));

            return $allocations;
        });
    }

    /** Waives (part of) the late fine still due on a head. */
    public function waiveFine(StudentFeeAllocation $allocation, float $amount, string $reason, ?string $note, ?int $userId): FeeFineWaiver
    {
        if (!array_key_exists($reason, FeeFineWaiver::REASONS)) {
            throw ValidationException::withMessages(['reason' => 'Choose a reason for the waiver.']);
        }
        if ($reason === 'other' && !trim((string) $note)) {
            throw ValidationException::withMessages(['note' => 'Write a note when the reason is "Other".']);
        }

        return DB::transaction(function () use ($allocation, $amount, $reason, $note, $userId) {
            $allocation = StudentFeeAllocation::with('feeMaster')->lockForUpdate()->findOrFail($allocation->id);
            $amount = round($amount, 2);
            $due = $this->fines->due($allocation);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount to waive.']);
            }
            if ($amount - $due > 0.009) {
                throw ValidationException::withMessages(['amount' => sprintf('Only ₹%s of late fine is due on this item.', number_format($due, 2))]);
            }

            $maxWaiver = config('fees.fine_waiver_approval_above');
            if ($maxWaiver !== null && $amount > $maxWaiver) {
                $user = $userId ? \App\Models\User::find($userId) : auth()->user();
                $canApprove = $user && (
                    \Illuminate\Support\Facades\Gate::forUser($user)->allows('fees.concession.approve') ||
                    in_array(\App\Support\Permissions::normaliseRole($user->role), ['SUPERADMIN', 'SCHOOL_ADMIN'], true)
                );

                if (!$canApprove) {
                    throw ValidationException::withMessages([
                        'amount' => sprintf(
                            'Late fine waiver of ₹%s exceeds the cashier authorization threshold (₹%s). Approval from an administrator or accountant is required.',
                            number_format($amount, 2),
                            number_format($maxWaiver, 2)
                        ),
                    ]);
                }
            }

            $this->fines->freeze($allocation);
            $allocation->fine_waived = round((float) $allocation->fine_waived + $amount, 2);
            \App\Services\Fees\FeeLedger::within(
                ['type' => 'fine_waiver', 'reference' => $reason, 'note' => $note, 'user_id' => $userId],
                fn () => $allocation->save()
            );

            return FeeFineWaiver::create([
                'allocation_id' => $allocation->id,
                'amount' => $amount,
                'reason' => $reason,
                'note' => $note ?: null,
                'approved_by' => $userId,
            ]);
        });
    }
}
