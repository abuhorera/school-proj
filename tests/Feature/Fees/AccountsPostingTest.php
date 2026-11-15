<?php

namespace Tests\Feature\Fees;

use App\Models\BankAccount;
use App\Models\FeePayment;
use App\Models\Income;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\BankDepositService;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U5: fee receipts post to Accounts once; cash is banked by deposit.
 */
class AccountsPostingTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $fee;
    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 100000], 'Term');
        $this->fee = $this->allocate($this->student, $masters[0]);
        $this->bank = BankAccount::create(['school_id' => 1, 'bank_name' => 'Test Bank', 'account_name' => 'Fee A/C', 'account_number' => '111', 'current_balance' => 10000, 'opening_balance' => 10000, 'account_type' => 'Current']);
        config(['fees.accounts.bank_account_id' => $this->bank->id]);
    }

    private function pay(float $amount, string $mode = 'Cash', array $extra = [])
    {
        return $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $this->student->id, 'payment_mode' => $mode, 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $this->fee->id, 'amount' => $amount]],
        ], $extra))->assertSessionHasNoErrors();
    }

    private function clean(): void
    {
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame(0, app(FeeReconciler::class)->total($issues), json_encode($issues));
    }

    // ------------------------------------------------------------- posting

    public function test_a_cash_receipt_becomes_cash_income_and_waits_to_be_banked()
    {
        $this->pay(3000);

        $inc = Income::sole();
        $this->assertSame('fee_payment', $inc->source_type);
        $this->assertSame(FeePayment::sole()->id, (int) $inc->source_id);
        $this->assertEquals(3000, (float) $inc->amount);
        $this->assertSame('Cash', $inc->payment_method);
        $this->assertNull($inc->school_bank_account_id);
        $this->assertSame('Student Fees', $inc->head->name);
        $this->assertEquals(10000, (float) $this->bank->fresh()->current_balance); // not in the bank yet
        $this->assertEquals(3000, app(BankDepositService::class)->cashToBank());
        $this->assertNotNull(FeePayment::sole()->accounts_posted_at);
        $this->clean();
    }

    public function test_upi_card_cheque_and_bank_go_straight_to_the_fee_bank_account()
    {
        foreach (['QR / UPI' => 1000, 'Card / POS' => 2000, 'Cheque' => 3000, 'Bank Transfer' => 4000] as $mode => $amt) {
            $this->pay($amt, $mode);
        }

        $this->assertEquals(20000, (float) $this->bank->fresh()->current_balance);
        $this->assertSame(4, Income::where('school_bank_account_id', $this->bank->id)->count());
        $this->assertEquals(0, app(BankDepositService::class)->cashToBank());
        $this->clean();
    }

    public function test_without_a_fee_bank_account_non_cash_is_recorded_but_moves_no_balance()
    {
        config(['fees.accounts.bank_account_id' => null]);
        $this->pay(1500, 'QR / UPI');

        $this->assertNull(Income::sole()->school_bank_account_id);
        $this->assertEquals(10000, (float) $this->bank->fresh()->current_balance);
        $this->get(route('fees.deposits'))->assertOk()->assertSee('No fee bank account is chosen');
    }

    public function test_a_split_receipt_posts_each_part_by_its_mode()
    {
        $this->pay(5000, 'Cash', ['is_split_tender' => 1, 'tender_cash' => 2000, 'tender_upi' => 1500, 'tender_bank' => 1500]);

        $this->assertSame(3, Income::count());
        $this->assertEquals(5000, (float) Income::sum('amount'));
        $this->assertEquals(2000, (float) Income::where('payment_method', 'Cash')->sum('amount'));
        $this->assertEquals(13000, (float) $this->bank->fresh()->current_balance); // 10000 + 1500 + 1500
        $this->assertEquals(2000, app(BankDepositService::class)->cashToBank());
        $this->clean();
    }

    public function test_reverting_a_receipt_takes_it_back_out_of_accounts()
    {
        $this->pay(1000, 'QR / UPI');
        $this->pay(2000);
        $upi = FeePayment::where('payment_method', 'QR / UPI')->first();

        $this->post(route('fees.revert-payment', $upi->id), ['revert_reason' => 'duplicate']);

        $this->assertSame(1, Income::count());
        $this->assertEquals(10000, (float) $this->bank->fresh()->current_balance);
        $this->assertNull(FeePayment::withVoided()->find($upi->id)->accounts_posted_at);
        $this->clean();
    }

    public function test_a_failed_payment_leaves_nothing_in_accounts()
    {
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $this->fee->id, 'amount' => 999999]]])->assertSessionHasErrors('fees');

        $this->assertSame(0, Income::count());
        $this->assertSame(0, FeePayment::count());
    }

    public function test_online_and_challan_money_is_posted_to_the_bank_too()
    {
        config(['fees.challan_bank' => ['name' => 'B', 'account' => '1']]);
        $op = \App\Models\OnlinePayment::create(['school_id' => 1, 'student_id' => $this->student->id, 'order_id' => 'O1', 'transaction_ref' => 'p1', 'amount' => 4000, 'status' => 'Success', 'payment_mode' => 'UPI', 'gateway' => 'Razorpay', 'payment_date' => now()]);
        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('success');

        $this->assertEquals(14000, (float) $this->bank->fresh()->current_balance);
        $this->clean();
    }

    // ------------------------------------------------------------- no double counting

    public function test_accounts_dashboard_counts_each_receipt_once_and_still_counts_older_ones()
    {
        $this->pay(1000);
        // A receipt from before posting began: not posted, marked legacy.
        FeePayment::create(['student_id' => $this->student->id, 'invoice_no' => 'OLD-1', 'amount_paid' => 500, 'payment_method' => 'Cash', 'payment_date' => now(), 'status' => 'active', 'accounts_legacy' => true]);
        Income::create(['school_id' => 1, 'income_head_id' => 1, 'name' => 'Hall rent', 'date' => now()->toDateString(), 'amount' => 250, 'payment_method' => 'Cash']);

        $r = $this->get(route('accounts.dashboard'))->assertOk();
        $this->assertEquals(1500, $r->viewData('monthFees'));       // 1000 posted + 500 older, once each
        $this->assertEquals(250, $r->viewData('monthOtherIncome'));  // hand-entered income only
        $this->assertEquals(1750, $r->viewData('todayCollection'));
    }

    public function test_day_book_lists_a_posted_receipt_once()
    {
        $this->pay(1000);
        $r = $this->get(route('accounts.day-book'))->assertOk();

        $this->assertEquals(1000, $r->viewData('totalCredit'));
        $this->assertCount(1, $r->viewData('entries'));
    }

    public function test_an_income_posted_by_a_receipt_cannot_be_deleted_in_accounts()
    {
        $this->pay(1000);

        $this->delete(route('accounts.incomes.destroy', Income::sole()->id))->assertStatus(422);
        $this->assertSame(1, Income::count());
    }

    // ------------------------------------------------------------- banking cash

    public function test_depositing_cash_moves_it_to_the_bank_without_changing_the_total()
    {
        $this->pay(8000);
        $before = $this->get(route('accounts.dashboard'))->viewData('totalCashAndBank');

        $this->post(route('fees.deposits.store'), ['bank_account_id' => $this->bank->id, 'amount' => 5000, 'deposit_date' => now()->toDateString(), 'reference' => 'SLIP-9'])
            ->assertSessionHasNoErrors();

        $this->assertEquals(15000, (float) $this->bank->fresh()->current_balance);
        $this->assertEquals(3000, app(BankDepositService::class)->cashToBank());
        $this->assertEquals($before, $this->get(route('accounts.dashboard'))->viewData('totalCashAndBank')); // only moved
        $this->get(route('fees.deposits'))->assertOk()->assertSee('SLIP-9')->assertSee('3,000.00');
    }

    public function test_cannot_bank_more_cash_than_was_taken()
    {
        $this->pay(2000);

        $this->post(route('fees.deposits.store'), ['bank_account_id' => $this->bank->id, 'amount' => 2500, 'deposit_date' => now()->toDateString()])
            ->assertSessionHasErrors('amount');
        $this->assertEquals(10000, (float) $this->bank->fresh()->current_balance);
        $this->assertSame(0, DB::table('fee_bank_deposits')->count());
    }

    public function test_a_closed_shift_can_be_banked_once_with_counted_cash_less_float()
    {
        $shift = DB::table('cashier_shifts')->insertGetId(['user_id' => auth()->id(), 'cashier_name' => 'C', 'opened_at' => now(), 'opening_float' => 500, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->pay(4000);
        $this->post(route('fees.shifts.close', $shift), ['actual_cash' => 4500]);

        $page = $this->get(route('fees.deposits'))->assertOk()->assertSee('4,000.00'); // 4500 counted − 500 float
        $this->assertCount(1, $page->viewData('shifts'));

        $body = ['bank_account_id' => $this->bank->id, 'amount' => 4000, 'deposit_date' => now()->toDateString(), 'cashier_shift_id' => $shift];
        $this->post(route('fees.deposits.store'), $body)->assertSessionHasNoErrors();
        $this->post(route('fees.deposits.store'), array_merge($body, ['amount' => 1]))->assertSessionHasErrors('cashier_shift_id');
        $this->assertCount(0, $this->get(route('fees.deposits'))->viewData('shifts'));
    }

    public function test_an_open_shift_cannot_be_banked()
    {
        $shift = DB::table('cashier_shifts')->insertGetId(['user_id' => auth()->id(), 'cashier_name' => 'C', 'opened_at' => now(), 'opening_float' => 0, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->pay(1000);

        $this->post(route('fees.deposits.store'), ['bank_account_id' => $this->bank->id, 'amount' => 500, 'deposit_date' => now()->toDateString(), 'cashier_shift_id' => $shift])
            ->assertSessionHasErrors('cashier_shift_id');
    }

    public function test_cashier_can_look_but_not_bank()
    {
        $this->pay(1000);
        $this->actingAsRole('CASHIER');

        $this->get(route('fees.deposits'))->assertOk();
        $this->post(route('fees.deposits.store'), ['bank_account_id' => $this->bank->id, 'amount' => 500, 'deposit_date' => now()->toDateString()])->assertForbidden();
    }

    public function test_daily_view_shows_cash_bank_money_and_banked()
    {
        $this->pay(1000);
        $this->pay(2000, 'QR / UPI');
        $this->post(route('fees.deposits.store'), ['bank_account_id' => $this->bank->id, 'amount' => 600, 'deposit_date' => now()->toDateString()]);

        $today = $this->get(route('fees.deposits'))->viewData('daily')->first();
        $this->assertEquals(['cash' => 1000.0, 'bank' => 2000.0, 'banked' => 600.0], ['cash' => $today['cash'], 'bank' => $today['bank'], 'banked' => $today['banked']]);
    }

    // ------------------------------------------------------------- reconciliation

    public function test_a_receipt_missing_from_accounts_is_reported()
    {
        $this->pay(1000);
        DB::table('incomes')->where('source_type', 'fee_payment')->delete(); // behind the app's back

        $issues = app(FeeReconciler::class)->run();
        $this->assertCount(1, $issues['accounts_posting']);
        $this->assertStringContainsString('Accounts has ₹0.00', $issues['accounts_posting'][0]['detail']);
    }

    public function test_an_income_from_a_reverted_receipt_is_reported()
    {
        $this->pay(1000);
        DB::table('fee_payments')->update(['status' => 'voided']); // reverted without the Accounts reversal

        $this->assertCount(1, app(FeeReconciler::class)->run()['accounts_orphan']);
    }

    public function test_older_receipts_are_not_demanded_in_accounts()
    {
        $old = FeePayment::create(['student_id' => $this->student->id, 'invoice_no' => 'OLD-2', 'amount_paid' => 700, 'payment_method' => 'Cash', 'payment_date' => now(), 'status' => 'active']);
        DB::table('fee_payments')->where('id', $old->id)->update(['accounts_legacy' => true]); // as the migration marks older receipts

        $this->assertSame([], app(FeeReconciler::class)->run()['accounts_posting']);
    }
}
