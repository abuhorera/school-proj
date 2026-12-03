<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\Income;
use App\Services\Fees\BankDepositService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The money figures on the Accounts dashboard, read from the database.
 *
 * What this replaces:
 *  - a twelve-month income/expense chart whose bars were two literal arrays in the Blade
 *    template, under a comment reading "Simulated Responsive Bars", with tooltips showing
 *    "₹45k", "₹30k" and so on as though they were real;
 *  - "Annual Inflow ₹8,92,000 / Annual Outflow ₹5,41,000 / Net Operating Surplus
 *    +₹3,51,000", three literals with no source at all;
 *  - petty cash of ₹45,000 hard-coded in both the controller and the view, and added into
 *    Total Cash & Bank, overstating the school's cash position by that amount.
 *
 * Counting rule, taken from the controller that was already here: a fee receipt posted to
 * Accounts has become an Income row, so only unposted receipts are added to income. Without
 * that, every posted receipt would be counted twice.
 */
class AccountsMetrics
{
    /**
     * Income and expense per calendar month, oldest first.
     *
     * @return list<array{month: string, label: string, income: float, expense: float}>
     */
    public function monthlySeries(int $months = 12): array
    {
        $start = Carbon::today()->startOfMonth()->subMonthsNoOverflow($months - 1);
        $end = Carbon::today()->endOfMonth();

        $incomes = $this->monthlyTotals(Income::query(), 'date', 'amount', $start, $end);
        $fees = $this->monthlyTotals(
            FeePayment::query()->whereNull('accounts_posted_at'),
            'payment_date',
            'amount_paid',
            $start,
            $end
        );
        $expenses = $this->monthlyTotals(Expense::query(), 'date', 'amount', $start, $end);

        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i);
            $key = $month->format('Y-m');

            $out[] = [
                'month' => $key,
                'label' => $month->format('M'),
                'income' => $this->money(($incomes[$key] ?? 0) + ($fees[$key] ?? 0)),
                'expense' => $this->money($expenses[$key] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Inflow, outflow and surplus over the current academic session, or the trailing
     * config('accounts.annual_months') months when the session has no dates.
     *
     * @return array{from: string, to: string, label: string, income: float, expense: float, surplus: float}
     */
    public function annual(): array
    {
        [$from, $to, $label] = $this->annualWindow();

        $income = $this->money(
            Income::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount')
            + FeePayment::whereNull('accounts_posted_at')
                ->whereDate('payment_date', '>=', $from)
                ->whereDate('payment_date', '<=', $to)
                ->sum('amount_paid')
        );

        $expense = $this->money(
            Expense::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount')
        );

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'label' => $label,
            'income' => $income,
            'expense' => $expense,
            'surplus' => $this->money($income - $expense),
        ];
    }

    /**
     * Money taken today: fee receipts not yet posted to Accounts, plus income recorded
     * directly. A posted receipt is already an Income row, so counting both would double it.
     */
    public function todayCollection(): float
    {
        $today = Carbon::today();

        return $this->money(
            FeePayment::whereNull('accounts_posted_at')->whereDate('payment_date', $today)->sum('amount_paid')
            + Income::whereDate('date', $today)->sum('amount')
        );
    }

    /**
     * This calendar month's income and expense, split into fees and everything else.
     *
     * One counting rule for the whole page. The KPI card used to add up
     * `source_type = 'fee_payment'` plus `source_type IS NULL` and nothing else, so an
     * Income row carrying any other source would vanish from "This Month Income" while
     * still appearing in the twelve-month chart below it — two figures on one screen,
     * quietly disagreeing. Everything is counted here, and the fee/other split is a
     * presentation detail rather than a filter that can drop rows.
     *
     * @return array{income: float, fees: float, other: float, expense: float, net: float}
     */
    public function monthToDate(): array
    {
        $start = Carbon::today()->startOfMonth();
        $end = Carbon::today()->endOfMonth();

        $unpostedFees = (float) FeePayment::whereNull('accounts_posted_at')
            ->whereDate('payment_date', '>=', $start)->whereDate('payment_date', '<=', $end)
            ->sum('amount_paid');

        $postedFees = (float) Income::where('source_type', 'fee_payment')
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
            ->sum('amount');

        $allIncome = (float) Income::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->sum('amount');

        $fees = $this->money($unpostedFees + $postedFees);
        $income = $this->money($unpostedFees + $allIncome);
        $expense = $this->money(
            Expense::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->sum('amount')
        );

        return [
            'income' => $income,
            'fees' => $fees,
            // Whatever is not a fee receipt, however it was recorded.
            'other' => $this->money($income - $fees),
            'expense' => $expense,
            'net' => $this->money($income - $expense),
        ];
    }

    /**
     * What the school holds: bank balances, the counter cash not yet banked, and the petty
     * chest. Petty cash comes from config and is zero unless a school sets it, because
     * nothing in this schema records it.
     *
     * @return array{bank: float, fee_cash_to_bank: float, petty_cash: float, total: float}
     */
    public function cashPosition(): array
    {
        $bank = $this->money(BankAccount::sum('current_balance'));
        $toBank = $this->money(max(0.0, app(BankDepositService::class)->cashToBank()));
        $petty = $this->money(config('accounts.petty_cash', 0));

        return [
            'bank' => $bank,
            'fee_cash_to_bank' => $toBank,
            'petty_cash' => $petty,
            'total' => $this->money($bank + $toBank + $petty),
        ];
    }

    // ---------------------------------------------------------------- helpers

    /**
     * The window "annual" covers. The current session's own dates win, so the figure lines
     * up with the year the school is actually running.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface, 2: string}
     */
    private function annualWindow(): array
    {
        $session = AcademicSession::whereKey(AcademicSession::currentId())->first();

        if ($session && $session->start_date && $session->end_date) {
            return [
                Carbon::parse($session->start_date),
                Carbon::parse($session->end_date),
                (string) $session->name,
            ];
        }

        $months = max(1, (int) config('accounts.annual_months', 12));

        return [
            Carbon::today()->startOfMonth()->subMonthsNoOverflow($months - 1),
            Carbon::today()->endOfMonth(),
            "Last {$months} months",
        ];
    }

    /**
     * One grouped query per source rather than one per month.
     *
     * @return array<string, float> "Y-m" => total
     */
    private function monthlyTotals($query, string $dateColumn, string $sumColumn, CarbonInterface $from, CarbonInterface $to): array
    {
        $expression = $this->yearMonth($dateColumn);

        return $query
            ->whereDate($dateColumn, '>=', $from)
            ->whereDate($dateColumn, '<=', $to)
            ->selectRaw("{$expression} as ym, SUM({$sumColumn}) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /** "Y-m" for the driver in use; these columns mix dates and datetimes. */
    private function yearMonth(string $column): string
    {
        return match (DB::getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}::date, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }
}
