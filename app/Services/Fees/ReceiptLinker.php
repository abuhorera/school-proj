<?php

namespace App\Services\Fees;

use App\Models\FeePayment;
use App\Models\FeePaymentItem;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finishes a receipt that was taken but never applied to a fee item: the whole receipt is put
 * on one fee item, which then counts it as paid. Used from the Data Review screen.
 */
class ReceiptLinker
{
    public function __construct(private LateFineCalculator $fines)
    {
    }

    public function apply(FeePayment $payment, int $allocationId, ?int $userId): void
    {
        DB::transaction(function () use ($payment, $allocationId, $userId) {
            $payment = FeePayment::withVoided()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->isVoided()) {
                throw ValidationException::withMessages(['allocation_id' => 'That receipt was reverted.']);
            }
            if ($payment->items()->exists() || $payment->allocation_id || (float) $payment->advance_amount > 0) {
                throw ValidationException::withMessages(['allocation_id' => 'That receipt already belongs to a fee.']);
            }

            $a = StudentFeeAllocation::lockForUpdate()->find($allocationId);
            if (!$a || (int) $a->student_id !== (int) $payment->student_id) {
                throw ValidationException::withMessages(['allocation_id' => 'Choose one of this student\'s fee items.']);
            }
            if (\App\Models\AcademicSession::feesLocked($a->feeMaster?->session_id)) {
                throw ValidationException::withMessages(['allocation_id' => 'Fees for that fee\'s session are closed.']);
            }

            $amount = round((float) $payment->amount_paid, 2);
            if ($amount - $a->balance > 0.009) {
                throw ValidationException::withMessages(['allocation_id' => sprintf('That fee owes only ₹%s but the receipt is ₹%s. Choose a fee that owes at least the receipt amount, or revert the receipt.', number_format($a->balance, 2), number_format($amount, 2))]);
            }

            FeePaymentItem::create(['fee_payment_id' => $payment->id, 'allocation_id' => $a->id, 'amount' => $amount, 'fine' => 0]);
            $this->fines->freeze($a, \Carbon\Carbon::parse($payment->payment_date));
            $a->paid_amount = round((float) $a->paid_amount + $amount, 2);
            $a->syncStatus();
            FeeLedger::within(
                ['type' => 'payment', 'fee_payment_id' => $payment->id, 'reference' => $payment->invoice_no, 'note' => 'Receipt applied to the fee in Data Review', 'user_id' => $userId],
                fn () => $a->save()
            );
            DB::table('fee_payments')->where('id', $payment->id)->update(['allocation_id' => $a->id, 'updated_at' => now()]);
        });
    }
}
