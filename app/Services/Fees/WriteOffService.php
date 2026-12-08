<?php

namespace App\Services\Fees;

use App\Models\FeeWriteOff;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Write-offs with control (same two-person rule as concessions).
 *
 * Written off: the unpaid fee on the chosen items, and the late fine still due on them.
 * Someone without the approval ability only files a request; an approver (who is never the
 * same person as the requester) applies it. Every write-off, applied or not, is a record.
 * The items are written down to what was paid; the fee ledger gets a "write_off" entry.
 */
class WriteOffService
{
    public function __construct(private LateFineCalculator $fines)
    {
    }

    /** @return array{status: 'applied'|'pending', writeoff: FeeWriteOff} */
    public function request(Student $student, ?array $allocationIds, string $reasonCode, ?string $note, User $user): array
    {
        if (!array_key_exists($reasonCode, FeeWriteOff::REASONS)) {
            throw ValidationException::withMessages(['reason_code' => 'Choose a reason for the write-off.']);
        }
        if (mb_strlen(trim((string) $note)) < ($reasonCode === 'other' ? 3 : 0)) {
            throw ValidationException::withMessages(['note' => 'Write a note when the reason is "Other".']);
        }

        $items = $this->openItems($student, $allocationIds);
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['allocation_ids' => 'This student has no unpaid fees to write off.']);
        }
        $this->assertUnlocked($items);

        $fee = round($items->sum(fn ($a) => $a->balance), 2);
        $fine = round($items->sum(fn ($a) => $this->fines->due($a)), 2);

        if (!Gate::forUser($user)->allows('fees.concession.approve')) {
            if (mb_strlen(trim((string) $note)) < 3) {
                throw ValidationException::withMessages(['note' => 'Write why this is being written off — it goes to an approver.']);
            }

            return DB::transaction(function () use ($student, $items, $reasonCode, $note, $fee, $fine, $user) {
                Student::lockForUpdate()->find($student->id);
                if (FeeWriteOff::where('student_id', $student->id)->where('status', FeeWriteOff::PENDING)->exists()) {
                    throw ValidationException::withMessages(['student' => 'A write-off for this student is already waiting for approval.']);
                }

                return ['status' => 'pending', 'writeoff' => FeeWriteOff::create([
                    'student_id' => $student->id, 'status' => FeeWriteOff::PENDING, 'reason_code' => $reasonCode, 'note' => trim((string) $note) ?: null,
                    'amount' => $fee, 'fine_amount' => $fine, 'allocation_ids' => $items->pluck('id')->all(), 'requested_by' => $user->id,
                ])];
            });
        }

        return DB::transaction(function () use ($student, $items, $reasonCode, $note, $user) {
            $w = FeeWriteOff::create([
                'student_id' => $student->id, 'status' => FeeWriteOff::PENDING, 'reason_code' => $reasonCode, 'note' => trim((string) $note) ?: null,
                'allocation_ids' => $items->pluck('id')->all(), 'requested_by' => $user->id,
            ]);
            $this->apply($w, $user, 'Applied directly');

            return ['status' => 'applied', 'writeoff' => $w->fresh()];
        });
    }

    public function approve(FeeWriteOff $writeoff, User $approver, ?string $note = null): FeeWriteOff
    {
        return DB::transaction(function () use ($writeoff, $approver, $note) {
            $writeoff = FeeWriteOff::lockForUpdate()->findOrFail($writeoff->id);
            $this->assertPending($writeoff);
            if ((int) $writeoff->requested_by === (int) $approver->id) {
                throw ValidationException::withMessages(['writeoff' => 'You cannot approve your own request — another approver has to.']);
            }
            $this->apply($writeoff, $approver, trim((string) $note) ?: null);

            return $writeoff->fresh();
        });
    }

    public function reject(FeeWriteOff $writeoff, User $approver, string $note): FeeWriteOff
    {
        if (mb_strlen(trim($note)) < 3) {
            throw ValidationException::withMessages(['decision_note' => 'Write why the request is rejected.']);
        }

        return DB::transaction(function () use ($writeoff, $approver, $note) {
            $writeoff = FeeWriteOff::lockForUpdate()->findOrFail($writeoff->id);
            $this->assertPending($writeoff);
            $writeoff->update(['status' => FeeWriteOff::REJECTED, 'decided_by' => $approver->id, 'decided_at' => now(), 'decision_note' => trim($note)]);

            return $writeoff;
        });
    }

    public function cancel(FeeWriteOff $writeoff, User $user): FeeWriteOff
    {
        return DB::transaction(function () use ($writeoff, $user) {
            $writeoff = FeeWriteOff::lockForUpdate()->findOrFail($writeoff->id);
            $this->assertPending($writeoff);
            if ((int) $writeoff->requested_by !== (int) $user->id && !Gate::forUser($user)->allows('fees.concession.approve')) {
                throw ValidationException::withMessages(['writeoff' => 'Only the person who asked, or an approver, can withdraw this request.']);
            }
            $writeoff->update(['status' => FeeWriteOff::CANCELLED, 'decided_by' => $user->id, 'decided_at' => now()]);

            return $writeoff;
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Writes the items down to what was paid and waives the fine still due. Inside the caller's transaction. */
    private function apply(FeeWriteOff $w, User $by, ?string $decisionNote): void
    {
        $items = StudentFeeAllocation::with('feeMaster.feeType')->whereIn('id', (array) $w->allocation_ids)->where('student_id', $w->student_id)->lockForUpdate()->get()
            ->filter(fn ($a) => in_array($a->status, StudentFeeAllocation::OUTSTANDING, true) && $a->balance > 0);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['writeoff' => 'Nothing is unpaid on these fees any more (they may have been paid since the request).']);
        }
        $this->assertUnlocked($items);

        $fee = $fineTotal = 0.0;
        foreach ($items as $a) {
            $fine = $this->fines->due($a);
            $this->fines->freeze($a);
            $fee += $a->balance;
            $fineTotal += $fine;

            $a->final_amount = round((float) $a->paid_amount, 2);
            $a->fine_waived = round((float) $a->fine_waived + $fine, 2);
            $a->status = (float) $a->paid_amount > 0 ? StudentFeeAllocation::STATUS_PAID : StudentFeeAllocation::STATUS_WRITTEN_OFF;
            FeeLedger::within(
                ['type' => 'write_off', 'reference' => "WO-{$w->id}", 'note' => FeeWriteOff::REASONS[$w->reason_code] ?? $w->reason_code, 'user_id' => $by->id],
                fn () => $a->save()
            );
        }

        $w->update([
            'status' => FeeWriteOff::APPROVED, 'amount' => round($fee, 2), 'fine_amount' => round($fineTotal, 2),
            'allocation_ids' => $items->pluck('id')->values()->all(), 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $decisionNote,
        ]);
    }

    /** Unpaid items of a student, optionally limited to the given ids. */
    public function openItems(Student $student, ?array $allocationIds)
    {
        return StudentFeeAllocation::with('feeMaster.feeType')->where('student_id', $student->id)
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
            ->when($allocationIds !== null, fn ($q) => $q->whereIn('id', $allocationIds))
            ->get()
            ->filter(fn ($a) => $a->balance > 0 && ($allocationIds !== null || !\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id)))
            ->values();
    }

    private function assertUnlocked($items): void
    {
        foreach ($items as $a) {
            if (\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id)) {
                $name = $a->feeMaster?->feeType?->name ?? "Fee item #{$a->id}";
                throw ValidationException::withMessages(['allocation_ids' => "{$name}: fees for this session are closed (year-end done), so it cannot be written off."]);
            }
        }
    }

    private function assertPending(FeeWriteOff $w): void
    {
        if ($w->status !== FeeWriteOff::PENDING) {
            throw ValidationException::withMessages(['writeoff' => "This request was already {$w->status}."]);
        }
    }
}
