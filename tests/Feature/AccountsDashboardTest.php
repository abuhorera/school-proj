<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Income;
use App\Services\AccountsMetrics;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The Accounting dashboard (/accounting/dashboard).
 *
 * What it used to show that was not in the database:
 *  - a twelve-month income/expense chart built from two literal arrays, under a comment
 *    reading "Simulated Responsive Bars";
 *  - Annual Inflow ₹8,92,000 / Outflow ₹5,41,000 / Surplus +₹3,51,000;
 *  - petty cash of ₹45,000, added into Total Cash & Bank;
 *  - every fee receipt in the voucher feed filed under "Tuition Fee Head" whatever it
 *    actually paid for.
 *
 * And one thing that was in the database but counted two different ways: the KPI card
 * totalled only `source_type = 'fee_payment'` and `source_type IS NULL`, while the chart
 * beneath it totalled everything, so an income row with any other source appeared in one
 * and not the other.
 */
class AccountsDashboardTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private int $head;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
        $this->head = DB::table('income_heads')->insertGetId([
            'school_id' => 1, 'name' => 'General', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function metrics(): AccountsMetrics
    {
        return app(AccountsMetrics::class);
    }

    private function income(float $amount, ?string $sourceType = null, ?Carbon $on = null): void
    {
        Income::create([
            'school_id' => 1, 'income_head_id' => $this->head, 'name' => 'Entry',
            'amount' => $amount, 'date' => $on ?? Carbon::today(), 'source_type' => $sourceType,
        ]);
    }

    // ------------------------------------------------------------ empty state

    public function test_an_empty_database_reads_as_zero()
    {
        $m = $this->metrics();

        $this->assertSame(0.0, $m->todayCollection());
        $this->assertSame(0.0, $m->monthToDate()['income']);
        $this->assertSame(0.0, $m->annual()['surplus']);
        $this->assertSame(0.0, $m->cashPosition()['total']);
        $this->assertCount(12, $m->monthlySeries(12));
        $this->assertSame(0.0, $m->monthlySeries(12)[0]['income']);
    }

    public function test_the_page_renders_without_the_old_literals()
    {
        $this->actingAsAdmin();

        $html = $this->get(route('accounts.dashboard'))->assertOk()->getContent();

        foreach (['8,92,000', '5,41,000', '3,51,000', '45,000.00', 'Simulated Responsive Bars'] as $ghost) {
            $this->assertStringNotContainsString($ghost, $html, "still shows \"{$ghost}\"");
        }
    }

    // --------------------------------------------------- one counting rule

    public function test_the_kpi_card_and_the_chart_count_the_same_money()
    {
        // An income row with a source the old KPI filter did not list. It used to be
        // counted by the chart and ignored by the card.
        $this->income(1000);                      // manual entry, source_type null
        $this->income(2000, 'fee_payment');       // a posted fee receipt
        $this->income(500, 'inventory_sale');     // neither of the two the card allowed

        $month = $this->metrics()->monthToDate();
        $thisMonth = collect($this->metrics()->monthlySeries(12))
            ->firstWhere('month', Carbon::today()->format('Y-m'));

        $this->assertSame(3500.0, $month['income'], 'every income row counts');
        $this->assertSame(
            $month['income'],
            $thisMonth['income'],
            'the card and the chart must not disagree about the same month'
        );
    }

    public function test_fees_and_other_income_split_without_losing_anything()
    {
        $this->income(2000, 'fee_payment');
        $this->income(500, 'inventory_sale');
        $this->income(300);

        $month = $this->metrics()->monthToDate();

        $this->assertSame(2000.0, $month['fees']);
        $this->assertSame(800.0, $month['other']);
        $this->assertSame($month['income'], $month['fees'] + $month['other']);
    }

    public function test_a_posted_fee_receipt_is_not_counted_twice()
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000], 'Term 1');
        $fee = $this->allocate($student, $masters[0]);

        $this->actingAsAdmin();
        $this->post(route('fees.pay'), [
            'student_id' => $student->id, 'payment_mode' => 'Cash',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'fees' => [['item_id' => $fee->id, 'amount' => 3000]],
        ])->assertSessionHasNoErrors();

        // Posting to Accounts turns the receipt into Income rows; the receipt itself must
        // then drop out of the count, or the 3,000 is counted twice.
        $this->assertSame(3000.0, $this->metrics()->monthToDate()['income']);
        $this->assertSame(3000.0, $this->metrics()->todayCollection());
    }

    // ------------------------------------------------------------- cash position

    public function test_petty_cash_is_zero_unless_a_school_declares_it()
    {
        config(['accounts.petty_cash' => 0]);
        $this->assertSame(0.0, $this->metrics()->cashPosition()['petty_cash']);

        config(['accounts.petty_cash' => 2500]);
        $this->assertSame(2500.0, app(AccountsMetrics::class)->cashPosition()['petty_cash']);
    }

    public function test_the_cash_total_is_its_parts()
    {
        $cash = $this->metrics()->cashPosition();

        $this->assertSame(
            round($cash['bank'] + $cash['fee_cash_to_bank'] + $cash['petty_cash'], 2),
            $cash['total']
        );
    }

    // ------------------------------------------------------------------ periods

    public function test_the_monthly_series_puts_each_entry_in_its_own_month()
    {
        $this->income(100, null, Carbon::today());
        $this->income(250, null, Carbon::today()->subMonthNoOverflow()->startOfMonth()->addDays(2));
        Expense::create(['school_id' => 1, 'title' => 'Power', 'amount' => 60, 'date' => Carbon::today()]);

        $series = collect($this->metrics()->monthlySeries(12))->keyBy('month');
        $now = Carbon::today()->format('Y-m');
        $prev = Carbon::today()->subMonthNoOverflow()->format('Y-m');

        $this->assertSame(100.0, $series[$now]['income']);
        $this->assertSame(60.0, $series[$now]['expense']);
        $this->assertSame(250.0, $series[$prev]['income']);
        $this->assertSame(0.0, $series[$prev]['expense']);
    }

    public function test_annual_totals_follow_the_current_session_dates()
    {
        $session = $this->makeSession();
        $session->update([
            'start_date' => Carbon::today()->subMonths(2),
            'end_date' => Carbon::today()->addMonths(2),
        ]);
        $session->makeCurrent();

        $this->income(400, null, Carbon::today());
        $this->income(900, null, Carbon::today()->subMonths(10));   // outside the session
        Expense::create(['school_id' => 1, 'title' => 'Rent', 'amount' => 150, 'date' => Carbon::today()]);

        $annual = app(AccountsMetrics::class)->annual();

        $this->assertSame(400.0, $annual['income'], 'only what falls inside the session');
        $this->assertSame(150.0, $annual['expense']);
        $this->assertSame(250.0, $annual['surplus']);
        $this->assertSame($session->name, $annual['label']);
    }

    // ----------------------------------------------------------------- vouchers

    public function test_a_fee_receipt_voucher_names_what_it_actually_paid_for()
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Bus Pass' => 1200], 'Transport');
        $fee = $this->allocate($student, $masters[0]);

        $this->actingAsAdmin();
        $this->post(route('fees.pay'), [
            'student_id' => $student->id, 'payment_mode' => 'Cash',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'fees' => [['item_id' => $fee->id, 'amount' => 1200]],
        ])->assertSessionHasNoErrors();

        // Unpost it so it shows in the voucher feed as a fee receipt rather than an income.
        DB::table('fee_payments')->update(['accounts_posted_at' => null]);

        $html = $this->get(route('accounts.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Transport', $html);
        $this->assertStringNotContainsString('Tuition Fee Head', $html, 'a transport receipt is not tuition');
    }
}
