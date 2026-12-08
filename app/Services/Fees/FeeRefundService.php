<?php

namespace App\Services\Fees;

use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\FeeRefund;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Refunds of fee credit, with the same two-person rule as write-offs and concessions.
 *
 * When a refund is approved the credit goes down, the money leaves the school's books as an
 * Accounts expense (bank balance down for non-cash), and cash refunds come out of the
 * approver's open cashier shift and out of the "cash to bank" pool.
 */
class FeeRefundService
{
    public const EXPENSE_SOURCE = 'fee_refund';

    public function __construct(private FeeCredit $credit, private AccountsPoster $accounts)
    {
    }

    /** @return array{status: 'applied'|'pending', refund: FeeRefund} */
    public function request(Student $student, float $amount, string $mode, ?string $reference, string $reason, User $user): array
    {
        $amount = round($amount, 2);
        if (!in_array($mode, FeeRefund::MODES, true)) {
            throw ValidationException::withMessages(['mode' => 'Choose how the money is paid back.']);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount to refund.']);
        }
        if (mb_strlen(trim($reason)) < 3) {
            throw ValidationException::withMessages(['reason' => 'Write why the refund is being made.']);
        }
        $balance = $this->credit->balance($student->id);
        if ($amount - $balance > 0.009) {
            throw ValidationException::withMessages(['amount' => sprintf('This student only has ₹%s of credit to refund.', number_format($balance, 2))]);
        }

        $data = [
            'student_id' => $student->id, 'status' => FeeRefund::PENDING, 'amount' => $amount, 'mode' => $mode,
            'reference' => $reference ?: null, 'reason' => trim($reason), 'requested_by' => $user->id,
        ];

        if (!Gate::forUser($user)->allows('fees.concession.approve')) {
            return DB::transaction(function () use ($student, $data) {
                $this->credit->lockStudent($student->id);
                if (FeeRefund::where('student_id', $student->id)->where('status', FeeRefund::PENDING)->exists()) {
                    throw ValidationException::withMessages(['student' => 'A refund for this student is already waiting for approval.']);
                }

                return ['status' => 'pending', 'refund' => FeeRefund::create($data)];
            });
        }

        return DB::transaction(function () use ($data, $user) {
            $refund = FeeRefund::create($data);
            $this->apply($refund, $user, 'Applied directly');

            return ['status' => 'applied', 'refund' => $refund->fresh()];
        });
    }

    public function approve(FeeRefund $refund, User $approver, ?string $note = null): FeeRefund
    {
        return DB::transaction(function () use ($refund, $approver, $note) {
            $refund = FeeRefund::lockForUpdate()->findOrFail($refund->id);
            $this->assertPending($refund);
            if ((int) $refund->requested_by === (int) $approver->id) {
                throw ValidationException::withMessages(['refund' => 'You cannot approve your own request — another approver has to.']);
            }
            $this->apply($refund, $approver, trim((string) $note) ?: null);

            return $refund->fresh();
        });
    }

    public function reject(FeeRefund $refund, User $approver, string $note): FeeRefund
    {
        if (mb_strlen(trim($note)) < 3) {
            throw ValidationException::withMessages(['decision_note' => 'Write why the request is rejected.']);
        }

        return DB::transaction(function () use ($refund, $approver, $note) {
            $refund = FeeRefund::lockForUpdate()->findOrFail($refund->id);
            $this->assertPending($refund);
            $refund->update(['status' => FeeRefund::REJECTED, 'decided_by' => $approver->id, 'decided_at' => now(), 'decision_note' => trim($note)]);

            return $refund;
        });
    }

    public function cancel(FeeRefund $refund, User $user): FeeRefund
    {
        return DB::transaction(function () use ($refund, $user) {
            $refund = FeeRefund::lockForUpdate()->findOrFail($refund->id);
            $this->assertPending($refund);
            if ((int) $refund->requested_by !== (int) $user->id && !Gate::forUser($user)->allows('fees.concession.approve')) {
                throw ValidationException::withMessages(['refund' => 'Only the person who asked, or an approver, can withdraw this request.']);
            }
            $refund->update(['status' => FeeRefund::CANCELLED, 'decided_by' => $user->id, 'decided_at' => now()]);

            return $refund;
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Inside the caller's transaction. */
    private function apply(FeeRefund $refund, User $by, ?string $decisionNote): void
    {
        $amount = round((float) $refund->amount, 2);
        $this->credit->lockStudent($refund->student_id);

        $balance = $this->credit->balance($refund->student_id);
        if ($amount - $balance > 0.009) {
            throw ValidationException::withMessages(['refund' => sprintf('The student now has only ₹%s of credit (it was used since the request).', number_format($balance, 2))]);
        }

        $isCash = $refund->mode === 'Cash';
        $shiftId = null;
        if ($isCash) {
            $shift = DB::table('cashier_shifts')->where('status', 'open')->where('user_id', $by->id)->latest('id')->lockForUpdate()->first();
            if ($shift) {
                DB::table('cashier_shifts')->where('id', $shift->id)->update(['expected_cash' => DB::raw('expected_cash - ' . $amount), 'updated_at' => now()]);
                $shiftId = $shift->id;
            }
        }

        $this->credit->add($refund->student_id, -$amount, 'refund', ['refund_id' => $refund->id, 'note' => $refund->reason, 'user_id' => $by->id]);

        $head = ExpenseHead::firstOrCreate(['name' => 'Fee Refunds'], ['school_id' => School::first()?->id ?? 1, 'description' => 'Fee credit paid back to parents']);
        $bankId = $isCash ? null : $this->accounts->feeBankAccountId();
        $student = Student::find($refund->student_id);
        $who = $student ? trim($student->first_name . ' ' . $student->last_name) : 'Student';
        $inv = "REF-{$refund->id}";
        Expense::create([
            'school_id' => School::first()?->id ?? 1, 'name' => "Fee refund {$inv} — {$who}", 'title' => "Fee refund {$inv} — {$who}",
            'expense_head_id' => $head->id, 'category' => $head->name, 'date' => now()->toDateString(), 'amount' => $amount,
            'invoice_no' => $inv, 'invoice_number' => $inv, 'school_bank_account_id' => $bankId,
            'description' => "{$refund->mode}: {$refund->reason}", 'remarks' => "{$refund->mode}: {$refund->reason}",
            'source_type' => self::EXPENSE_SOURCE, 'source_id' => $refund->id,
        ]);
        if ($bankId && ($account = BankAccount::lockForUpdate()->find($bankId))) {
            $account->current_balance = round((float) $account->current_balance - $amount, 2);
            $account->save();
        }

        $refund->update([
            'status' => FeeRefund::APPROVED, 'cashier_shift_id' => $shiftId, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $decisionNote,
        ]);
    }

    private function assertPending(FeeRefund $r): void
    {
        if ($r->status !== FeeRefund::PENDING) {
            throw ValidationException::withMessages(['refund' => "This request was already {$r->status}."]);
        }
    }
}
