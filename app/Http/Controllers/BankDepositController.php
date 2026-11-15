<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Income;
use App\Models\School;
use App\Services\Fees\AccountsPoster;
use App\Services\Fees\BankDepositService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Banking of fee cash and the daily "collected vs banked" view.
 * GET needs fees.view, POST needs fees.configure (config/permissions.php).
 */
class BankDepositController extends Controller
{
    public function index(Request $request, BankDepositService $deposits)
    {
        $banks = BankAccount::orderBy('bank_name')->get();
        $cashToBank = $deposits->cashToBank();

        // Closed shifts whose counted cash has not been banked yet.
        $shifts = DB::table('cashier_shifts')->where('status', 'closed')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('fee_bank_deposits')->whereColumn('fee_bank_deposits.cashier_shift_id', 'cashier_shifts.id'))
            ->orderByDesc('id')->take(15)->get()
            ->map(fn ($s) => (object) ['shift' => $s, 'suggested' => $deposits->suggestedFor($s)])
            ->filter(fn ($r) => $r->suggested > 0)->values();

        $history = DB::table('fee_bank_deposits')->join('bank_accounts', 'bank_accounts.id', '=', 'fee_bank_deposits.bank_account_id')
            ->select('fee_bank_deposits.*', 'bank_accounts.bank_name', 'bank_accounts.account_name')->orderByDesc('fee_bank_deposits.id')->take(30)->get();

        // Daily: cash received, bank money received, cash banked (last 30 days).
        $from = Carbon::today()->subDays(29);
        $incomes = Income::where('source_type', AccountsPoster::SOURCE)->where('date', '>=', $from->toDateString())->get(['date', 'amount', 'payment_method']);
        $banked = DB::table('fee_bank_deposits')->where('deposit_date', '>=', $from->toDateString())->get(['deposit_date', 'amount']);
        $daily = collect(range(0, 29))->map(function ($i) use ($from, $incomes, $banked) {
            $d = $from->copy()->addDays($i)->toDateString();
            $day = $incomes->filter(fn ($x) => substr((string) $x->date, 0, 10) === $d);

            return [
                'date' => $d,
                'cash' => round((float) $day->where('payment_method', 'Cash')->sum('amount'), 2),
                'bank' => round((float) $day->where('payment_method', '!=', 'Cash')->sum('amount'), 2),
                'banked' => round((float) $banked->filter(fn ($x) => substr((string) $x->deposit_date, 0, 10) === $d)->sum('amount'), 2),
            ];
        })->reverse()->values();

        $feeBankId = app(AccountsPoster::class)->feeBankAccountId();

        return view('fees.deposits', ['school' => School::first(), 'banks' => $banks, 'cashToBank' => $cashToBank, 'shifts' => $shifts,
            'history' => $history, 'daily' => $daily, 'feeBankId' => $feeBankId]);
    }

    public function store(Request $request, BankDepositService $deposits)
    {
        $data = $request->validate([
            'bank_account_id' => 'required|integer|exists:bank_accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'deposit_date' => 'required|date|before_or_equal:today',
            'cashier_shift_id' => 'nullable|integer',
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:500',
        ], ['bank_account_id.required' => 'Choose the bank account the cash was paid into.']);

        $deposits->deposit(
            (int) $data['bank_account_id'], (float) $data['amount'], $data['cashier_shift_id'] ?? null,
            Carbon::parse($data['deposit_date']), $data['reference'] ?? null, $data['note'] ?? null, $request->user()->id
        );

        return redirect()->route('fees.deposits')->with('success', '₹' . number_format((float) $data['amount'], 2) . ' recorded as banked. The bank balance in Accounts is updated.');
    }
}
