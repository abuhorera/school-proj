<?php

namespace App\Services\Fees;

use App\Models\FeeConcessionRequest;
use App\Models\FeeDiscount;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Concessions with control (FEES_UPGRADE_PLAN U2).
 *
 * A concession is applied straight away when the person giving it may approve
 * concessions, or when the discount needs no approval and is within the amount
 * limit. Otherwise it waits as a request until someone else approves it.
 * Every concession — direct or approved — is recorded, which is the register.
 */
class ConcessionService
{
    public function __construct(private FeeAdjustmentService $adjustments)
    {
    }

    /**
     * @return array{status: 'applied'|'pending', request: FeeConcessionRequest, skipped: int}
     */
    public function give(FeeDiscount $discount, array $allocationIds, ?string $reason, User $user): array
    {
        $this->assertUsable($discount);
        [$eligible, $skipped, $amount] = $this->eligible($discount, $allocationIds);
        $studentId = $eligible->first()->student_id;

        $needsApproval = $discount->needs_approval || $this->aboveLimit($amount);
        $canApprove = Gate::forUser($user)->allows('fees.concession.approve');

        if ($needsApproval && !$canApprove) {
            if (mb_strlen(trim((string) $reason)) < 3) {
                throw ValidationException::withMessages(['reason' => 'Write why this concession is needed — it goes to an approver.']);
            }
            $duplicate = FeeConcessionRequest::where('student_id', $studentId)
                ->where('fee_discount_id', $discount->id)->where('status', FeeConcessionRequest::PENDING)->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['fee_discount_id' => "A request for {$discount->name} is already waiting for approval for this student."]);
            }

            $request = FeeConcessionRequest::create([
                'student_id' => $studentId,
                'fee_discount_id' => $discount->id,
                'allocation_ids' => $eligible->pluck('id')->values()->all(),
                'amount' => $amount,
                'reason' => trim((string) $reason),
                'status' => FeeConcessionRequest::PENDING,
                'requested_by' => $user->id,
            ]);

            return ['status' => 'pending', 'request' => $request, 'skipped' => $skipped];
        }

        return DB::transaction(function () use ($discount, $eligible, $amount, $reason, $user, $studentId, $skipped) {
            $updated = $this->adjustments->applyDiscount($discount, $eligible->pluck('id')->all());

            $request = FeeConcessionRequest::create([
                'student_id' => $studentId,
                'fee_discount_id' => $discount->id,
                'allocation_ids' => $updated->pluck('id')->values()->all(),
                'amount' => round($updated->sum(fn ($a) => (float) $a->discount_amount), 2),
                'reason' => trim((string) $reason) ?: null,
                'status' => FeeConcessionRequest::APPROVED,
                'requested_by' => $user->id,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'decision_note' => 'Applied directly',
            ]);

            return ['status' => 'applied', 'request' => $request, 'skipped' => $skipped];
        });
    }

    public function approve(FeeConcessionRequest $request, User $approver, ?string $note = null): FeeConcessionRequest
    {
        return DB::transaction(function () use ($request, $approver, $note) {
            $request = FeeConcessionRequest::lockForUpdate()->findOrFail($request->id);
            $this->assertPending($request);
            if ((int) $request->requested_by === (int) $approver->id) {
                throw ValidationException::withMessages(['request' => 'You cannot approve your own request — another approver has to.']);
            }

            $discount = FeeDiscount::findOrFail($request->fee_discount_id);
            $this->assertUsable($discount);
            [$eligible] = $this->eligible($discount, (array) $request->allocation_ids);
            $updated = $this->adjustments->applyDiscount($discount, $eligible->pluck('id')->all());

            $request->update([
                'status' => FeeConcessionRequest::APPROVED,
                'allocation_ids' => $updated->pluck('id')->values()->all(),
                'amount' => round($updated->sum(fn ($a) => (float) $a->discount_amount), 2),
                'decided_by' => $approver->id,
                'decided_at' => now(),
                'decision_note' => trim((string) $note) ?: null,
            ]);

            return $request;
        });
    }

    public function reject(FeeConcessionRequest $request, User $approver, string $note): FeeConcessionRequest
    {
        if (mb_strlen(trim($note)) < 3) {
            throw ValidationException::withMessages(['decision_note' => 'Write why the request is rejected.']);
        }

        return DB::transaction(function () use ($request, $approver, $note) {
            $request = FeeConcessionRequest::lockForUpdate()->findOrFail($request->id);
            $this->assertPending($request);
            $request->update([
                'status' => FeeConcessionRequest::REJECTED,
                'decided_by' => $approver->id,
                'decided_at' => now(),
                'decision_note' => trim($note),
            ]);

            return $request;
        });
    }

    /** The person who asked can withdraw a request that is still waiting. */
    public function cancel(FeeConcessionRequest $request, User $user): FeeConcessionRequest
    {
        return DB::transaction(function () use ($request, $user) {
            $request = FeeConcessionRequest::lockForUpdate()->findOrFail($request->id);
            $this->assertPending($request);
            if ((int) $request->requested_by !== (int) $user->id && !Gate::forUser($user)->allows('fees.concession.approve')) {
                throw ValidationException::withMessages(['request' => 'Only the person who asked, or an approver, can withdraw this request.']);
            }
            $request->update(['status' => FeeConcessionRequest::CANCELLED, 'decided_by' => $user->id, 'decided_at' => now()]);

            return $request;
        });
    }

    // ---------------------------------------------------------------- helpers

    /**
     * Fee items the discount may be given on (head scope, not settled), and the
     * concession it would give.
     *
     * @return array{0: Collection<int, StudentFeeAllocation>, 1: int, 2: float}
     */
    private function eligible(FeeDiscount $discount, array $allocationIds): array
    {
        $items = StudentFeeAllocation::with('feeMaster.feeType')->whereIn('id', array_filter($allocationIds))->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['fee_discount_id' => 'No fee items selected for the discount.']);
        }
        if ($items->pluck('student_id')->unique()->count() > 1) {
            throw ValidationException::withMessages(['fee_discount_id' => 'A discount can only be given to one student at a time.']);
        }

        $eligible = $items->filter(fn ($a) => $discount->appliesToHead($a->feeMaster?->feeType?->fee_head_id));
        if ($eligible->isEmpty()) {
            throw ValidationException::withMessages(['fee_discount_id' => "{$discount->name} only applies to: {$discount->scope_label}. None of the selected fees qualify."]);
        }

        // Same check the discount itself makes, so a request that could never be applied is refused up front.
        $errors = [];
        foreach ($eligible as $a) {
            $name = $a->feeMaster?->feeType?->name ?? "Fee item #{$a->id}";
            if ($a->isAdjustedAway()) {
                $errors[] = "{$name} has already been {$a->status} and cannot take a concession.";
                continue;
            }
            if (\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id)) {
                $errors[] = "{$name}: fees for this session are closed (year-end done).";
                continue;
            }
            $newFinal = round($a->gross_amount - $discount->amountFor($a->gross_amount), 2);
            if ($newFinal + 0.009 < (float) $a->paid_amount) {
                $errors[] = sprintf('%s: ₹%s is already paid, more than the ₹%s left after this discount. Revert a payment first, or choose only unpaid items.',
                    $name, number_format((float) $a->paid_amount, 2), number_format($newFinal, 2));
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['fee_discount_id' => $errors]);
        }

        $amount = round($eligible->sum(fn ($a) => $discount->amountFor($a->gross_amount)), 2);

        return [$eligible->values(), $items->count() - $eligible->count(), $amount];
    }

    private function assertUsable(FeeDiscount $discount): void
    {
        if (!$discount->is_active) {
            throw ValidationException::withMessages(['fee_discount_id' => "{$discount->name} is not active."]);
        }
        if (!$discount->isUsable()) {
            throw ValidationException::withMessages(['fee_discount_id' => "{$discount->name} is not valid today."]);
        }
    }

    private function assertPending(FeeConcessionRequest $request): void
    {
        if ($request->status !== FeeConcessionRequest::PENDING) {
            throw ValidationException::withMessages(['request' => "This request was already {$request->status}."]);
        }
    }

    private function aboveLimit(float $amount): bool
    {
        $limit = config('fees.concession_approval_above');

        return $limit !== null && $amount > (float) $limit;
    }
}
