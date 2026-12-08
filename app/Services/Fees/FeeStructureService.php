<?php

namespace App\Services\Fees;

use App\Models\AcademicSession;
use App\Models\FeeAmountRevision;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeMaster;
use App\Models\FeePaymentItem;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fee structure: groups → heads → prices (per class or for all classes),
 * and how they are given to students (FEES_UPGRADE_PLAN U1).
 *
 * Rules:
 *  - A price either applies to "all classes" (class_id null) or to one class.
 *    For a student, the price for their class wins over the "all classes" one.
 *  - Once students have a price, its amount and class are only changed through
 *    revisePrice(), which records why and who.
 *  - Assignment never duplicates a fee item (database-unique per student and price).
 */
class FeeStructureService
{
    // ------------------------------------------------------------- save group

    /**
     * Create or update a group from form rows.
     *
     * @param  array{name: string, description?: ?string, session_id?: ?int,
     *               fees: array<int, array{fee_master_id?: ?int, fee_type_name: string, class_id?: ?int,
     *                                      amount: float|string, due_date: string, fine_amount?: float|string|null}>}  $data
     */
    public function saveGroup(array $data, ?FeeGroup $group = null): FeeGroup
    {
        $rows = $this->normaliseRows($data['fees'] ?? []);
        $sessionId = (int) ($data['session_id'] ?? 0) ?: ($group?->session_id ?? AcademicSession::currentId());

        if (AcademicSession::feesLocked($sessionId)) {
            throw ValidationException::withMessages(['session_id' => 'Fees for this session are closed (year-end done), so fee groups cannot be changed.']);
        }
        if ($group && (int) $group->session_id !== (int) $sessionId && AcademicSession::feesLocked($group->session_id)) {
            throw ValidationException::withMessages(['session_id' => 'Fees for this group\'s session are closed (year-end done).']);
        }

        return DB::transaction(function () use ($data, $rows, $sessionId, $group) {
            $schoolId = $group?->school_id ?? (\App\Models\School::first()->id ?? 1);

            if (!$group) {
                $group = FeeGroup::create([
                    'school_id' => $schoolId,
                    'session_id' => $sessionId,
                    'name' => trim($data['name']),
                    'description' => $data['description'] ?? null,
                ]);
            } else {
                $assigned = $this->assignedMasterIds($group);
                if ($assigned->isNotEmpty() && (int) $group->session_id !== (int) $sessionId) {
                    throw ValidationException::withMessages(['session_id' => 'This group is already assigned to students; copy it to the other session instead.']);
                }
                $group->update(['name' => trim($data['name']), 'description' => $data['description'] ?? null, 'session_id' => $sessionId]);
            }

            $group->load('feeTypes.feeMasters');
            $existing = $group->feeTypes->flatMap->feeMasters->keyBy('id');
            $assigned = $this->assignedMasterIds($group);
            $keep = [];

            foreach ($rows as $row) {
                $master = $row['fee_master_id'] ? $existing[$row['fee_master_id']] ?? null : null;
                if ($row['fee_master_id'] && !$master) {
                    throw ValidationException::withMessages(['fees' => 'A fee row does not belong to this group.']);
                }

                $type = $this->typeFor($group, $row['fee_type_name'], $schoolId);

                if ($master && $assigned->contains($master->id)) {
                    // Students have this price: only the name and dates may change here.
                    $amountChanged = abs((float) $master->amount - $row['amount']) >= 0.01;
                    $classChanged = (int) $master->class_id !== (int) $row['class_id'];
                    if ($amountChanged || $classChanged) {
                        throw ValidationException::withMessages(['fees' => sprintf(
                            '"%s" is already assigned to students. Use "Revise price" to change its amount; the class cannot be changed.',
                            $row['fee_type_name']
                        )]);
                    }
                    $master->update(['fee_type_id' => $type->id, 'due_date' => $row['due_date'], 'fine_amount' => $row['fine_amount']]);
                } elseif ($master) {
                    $master->update([
                        'fee_type_id' => $type->id, 'class_id' => $row['class_id'], 'amount' => $row['amount'],
                        'due_date' => $row['due_date'], 'fine_amount' => $row['fine_amount'], 'session_id' => $sessionId,
                    ]);
                } else {
                    $master = FeeMaster::create([
                        'school_id' => $schoolId, 'session_id' => $sessionId, 'fee_type_id' => $type->id,
                        'class_id' => $row['class_id'], 'amount' => $row['amount'],
                        'due_date' => $row['due_date'], 'fine_amount' => $row['fine_amount'],
                    ]);
                }
                $keep[] = $master->id;
            }

            // Rows removed from the form
            foreach ($existing as $id => $master) {
                if (in_array($id, $keep, true)) {
                    continue;
                }
                if ($assigned->contains($id)) {
                    throw ValidationException::withMessages(['fees' => sprintf(
                        '"%s" is assigned to students and cannot be removed from the group.', $master->feeType?->name ?? 'A fee'
                    )]);
                }
                $master->delete();
            }

            // Fee types left without prices
            FeeType::where('fee_group_id', $group->id)->whereDoesntHave('feeMasters')->delete();

            $this->assertNoDuplicatePrices($group->fresh('feeTypes.feeMasters'));

            return $group->fresh('feeTypes.feeMasters');
        });
    }

    /**
     * Copy a group's structure to another session. Due dates move by the gap
     * between the two sessions' start dates (one year if unknown).
     */
    public function copyToSession(FeeGroup $group, int $targetSessionId, ?string $newName = null): FeeGroup
    {
        $target = AcademicSession::findOrFail($targetSessionId);
        if (AcademicSession::feesLocked($target->id)) {
            throw ValidationException::withMessages(['session_id' => "Fees for {$target->name} are closed (year-end done), so groups cannot be copied into it."]);
        }
        $source = $group->session;
        $group->load('feeTypes.feeMasters');

        $months = 12;
        if ($source?->start_date && $target->start_date) {
            $months = (int) round(Carbon::parse($source->start_date)->diffInMonths(Carbon::parse($target->start_date), false));
        }

        $name = $newName ?: $this->renameForSession($group->name, $source?->name, $target->name);

        return DB::transaction(function () use ($group, $target, $months, $name) {
            $copy = FeeGroup::create([
                'school_id' => $group->school_id, 'session_id' => $target->id,
                'name' => $name, 'description' => $group->description,
            ]);
            foreach ($group->feeTypes as $type) {
                $newType = FeeType::create([
                    'fee_group_id' => $copy->id, 'fee_head_id' => $type->fee_head_id,
                    'name' => $type->name, 'code' => $type->code,
                ]);
                foreach ($type->feeMasters as $m) {
                    FeeMaster::create([
                        'school_id' => $m->school_id, 'session_id' => $target->id, 'fee_type_id' => $newType->id,
                        'class_id' => $m->class_id, 'amount' => $m->amount, 'fine_amount' => $m->fine_amount,
                        'due_date' => $m->due_date ? Carbon::parse($m->due_date)->addMonthsNoOverflow($months)->toDateString() : null,
                    ]);
                }
            }

            return $copy->fresh('feeTypes.feeMasters');
        });
    }

    // -------------------------------------------------------------- assigning

    /**
     * What assigning the group to these students would do, without writing.
     *
     * @param  Collection<int, Student>  $students
     * @return array{lines: Collection, students: int, created: int, already: int, past_due: int, no_price: int, amount: float}
     */
    public function planAssignment(FeeGroup $group, Collection $students, bool $skipPastDue = false): array
    {
        $group->loadMissing('feeTypes.feeMasters');
        if (!($students instanceof \Illuminate\Database\Eloquent\Collection)) {
            $students = new \Illuminate\Database\Eloquent\Collection($students->all());
        }
        $students->loadMissing('latestEnrollment');
        $existing = StudentFeeAllocation::whereIn('student_id', $students->pluck('id'))
            ->whereIn('fee_master_id', $group->feeTypes->flatMap->feeMasters->pluck('id'))
            ->get(['student_id', 'fee_master_id'])
            ->map(fn ($a) => $a->student_id . ':' . $a->fee_master_id)
            ->flip();

        $lines = collect();
        $stats = ['already' => 0, 'past_due' => 0, 'no_price' => 0];
        $today = today();

        foreach ($students as $student) {
            $classId = $student->latestEnrollment?->class_id;
            foreach ($group->feeTypes as $type) {
                $master = ($classId ? $type->feeMasters->firstWhere('class_id', $classId) : null)
                    ?? $type->feeMasters->firstWhere('class_id', null);
                if (!$master) {
                    $stats['no_price']++; // head is priced only for other classes
                    continue;
                }
                if (isset($existing[$student->id . ':' . $master->id])) {
                    $stats['already']++;
                    continue;
                }
                if ($skipPastDue && $master->due_date && Carbon::parse($master->due_date)->lt($today)) {
                    $stats['past_due']++;
                    continue;
                }
                $lines->push(['student_id' => $student->id, 'master' => $master]);
            }
        }

        return [
            'lines' => $lines,
            'students' => $students->count(),
            'created' => $lines->count(),
            'already' => $stats['already'],
            'past_due' => $stats['past_due'],
            'no_price' => $stats['no_price'],
            'amount' => round($lines->sum(fn ($l) => (float) $l['master']->amount), 2),
        ];
    }

    /** Assign the group; returns the same summary as planAssignment(). */
    public function assign(FeeGroup $group, Collection $students, bool $skipPastDue = false): array
    {
        $students = $students->where('status', 'active')->values();
        if ($students->isEmpty()) {
            throw ValidationException::withMessages(['student_ids' => 'No active students selected.']);
        }

        $group->loadMissing('feeTypes.feeMasters');
        $sessionIds = $group->feeTypes->flatMap->feeMasters->pluck('session_id')->push($group->session_id)->filter()->unique();
        if ($sessionIds->contains(fn ($id) => \App\Models\AcademicSession::feesLocked((int) $id))) {
            throw ValidationException::withMessages(['fee_group_id' => 'Fees for this group\'s session are closed (year-end done). Assign a group of the current session instead.']);
        }

        return DB::transaction(function () use ($group, $students, $skipPastDue) {
            $plan = $this->planAssignment($group, $students, $skipPastDue);
            $now = now();
            foreach ($plan['lines']->chunk(500) as $chunk) {
                // insertOrIgnore + the unique index: concurrent assignments cannot duplicate.
                foreach ($chunk as $line) {
                    $inserted = DB::table('student_fee_allocations')->insertOrIgnore([
                        'student_id' => $line['student_id'],
                        'fee_master_id' => $line['master']->id,
                        'discount_amount' => 0,
                        'final_amount' => $line['master']->amount,
                        'paid_amount' => 0,
                        'status' => StudentFeeAllocation::STATUS_UNPAID,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    if ($inserted) {
                        // Inserted without the model, so the ledger is written by hand.
                        $id = DB::table('student_fee_allocations')->where('student_id', $line['student_id'])->where('fee_master_id', $line['master']->id)->value('id');
                        \App\Services\Fees\FeeLedger::recordCharge((int) $id, (int) $line['student_id'], (float) $line['master']->amount);
                    }
                    if (!$inserted) {
                        $plan['created']--;
                        $plan['already']++;
                        $plan['amount'] = round($plan['amount'] - (float) $line['master']->amount, 2);
                    }
                }
            }
            unset($plan['lines']);

            return $plan;
        });
    }

    // ------------------------------------------------- correcting assignments

    /**
     * Remove one fee item from a student. Only allowed when nothing has ever been
     * paid on it (void the receipts first) and no fine was waived on it.
     */
    public function unassign(StudentFeeAllocation $allocation, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => 'Write why this fee is being removed.']);
        }

        DB::transaction(function () use ($allocation, $reason) {
            $a = StudentFeeAllocation::with('feeMaster.feeType')->lockForUpdate()->findOrFail($allocation->id);
            $name = $a->feeMaster?->feeType?->name ?? 'This fee';
            if (AcademicSession::feesLocked($a->feeMaster?->session_id)) {
                throw ValidationException::withMessages(['reason' => "{$name}: fees for this session are closed (year-end done)."]);
            }
            if ($a->isAdjustedAway()) {
                throw ValidationException::withMessages(['reason' => "{$name} has already been {$a->status} and is kept on record."]);
            }

            $paid = (float) $a->paid_amount > 0 || (float) $a->fine_paid > 0
                || FeePaymentItem::where('allocation_id', $a->id)
                    ->whereHas('payment', fn ($q) => $q->where('status', '!=', 'voided'))->exists();
            if ($paid) {
                throw ValidationException::withMessages(['reason' => "{$name} has payments. Revert those receipts before removing it."]);
            }
            if ((float) $a->fine_waived > 0) {
                throw ValidationException::withMessages(['reason' => "{$name} has a fine waiver on record and cannot be removed."]);
            }

            // Lines of reverted receipts point at this item; keep the receipts
            // complete by blocking removal when any exist.
            if (FeePaymentItem::where('allocation_id', $a->id)->exists()) {
                throw ValidationException::withMessages(['reason' => "{$name} appears on reverted receipts and is kept for the record. Give a 100% discount instead."]);
            }

            $a->delete();

            // The audit log keeps the full record; add why it was removed.
            \App\Models\AuditLog::where('auditable_type', StudentFeeAllocation::class)
                ->where('auditable_id', $a->id)->where('event', 'deleted')
                ->latest('id')->first()
                ?->update(['new_values' => ['removal_reason' => $reason]]);
        });
    }

    /**
     * Change a price for everyone who has it and still owes on it.
     * Items already paid beyond the new amount are left unchanged and reported.
     *
     * @return array{applied: int, skipped: int}
     */
    public function revisePrice(FeeMaster $master, float $newAmount, string $reason, ?int $userId): array
    {
        $reason = trim($reason);
        $newAmount = round($newAmount, 2);
        if ($newAmount < 0) {
            throw ValidationException::withMessages(['amount' => 'The new amount cannot be negative.']);
        }
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => 'Write why the price changes.']);
        }
        if (abs($newAmount - (float) $master->amount) < 0.01) {
            throw ValidationException::withMessages(['amount' => 'The new amount is the same as the current one.']);
        }

        return DB::transaction(function () use ($master, $newAmount, $reason, $userId) {
            $master = FeeMaster::lockForUpdate()->findOrFail($master->id);
            if ($master->is_arrears) {
                throw ValidationException::withMessages(['amount' => 'Arrears amounts differ for every student and cannot be repriced.']);
            }
            if (\App\Models\AcademicSession::feesLocked($master->session_id)) {
                throw ValidationException::withMessages(['amount' => 'Fees for this session are closed (year-end done), so prices cannot change.']);
            }
            $old = (float) $master->amount;
            $applied = 0;
            $skipped = 0;

            $items = StudentFeeAllocation::with('discount')->where('fee_master_id', $master->id)->lockForUpdate()->get();
            foreach ($items as $a) {
                if ($a->isAdjustedAway()) {
                    $skipped++;
                    continue;
                }
                $newDiscount = $a->discount && $a->discount->type === 'percentage'
                    ? $a->discount->amountFor($newAmount)
                    : min((float) $a->discount_amount, $newAmount);
                $newFinal = round(max(0, $newAmount - $newDiscount), 2);
                if ($newFinal + 0.009 < (float) $a->paid_amount) {
                    $skipped++; // already paid more than the new price
                    continue;
                }
                $a->discount_amount = $newDiscount;
                $a->final_amount = $newFinal;
                $a->syncStatus(force: true);
                \App\Services\Fees\FeeLedger::within(
                    ['type' => 'price_revision', 'reference' => "master #{$master->id}", 'note' => $reason, 'user_id' => $userId],
                    fn () => $a->save()
                );
                $applied++;
            }

            $master->update(['amount' => $newAmount]);
            FeeAmountRevision::create([
                'fee_master_id' => $master->id, 'old_amount' => $old, 'new_amount' => $newAmount,
                'reason' => $reason, 'applied_count' => $applied, 'skipped_count' => $skipped, 'user_id' => $userId,
            ]);

            return ['applied' => $applied, 'skipped' => $skipped];
        });
    }

    // ---------------------------------------------------------------- helpers

    /** @return array<int, array{fee_master_id: ?int, fee_type_name: string, class_id: ?int, amount: float, due_date: string, fine_amount: float}> */
    private function normaliseRows(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['fee_type_name'] ?? $row['type_name'] ?? ''));
            $amount = $row['amount'] ?? null;
            if ($name === '' && ($amount === null || (float) $amount <= 0)) {
                continue; // empty line in the form
            }
            if ($name === '') {
                throw ValidationException::withMessages(['fees' => 'Every fee row needs a fee head name.']);
            }
            if (!is_numeric($amount) || (float) $amount < 0) {
                throw ValidationException::withMessages(['fees' => "Enter an amount for \"{$name}\"."]);
            }
            if (empty($row['due_date']) || strtotime($row['due_date']) === false) {
                throw ValidationException::withMessages(['fees' => "Enter a due date for \"{$name}\"."]);
            }
            $fine = $row['fine_amount'] ?? 0;
            if ($fine !== null && $fine !== '' && (!is_numeric($fine) || (float) $fine < 0)) {
                throw ValidationException::withMessages(['fees' => "The fine for \"{$name}\" cannot be negative."]);
            }
            $clean[] = [
                'fee_master_id' => !empty($row['fee_master_id']) ? (int) $row['fee_master_id'] : null,
                'fee_type_name' => $name,
                'class_id' => !empty($row['class_id']) ? (int) $row['class_id'] : null,
                'amount' => round((float) $amount, 2),
                'due_date' => Carbon::parse($row['due_date'])->toDateString(),
                'fine_amount' => round((float) ($fine ?: 0), 2),
            ];
        }
        if (!$clean) {
            throw ValidationException::withMessages(['fees' => 'Add at least one fee head.']);
        }

        return $clean;
    }

    /** The group's fee type for a head name, creating the head and type if needed. */
    private function typeFor(FeeGroup $group, string $name, int $schoolId): FeeType
    {
        $head = FeeHead::findOrCreateByName($name, $schoolId);
        $type = FeeType::where('fee_group_id', $group->id)->where('fee_head_id', $head->id)->first();

        return $type ?? FeeType::create([
            'fee_group_id' => $group->id,
            'fee_head_id' => $head->id,
            'name' => $head->name,
            'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $head->name), 0, 6)) . '-' . $group->id,
        ]);
    }

    private function assertNoDuplicatePrices(FeeGroup $group): void
    {
        foreach ($group->feeTypes as $type) {
            $dupes = $type->feeMasters->groupBy(fn ($m) => $m->class_id ?? 'all')->filter(fn ($g) => $g->count() > 1);
            if ($dupes->isNotEmpty()) {
                $cls = $dupes->keys()->first();
                $label = $cls === 'all' ? 'all classes' : (\App\Models\SchoolClass::find($cls)?->name ?? "class #{$cls}");
                throw ValidationException::withMessages(['fees' => "\"{$type->name}\" has two prices for {$label}."]);
            }
        }
    }

    private function assignedMasterIds(FeeGroup $group): Collection
    {
        return StudentFeeAllocation::whereIn('fee_master_id', $group->masters()->pluck('fee_masters.id'))
            ->distinct()->pluck('fee_master_id');
    }

    private function renameForSession(string $name, ?string $from, string $to): string
    {
        if ($from && str_contains($name, $from)) {
            return str_replace($from, $to, $name);
        }
        // "Tuition 2026-27" → "Tuition 2027-28" when the session uses year ranges
        if (preg_match('/(20\d{2})\s*[-–]\s*(\d{2,4})/', $name, $m) && preg_match('/(20\d{2})\s*[-–]\s*(\d{2,4})/', $to, $t)) {
            return str_replace($m[0], $t[0], $name);
        }

        return $name . ' (' . $to . ')';
    }
}
