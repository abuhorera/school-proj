<?php

namespace App\Services\Fees;

use App\Models\BankAccount;
use App\Models\FeePayment;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Posts fee receipts to Accounts, once each.
 *
 * Every receipt becomes an Accounts income (one per payment mode when it was split).
 * Cash stays "cash in hand" until someone banks it (BankDepositService); every other mode
 * goes straight to the school's fee bank account (config fees.accounts.bank_account_id).
 * Reverting a receipt removes its incomes and takes the money back off the bank balance.
 *
 * Runs inside the caller's transaction, so a receipt and its Accounts entries stand or
 * fall together.
 */
class AccountsPoster
{
    public const SOURCE = 'fee_payment';

    public function post(FeePayment $payment): void
    {
        if ($payment->accounts_posted_at) {
            return;
        }

        $head = IncomeHead::firstOrCreate(
            ['name' => config('fees.accounts.income_head', 'Student Fees')],
            ['school_id' => School::first()?->id ?? 1, 'description' => 'Fees collected through the Fees module']
        );
        $bankId = $this->feeBankAccountId();
        $date = \Carbon\Carbon::parse($payment->payment_date)->toDateString();
        $student = $payment->student ?? \App\Models\Student::find($payment->student_id);
        $who = $student ? trim($student->first_name . ' ' . $student->last_name) : 'Student';

        foreach ($this->parts($payment) as $key => [$mode, $amount]) {
            $isCash = $mode === 'Cash';
            $bankForPart = $isCash ? null : $bankId;

            $income = Income::firstOrCreate(
                ['source_type' => self::SOURCE, 'source_id' => $payment->id, 'source_part' => $key],
                [
                    'school_id' => School::first()?->id ?? 1,
                    'income_head_id' => $head->id,
                    'name' => "Fee receipt {$payment->invoice_no} — {$who}",
                    'invoice_no' => $payment->invoice_no . ($key === 'main' ? '' : "/{$key}"),
                    'invoice_number' => $payment->invoice_no . ($key === 'main' ? '' : "/{$key}"),
                    'date' => $date,
                    'amount' => $amount,
                    'payment_method' => $mode,
                    'school_bank_account_id' => $bankForPart,
                    'note' => "Posted automatically from fee receipt {$payment->invoice_no}",
                    'description' => "Posted automatically from fee receipt {$payment->invoice_no}",
                ]
            );

            if ($income->wasRecentlyCreated) {
                $this->moveBank($bankForPart, $amount);
            }
        }

        DB::table('fee_payments')->where('id', $payment->id)->update(['accounts_posted_at' => now()]);
        $payment->accounts_posted_at = now();
    }

    /** Takes a reverted receipt back out of Accounts. */
    public function reverse(FeePayment $payment): void
    {
        foreach (Income::where('source_type', self::SOURCE)->where('source_id', $payment->id)->lockForUpdate()->get() as $income) {
            $this->moveBank($income->school_bank_account_id, -(float) $income->amount);
            $income->delete();
        }
        DB::table('fee_payments')->where('id', $payment->id)->update(['accounts_posted_at' => null]);
    }

    /** @return array<string, array{0: string, 1: float}> part key => [mode, amount] */
    private function parts(FeePayment $payment): array
    {
        $splits = DB::table('fee_payment_splits')->where('fee_payment_id', $payment->id)->get();
        if ($splits->isEmpty()) {
            return ['main' => [$payment->payment_method, round((float) $payment->amount_paid, 2)]];
        }

        $parts = [];
        foreach ($splits as $s) {
            $key = strtolower(preg_replace('/[^a-z]+/i', '', $s->tender_mode)) ?: 'part' . $s->id;
            $parts[$key] = [$s->tender_mode, round((float) $s->amount, 2)];
        }

        return $parts;
    }

    public function feeBankAccountId(): ?int
    {
        $id = config('fees.accounts.bank_account_id');

        return $id && BankAccount::whereKey($id)->exists() ? (int) $id : null;
    }

    private function moveBank(?int $bankId, float $amount): void
    {
        if (!$bankId || $amount == 0.0) {
            return;
        }
        $account = BankAccount::lockForUpdate()->find($bankId);
        if ($account) {
            $account->current_balance = round((float) $account->current_balance + $amount, 2);
            $account->save();
        }
    }
}
