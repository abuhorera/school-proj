<?php

namespace App\Services\Fees;

use App\Models\BankAccount;
use App\Models\Income;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves fee cash from the counter to the bank. Fee cash that has been received but not
 * yet banked is "cash to bank": cash fee incomes minus deposits made.
 */
class BankDepositService
{
    /** Fee cash received and not yet banked. */
    public function cashToBank(): float
    {
        $received = (float) Income::where('source_type', AccountsPoster::SOURCE)->where('payment_method', 'Cash')->sum('amount');
        $banked = (float) DB::table('fee_bank_deposits')->sum('amount');
        // Cash paid back to parents (refunds of fee credit) is no longer held.
        $refunded = \Illuminate\Support\Facades\Schema::hasTable('fee_refunds')
            ? (float) DB::table('fee_refunds')->where('status', 'approved')->where('mode', 'Cash')->sum('amount') : 0.0;

        return round($received - $banked - $refunded, 2);
    }

    public function deposit(int $bankAccountId, float $amount, ?int $shiftId, Carbon $date, ?string $reference, ?string $note, ?int $userId): int
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount banked.']);
        }

        return DB::transaction(function () use ($bankAccountId, $amount, $shiftId, $date, $reference, $note, $userId) {
            $bank = BankAccount::lockForUpdate()->find($bankAccountId);
            if (!$bank) {
                throw ValidationException::withMessages(['bank_account_id' => 'Choose the bank account the cash was paid into.']);
            }
            if ($shiftId) {
                $shift = DB::table('cashier_shifts')->where('id', $shiftId)->lockForUpdate()->first();
                if (!$shift || $shift->status !== 'closed') {
                    throw ValidationException::withMessages(['cashier_shift_id' => 'Cash can only be banked for a closed shift.']);
                }
                if (DB::table('fee_bank_deposits')->where('cashier_shift_id', $shiftId)->exists()) {
                    throw ValidationException::withMessages(['cashier_shift_id' => "Shift #{$shiftId} already has a bank deposit."]);
                }
            }

            $available = $this->cashToBank();
            if ($amount - $available > 0.009) {
                throw ValidationException::withMessages(['amount' => sprintf('Only ₹%s of fee cash is waiting to be banked.', number_format(max(0, $available), 2))]);
            }

            $id = DB::table('fee_bank_deposits')->insertGetId([
                'bank_account_id' => $bank->id, 'cashier_shift_id' => $shiftId, 'amount' => $amount, 'deposit_date' => $date->toDateString(),
                'reference' => $reference ?: null, 'note' => $note ?: null, 'deposited_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $bank->current_balance = round((float) $bank->current_balance + $amount, 2);
            $bank->save();

            return $id;
        });
    }

    /** Cash counted at close of a shift, less the float that stays in the drawer. */
    public function suggestedFor(object $shift): float
    {
        return max(0.0, round((float) $shift->actual_cash - (float) $shift->opening_float, 2));
    }
}
