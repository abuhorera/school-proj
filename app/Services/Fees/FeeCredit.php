<?php

namespace App\Services\Fees;

use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A student's fee credit: money the school holds for them (an advance, or an overpayment).
 *
 * Entries are only ever added: a credit is spent on dues ("applied") or paid back ("refund"),
 * and a mistake is undone by a reversing entry. The balance is the sum of the entries.
 */
class FeeCredit
{
    public const LABELS = [
        'advance' => 'Advance received',
        'advance_reversed' => 'Advance reverted',
        'applied' => 'Used to pay fees',
        'applied_reversed' => 'Use of credit reverted',
        'refund' => 'Refunded',
    ];

    public function __construct(private LateFineCalculator $fines)
    {
    }

    public function balance(int $studentId): float
    {
        return round((float) DB::table('fee_credit_entries')->where('student_id', $studentId)->sum('amount'), 2);
    }

    /** Serialises changes to one student's credit (a no-op on SQLite, a row lock elsewhere). */
    public function lockStudent(int $studentId): void
    {
        DB::table('students')->where('id', $studentId)->lockForUpdate()->first();
    }

    public function add(int $studentId, float $amount, string $type, array $meta = []): int
    {
        return (int) DB::table('fee_credit_entries')->insertGetId([
            'student_id' => $studentId,
            'entry_type' => $type,
            'amount' => round($amount, 2),
            'allocation_id' => $meta['allocation_id'] ?? null,
            'fee_payment_id' => $meta['fee_payment_id'] ?? null,
            'refund_id' => $meta['refund_id'] ?? null,
            'batch' => $meta['batch'] ?? null,
            'note' => isset($meta['note']) ? mb_substr((string) $meta['note'], 0, 500) : null,
            'user_id' => $meta['user_id'] ?? null,
            'created_at' => now(),
        ]);
    }

    /**
     * Spend credit on the student's oldest unpaid fees. No cash moves and no receipt is made;
     * the fee items are marked paid by credit and the fee ledger records it.
     *
     * @return array{batch: string, applied: float, items: int}
     */
    public function apply(Student $student, float $amount, ?int $userId): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount of credit to use.']);
        }

        return DB::transaction(function () use ($student, $amount, $userId) {
            $this->lockStudent($student->id);

            $balance = $this->balance($student->id);
            if ($amount - $balance > 0.009) {
                throw ValidationException::withMessages(['amount' => sprintf('This student only has ₹%s of credit.', number_format($balance, 2))]);
            }

            $items = StudentFeeAllocation::with('feeMaster')->where('student_id', $student->id)
                ->whereIn('status', StudentFeeAllocation::OUTSTANDING)->lockForUpdate()->get()
                ->filter(fn ($a) => $a->balance > 0 && !\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id))
                ->sortBy(fn ($a) => [$a->feeMaster?->due_date ?? '9999-12-31', $a->id])->values();

            $owed = round($items->sum(fn ($a) => $a->balance), 2);
            if ($amount - $owed > 0.009) {
                throw ValidationException::withMessages(['amount' => sprintf('Only ₹%s of fees are unpaid, so no more than that can be paid from credit.', number_format($owed, 2))]);
            }

            $batch = 'CR-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
            $left = $amount;
            $count = 0;
            foreach ($items as $a) {
                if ($left <= 0) {
                    break;
                }
                $take = round(min($left, $a->balance), 2);
                $this->fines->freeze($a);
                $a->paid_amount = round((float) $a->paid_amount + $take, 2);
                $a->syncStatus();
                FeeLedger::within(['type' => 'credit_applied', 'reference' => $batch, 'note' => 'Paid from fee credit', 'user_id' => $userId], fn () => $a->save());
                $this->add($student->id, -$take, 'applied', ['allocation_id' => $a->id, 'batch' => $batch, 'user_id' => $userId]);
                $left = round($left - $take, 2);
                $count++;
            }

            return ['batch' => $batch, 'applied' => $amount, 'items' => $count];
        });
    }

    /** Takes back a use of credit: the fee items owe again and the credit is restored. */
    public function reverse(string $batch, ?int $userId): float
    {
        return DB::transaction(function () use ($batch, $userId) {
            $applied = DB::table('fee_credit_entries')->where('batch', $batch)->where('entry_type', 'applied')->get();
            if ($applied->isEmpty()) {
                throw ValidationException::withMessages(['batch' => 'No such use of credit.']);
            }
            $this->lockStudent((int) $applied->first()->student_id);
            if (DB::table('fee_credit_entries')->where('batch', $batch)->where('entry_type', 'applied_reversed')->exists()) {
                throw ValidationException::withMessages(['batch' => 'This use of credit was already reverted.']);
            }

            $total = 0.0;
            foreach ($applied as $e) {
                $x = abs((float) $e->amount);
                $a = StudentFeeAllocation::lockForUpdate()->find($e->allocation_id);
                if (!$a || (float) $a->paid_amount + 0.009 < $x) {
                    throw ValidationException::withMessages(['batch' => 'A fee paid from this credit has since changed, so it cannot be reverted automatically.']);
                }
                $a->paid_amount = round((float) $a->paid_amount - $x, 2);
                $a->syncStatus(force: true);
                FeeLedger::within(['type' => 'credit_reversed', 'reference' => $batch, 'note' => 'Use of fee credit reverted', 'user_id' => $userId], fn () => $a->save());
                $this->add((int) $e->student_id, $x, 'applied_reversed', ['allocation_id' => $a->id, 'batch' => $batch, 'user_id' => $userId]);
                $total += $x;
            }

            return round($total, 2);
        });
    }
}
