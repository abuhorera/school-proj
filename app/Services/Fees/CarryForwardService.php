<?php

namespace App\Services\Fees;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeMaster;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Year-end carry forward.
 *
 * Each student's unpaid fees of the closing session are moved into ONE "Arrears" fee item
 * in the next session: the old items are written down to what was actually paid on them
 * (so they no longer show as owed) and the Arrears item is charged with the total. The
 * late fine already built up stays on the old item and is still collectible. Everything is
 * recorded in the fee ledger (type "carry_forward") and in fee_carry_forwards.
 *
 * Running it again later only picks up what is unpaid by then and adds it to the same
 * Arrears item, so it is safe to repeat.
 */
class CarryForwardService
{
    public function __construct(private LateFineCalculator $fines)
    {
    }

    /**
     * Who would be carried, without writing anything.
     *
     * @return array{rows: Collection, total: float, leavers: Collection, leavers_total: float}
     */
    public function plan(AcademicSession $from, AcademicSession $to, bool $includeLeft = false): array
    {
        $this->assertSessions($from, $to);

        $items = StudentFeeAllocation::with(['feeMaster.feeType', 'student.latestEnrollment.schoolClass', 'student.latestEnrollment.section'])
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
            ->whereHas('feeMaster', fn ($m) => $m->where('session_id', $from->id))
            ->get()->filter(fn ($a) => $a->balance > 0);

        $byStudent = $items->groupBy('student_id')->map(fn ($group) => [
            'student' => $group->first()->student,
            'items' => $group->values(),
            'amount' => round($group->sum(fn ($a) => $a->balance), 2),
        ])->filter(fn ($r) => $r['student'])->values();

        $leavers = $byStudent->filter(fn ($r) => $r['student']->status !== 'active')->values();
        $rows = $includeLeft ? $byStudent : $byStudent->filter(fn ($r) => $r['student']->status === 'active')->values();

        return [
            'rows' => $rows,
            'total' => round($rows->sum('amount'), 2),
            'leavers' => $includeLeft ? collect() : $leavers,
            'leavers_total' => $includeLeft ? 0.0 : round($leavers->sum('amount'), 2),
        ];
    }

    /** @return array{students: int, amount: float, leavers_skipped: int} */
    public function run(AcademicSession $from, AcademicSession $to, Carbon $dueDate, bool $includeLeft, bool $lockFrom, ?int $userId): array
    {
        $plan = $this->plan($from, $to, $includeLeft);
        if ($plan['rows']->isEmpty()) {
            throw ValidationException::withMessages(['from_session_id' => "Nothing is unpaid in {$from->name}, so there is nothing to carry forward."]);
        }

        return DB::transaction(function () use ($plan, $from, $to, $dueDate, $lockFrom, $userId) {
            $master = $this->arrearsMaster($from, $to, $dueDate);
            $students = 0;
            $amount = 0.0;

            foreach ($plan['rows'] as $row) {
                $items = StudentFeeAllocation::whereIn('id', $row['items']->pluck('id'))->lockForUpdate()->get()
                    ->filter(fn ($a) => in_array($a->status, StudentFeeAllocation::OUTSTANDING, true) && $a->balance > 0);
                if ($items->isEmpty()) {
                    continue;
                }

                $carried = 0.0;
                foreach ($items as $a) {
                    $this->fines->freeze($a); // the fine built up so far stays on the old item
                    $carried += $a->balance;
                    $a->final_amount = round((float) $a->paid_amount, 2);
                    $a->status = (float) $a->paid_amount > 0 ? StudentFeeAllocation::STATUS_PAID : StudentFeeAllocation::STATUS_CARRIED;
                    FeeLedger::within(
                        ['type' => 'carry_forward', 'reference' => "to {$to->name}", 'note' => 'Unpaid fee moved to Arrears', 'user_id' => $userId],
                        fn () => $a->save()
                    );
                }
                $carried = round($carried, 2);

                $arrears = StudentFeeAllocation::where('student_id', $row['student']->id)->where('fee_master_id', $master->id)->lockForUpdate()->first();
                FeeLedger::within(['type' => 'carry_forward', 'reference' => "from {$from->name}", 'note' => 'Arrears carried forward', 'user_id' => $userId], function () use (&$arrears, $row, $master, $carried) {
                    if ($arrears) {
                        $arrears->final_amount = round((float) $arrears->final_amount + $carried, 2);
                        $arrears->syncStatus(force: true);
                        $arrears->save();
                    } else {
                        $arrears = StudentFeeAllocation::create([
                            'student_id' => $row['student']->id, 'fee_master_id' => $master->id, 'discount_amount' => 0,
                            'final_amount' => $carried, 'paid_amount' => 0, 'status' => StudentFeeAllocation::STATUS_UNPAID,
                        ]);
                    }
                });

                $log = DB::table('fee_carry_forwards')->where(['from_session_id' => $from->id, 'to_session_id' => $to->id, 'student_id' => $row['student']->id])->first();
                if ($log) {
                    DB::table('fee_carry_forwards')->where('id', $log->id)->update([
                        'amount' => round((float) $log->amount + $carried, 2),
                        'source_allocation_ids' => json_encode(array_values(array_unique(array_merge(json_decode($log->source_allocation_ids, true) ?: [], $items->pluck('id')->all())))),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('fee_carry_forwards')->insert([
                        'from_session_id' => $from->id, 'to_session_id' => $to->id, 'student_id' => $row['student']->id, 'amount' => $carried,
                        'new_allocation_id' => $arrears->id, 'source_allocation_ids' => json_encode($items->pluck('id')->all()),
                        'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                $students++;
                $amount += $carried;
            }

            if ($lockFrom) {
                $this->lock($from, $userId);
            }

            return ['students' => $students, 'amount' => round($amount, 2), 'leavers_skipped' => $plan['leavers']->count()];
        });
    }

    public function lock(AcademicSession $session, ?int $userId): void
    {
        $session->forceFill(['fees_locked_at' => now(), 'fees_locked_by' => $userId])->save();
    }

    public function unlock(AcademicSession $session): void
    {
        $session->forceFill(['fees_locked_at' => null, 'fees_locked_by' => null])->save();
    }

    /** The shared Arrears fee (one per session pair) that every carried amount is charged on. */
    private function arrearsMaster(AcademicSession $from, AcademicSession $to, Carbon $dueDate): FeeMaster
    {
        $schoolId = $to->school_id ?? 1;
        $head = FeeHead::firstOrCreate(['name' => 'Arrears'], ['school_id' => $schoolId, 'description' => 'Unpaid fees carried forward from an earlier session', 'is_active' => true]);
        $group = FeeGroup::firstOrCreate(
            ['name' => "Arrears carried from {$from->name}", 'session_id' => $to->id],
            ['school_id' => $schoolId, 'description' => 'Created by year-end carry forward. Amounts differ for every student.']
        );
        $type = FeeType::firstOrCreate(['fee_group_id' => $group->id, 'name' => "Arrears {$from->name}"], ['fee_head_id' => $head->id]);

        return FeeMaster::firstOrCreate(
            ['fee_type_id' => $type->id, 'session_id' => $to->id, 'is_arrears' => true],
            ['school_id' => $schoolId, 'class_id' => null, 'amount' => 0, 'due_date' => $dueDate->toDateString(), 'fine_amount' => 0]
        );
    }

    private function assertSessions(AcademicSession $from, AcademicSession $to): void
    {
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['to_session_id' => 'Choose a different session to carry the fees into.']);
        }
        if (AcademicSession::feesLocked($from->id)) {
            throw ValidationException::withMessages(['from_session_id' => "Fees for {$from->name} are closed (locked). Unlock it before carrying fees from it."]);
        }
        if (AcademicSession::feesLocked($to->id)) {
            throw ValidationException::withMessages(['to_session_id' => "Fees for {$to->name} are closed (locked). Choose an open session to carry fees into."]);
        }
        if ($from->start_date && $to->start_date && Carbon::parse($to->start_date)->lt(Carbon::parse($from->start_date))) {
            throw ValidationException::withMessages(['to_session_id' => "Fees cannot be carried backward from {$from->name} into {$to->name}."]);
        }
    }
}
