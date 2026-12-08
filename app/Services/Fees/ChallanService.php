<?php

namespace App\Services\Fees;

use App\Models\FeeChallan;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bank deposit challans: made for specific unpaid fee items, valid until a date,
 * and posted as a fee receipt only when someone confirms the bank received the money.
 */
class ChallanService
{
    public function __construct(private ExternalPaymentService $external)
    {
    }

    /** @param  list<int>|null  $allocationIds  null = every unpaid item of the student */
    public function generate(Student $student, ?array $allocationIds, Carbon $validUntil, ?int $userId): FeeChallan
    {
        $bank = config('fees.challan_bank');
        if (empty($bank['name']) || empty($bank['account'])) {
            throw ValidationException::withMessages(['bank' => 'Set the school bank account for challans first (FEE_CHALLAN_BANK_NAME and FEE_CHALLAN_BANK_ACCOUNT in .env).']);
        }
        if ($validUntil->lt(now()->startOfDay())) {
            throw ValidationException::withMessages(['due_date' => 'The challan cannot expire in the past.']);
        }

        return DB::transaction(function () use ($student, $allocationIds, $validUntil, $userId, $bank) {
            $items = StudentFeeAllocation::with('feeMaster.feeType.feeGroup')->where('student_id', $student->id)
                ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
                ->when($allocationIds, fn ($q) => $q->whereIn('id', $allocationIds))
                ->lockForUpdate()->get()
                ->filter(fn ($a) => $a->balance > 0 && !\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id));

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'This student has nothing unpaid to make a challan for.']);
            }

            // A fee that already has an open challan would be paid twice if a second one went out.
            $busy = FeeChallan::where('student_id', $student->id)->where('status', FeeChallan::GENERATED)->where('due_date', '>=', now()->toDateString())->get();
            foreach ($busy as $open) {
                $overlap = array_intersect(array_keys($open->itemLines()), $items->pluck('id')->all());
                if ($overlap) {
                    throw ValidationException::withMessages(['items' => "Challan {$open->challan_no} is already open for some of these fees. Cancel it first or wait for it to expire."]);
                }
            }

            $lines = $items->mapWithKeys(fn ($a) => [$a->id => $a->balance])->all();

            return FeeChallan::create([
                'school_id' => $student->school_id ?? 1,
                'student_id' => $student->id,
                'challan_no' => $this->nextNumber(),
                'amount' => round(array_sum($lines), 2),
                'due_date' => $validUntil->toDateString(),
                'challan_type' => $items->map(fn ($a) => $a->feeMaster?->feeType?->feeGroup?->name)->filter()->unique()->implode(', ') ?: 'School Fees',
                'bank_name' => $bank['name'],
                'account_no' => $bank['account'],
                'status' => FeeChallan::GENERATED,
                'items' => json_encode($lines),
                'generated_by' => $userId,
            ]);
        });
    }

    /** Confirms the bank received the money: the challan becomes a fee receipt. */
    public function markPaid(FeeChallan $challan, ?string $bankReference, ?Carbon $paidOn, ?int $userId)
    {
        if ($challan->status === FeeChallan::CANCELLED) {
            throw ValidationException::withMessages(['payment' => 'A cancelled challan cannot be marked paid.']);
        }
        if ($challan->reconciled_at) {
            throw ValidationException::withMessages(['payment' => 'This challan was already settled outside the system.']);
        }
        if ($challan->fee_payment_id) {
            return $this->external->post($challan, $userId);
        }
        $challan->forceFill(['status' => FeeChallan::PAID, 'bank_reference' => $bankReference ?: $challan->bank_reference, 'paid_date' => ($paidOn ?? now())->toDateString()])->save();

        return $this->external->post($challan, $userId);
    }

    public function cancel(FeeChallan $challan, string $reason): void
    {
        if ($challan->status !== FeeChallan::GENERATED && $challan->status !== FeeChallan::EXPIRED) {
            throw ValidationException::withMessages(['cancel' => "A {$challan->status} challan cannot be cancelled."]);
        }
        if (mb_strlen(trim($reason)) < 3) {
            throw ValidationException::withMessages(['reason' => 'Write why the challan is cancelled.']);
        }
        $challan->forceFill(['status' => FeeChallan::CANCELLED, 'cancel_reason' => trim($reason)])->save();
    }

    /** Open challans past their date become Expired. Returns how many. */
    public function expireOverdue(): int
    {
        return FeeChallan::where('status', FeeChallan::GENERATED)->where('due_date', '<', now()->toDateString())
            ->get()->each(fn ($c) => $c->forceFill(['status' => FeeChallan::EXPIRED])->save())->count();
    }

    /** CH-<year>-<5 digits>, gap-free, continuing after the highest existing number. */
    private function nextNumber(): string
    {
        $key = 'CH-' . now()->format('Y');
        $start = (int) DB::table('fee_challans')->where('challan_no', 'like', $key . '-%')->get(['challan_no'])
            ->map(fn ($r) => (int) substr($r->challan_no, strlen($key) + 1))->max();

        DB::table('fee_receipt_sequences')->insertOrIgnore(['key' => $key, 'last_number' => $start, 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('fee_receipt_sequences')->where('key', $key)->lockForUpdate()->first();
        $next = max((int) $row->last_number, $start) + 1;
        DB::table('fee_receipt_sequences')->where('id', $row->id)->update(['last_number' => $next, 'updated_at' => now()]);

        return $key . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
