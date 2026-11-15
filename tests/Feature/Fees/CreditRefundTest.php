<?php

namespace Tests\Feature\Fees;

use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\Income;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\BankDepositService;
use App\Services\Fees\FeeCredit;
use App\Services\Fees\FeeLedger;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U6 (part 2): advance credit, using credit on dues, refunds with approval.
 */
class CreditRefundTest extends TestCase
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
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000], 'Term');
        $this->fee = $this->allocate($this->student, $masters[0]);
        $this->bank = BankAccount::create(['school_id' => 1, 'bank_name' => 'Test Bank', 'account_name' => 'Fee A/C', 'account_number' => '9', 'current_balance' => 50000, 'opening_balance' => 50000, 'account_type' => 'Current']);
        config(['fees.accounts.bank_account_id' => $this->bank->id]);
    }

    private function credit(): float
    {
        return app(FeeCredit::class)->balance($this->student->id);
    }

    private function advance(float $amount, string $mode = 'Cash', array $extra = [])
    {
        return $this->post(route('fees.credit.advance'), array_merge(['student_id' => $this->student->id, 'amount' => $amount, 'payment_mode' => $mode], $extra));
    }

    private function clean(): void
    {
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame(0, app(FeeReconciler::class)->total($issues), json_encode($issues));
    }

    // ------------------------------------------------------------- advance

    public function test_an_advance_is_a_receipt_and_becomes_credit()
    {
        $this->advance(3000)->assertSessionHasNoErrors();

        $p = FeePayment::sole();
        $this->assertEquals(3000, (float) $p->amount_paid);
        $this->assertEquals(3000, (float) $p->advance_amount);
        $this->assertSame(0, $p->items()->count());
        $this->assertEquals(3000, $this->credit());
        $this->assertEquals(10000, $this->fee->fresh()->balance); // dues untouched
        $this->clean();
    }

    public function test_an_advance_counts_in_the_shift_and_accounts_like_any_money_received()
    {
        $shift = DB::table('cashier_shifts')->insertGetId(['user_id' => auth()->id(), 'cashier_name' => 'C', 'opened_at' => now(), 'opening_float' => 0, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->advance(2000);
        $this->advance(1500, 'QR / UPI');

        $this->assertEquals(2000, (float) DB::table('cashier_shifts')->find($shift)->expected_cash);
        $this->assertEquals(1500, (float) DB::table('cashier_shifts')->find($shift)->expected_upi);
        $this->assertEquals(3500, (float) Income::sum('amount'));
        $this->assertEquals(51500, (float) $this->bank->fresh()->current_balance);
        $this->clean();
    }

    public function test_the_receipt_shows_the_advance_line()
    {
        $this->advance(750);

        $this->get(route('fees.receipt', FeePayment::sole()->id))->assertOk()->assertSee('Advance kept as fee credit')->assertSee('750.00');
    }

    public function test_the_same_advance_form_sent_twice_is_taken_once()
    {
        $this->advance(500, 'Cash', ['idempotency_key' => 'adv-1']);
        $this->advance(500, 'Cash', ['idempotency_key' => 'adv-1'])->assertSessionHas('success', fn ($m) => str_contains($m, 'already recorded'));

        $this->assertSame(1, FeePayment::count());
        $this->assertEquals(500, $this->credit());
    }

    public function test_a_cashier_can_receive_an_advance()
    {
        $this->actingAsRole('CASHIER');
        $this->advance(400)->assertSessionHasNoErrors();
        $this->assertEquals(400, $this->credit());
    }

    public function test_reverting_an_advance_receipt_removes_the_credit()
    {
        $this->advance(3000);
        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'wrong_amount'])->assertSessionHasNoErrors();

        $this->assertEquals(0, $this->credit());
        $this->assertSame(0, Income::count());
        $this->clean();
    }

    public function test_an_advance_that_was_already_spent_cannot_be_reverted()
    {
        $this->advance(3000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 2500]);

        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'wrong_amount'])->assertSessionHasErrors('revert_reason');
        $this->assertFalse(FeePayment::sole()->isVoided());
        $this->assertEquals(500, $this->credit());
    }

    // ------------------------------------------------------------- using credit

    public function test_credit_pays_the_oldest_fees_without_cash_or_a_receipt()
    {
        $this->advance(4000);
        $before = [Income::count(), (float) $this->bank->fresh()->current_balance, FeePayment::count()];

        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 4000])->assertSessionHasNoErrors();

        $this->assertEquals(4000, (float) $this->fee->fresh()->paid_amount);
        $this->assertSame('partial', $this->fee->fresh()->status);
        $this->assertEquals(0, $this->credit());
        $this->assertSame($before, [Income::count(), (float) $this->bank->fresh()->current_balance, FeePayment::count()]); // no money moved
        $this->assertSame(1, DB::table('fee_ledger_entries')->where('entry_type', 'credit_applied')->count());
        $this->clean();
    }

    public function test_cannot_use_more_credit_than_held_or_than_is_owed()
    {
        $this->advance(3000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 3500])->assertSessionHasErrors('amount');

        $this->advance(20000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 15000])->assertSessionHasErrors('amount'); // only 10,000 owed
        $this->assertEquals(23000, $this->credit());
        $this->assertEquals(0, (float) $this->fee->fresh()->paid_amount);
    }

    public function test_using_credit_can_be_undone_once()
    {
        $this->advance(6000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 6000]);
        $batch = DB::table('fee_credit_entries')->where('entry_type', 'applied')->value('batch');

        $this->post(route('fees.credit.reverse'), ['batch' => $batch])->assertSessionHasNoErrors();
        $this->assertEquals(6000, $this->credit());
        $this->assertEquals(0, (float) $this->fee->fresh()->paid_amount);
        $this->assertSame('unpaid', $this->fee->fresh()->status);

        $this->post(route('fees.credit.reverse'), ['batch' => $batch])->assertSessionHasErrors('batch');
        $this->assertEquals(6000, $this->credit());
        $this->clean();
    }

    public function test_only_roles_with_the_right_ability_can_apply_or_undo()
    {
        $this->advance(1000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 1000]);
        $batch = DB::table('fee_credit_entries')->where('entry_type', 'applied')->value('batch');

        $this->actingAsRole('CASHIER');
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 1])->assertForbidden();
        $this->post(route('fees.credit.reverse'), ['batch' => $batch])->assertForbidden();
    }

    public function test_the_collect_page_shows_the_credit_and_its_history()
    {
        $this->advance(2500);
        $r = $this->get(route('fees.collect', ['student_id' => $this->student->id]))->assertOk()->assertSee('Fee credit held')->assertSee('2,500.00')->assertSee('Advance received');

        $this->assertEquals(2500, $r->viewData('creditBalance'));
        $this->get(route('fees.statement', $this->student->id))->assertOk()->assertSee('Fee credit held for this student');
    }

    // ------------------------------------------------------------- refunds

    private function refund(float $amount, string $mode = 'Bank Transfer', array $extra = [])
    {
        return $this->post(route('fees.refunds.store'), array_merge(['student_id' => $this->student->id, 'amount' => $amount, 'mode' => $mode, 'reason' => 'Student left, advance returned'], $extra));
    }

    public function test_an_admin_refunds_credit_to_the_bank_and_accounts_follow()
    {
        $this->advance(5000, 'QR / UPI'); // bank 55,000
        $this->refund(2000)->assertSessionHasNoErrors();

        $r = FeeRefund::sole();
        $this->assertSame('approved', $r->status);
        $this->assertEquals(3000, $this->credit());
        $e = Expense::sole();
        $this->assertSame('fee_refund', $e->source_type);
        $this->assertEquals(2000, (float) $e->amount);
        $this->assertEquals($this->bank->id, $e->school_bank_account_id);
        $this->assertEquals(53000, (float) $this->bank->fresh()->current_balance);
        $this->clean();
    }

    public function test_a_cash_refund_comes_out_of_the_drawer_and_the_cash_to_bank_pool()
    {
        $shift = DB::table('cashier_shifts')->insertGetId(['user_id' => auth()->id(), 'cashier_name' => 'C', 'opened_at' => now(), 'opening_float' => 0, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->advance(5000, 'Cash');
        $this->refund(1200, 'Cash')->assertSessionHasNoErrors();

        $this->assertEquals(3800, (float) DB::table('cashier_shifts')->find($shift)->expected_cash);
        $this->assertEquals($shift, FeeRefund::sole()->cashier_shift_id);
        $this->assertEquals(3800, app(BankDepositService::class)->cashToBank());
        $this->assertNull(Expense::sole()->school_bank_account_id);
        $this->assertEquals(50000, (float) $this->bank->fresh()->current_balance);
        $this->clean();
    }

    public function test_cannot_refund_more_than_the_credit()
    {
        $this->advance(1000);
        $this->refund(1500)->assertSessionHasErrors('amount');
        $this->assertSame(0, FeeRefund::count());
        $this->assertEquals(1000, $this->credit());
    }

    public function test_a_refund_needs_a_reason_and_a_valid_mode()
    {
        $this->advance(1000);
        $this->refund(100, 'Bank Transfer', ['reason' => ''])->assertSessionHasErrors('reason');
        $this->refund(100, 'Barter')->assertSessionHasErrors('mode');
        $this->assertSame(0, FeeRefund::count());
    }

    public function test_a_non_approver_only_files_a_request_until_another_approver_accepts()
    {
        $this->advance(5000, 'QR / UPI');
        $maker = $this->actingAsRole('ACCOUNTANT');
        $this->refund(2000)->assertSessionHas('success', fn ($m) => str_contains($m, 'sent for approval'));

        $this->assertSame('pending', FeeRefund::sole()->status);
        $this->assertEquals(5000, $this->credit());
        $this->assertSame(0, Expense::count());

        $this->post(route('fees.refunds.approve', FeeRefund::sole()->id))->assertForbidden(); // an accountant cannot approve

        $this->actingAsAdmin();
        $this->post(route('fees.refunds.approve', FeeRefund::sole()->id), ['decision_note' => 'Principal agreed'])->assertSessionHasNoErrors();

        $r = FeeRefund::sole();
        $this->assertSame('approved', $r->status);
        $this->assertNotEquals($maker->id, $r->decided_by);
        $this->assertEquals(3000, $this->credit());
        $this->clean();
    }

    public function test_an_approver_cannot_approve_their_own_request()
    {
        $this->advance(1000, 'QR / UPI');
        $admin = auth()->user();
        $r = FeeRefund::create(['student_id' => $this->student->id, 'status' => 'pending', 'amount' => 500, 'mode' => 'Bank Transfer', 'reason' => 'x', 'requested_by' => $admin->id]);

        $this->post(route('fees.refunds.approve', $r->id))->assertSessionHasErrors('refund');
        $this->assertSame('pending', $r->fresh()->status);
    }

    public function test_a_request_is_refused_if_the_credit_was_used_meanwhile()
    {
        $this->advance(3000, 'QR / UPI');
        $this->actingAsRole('ACCOUNTANT');
        $this->refund(3000);
        $id = FeeRefund::sole()->id;

        $this->actingAsAdmin();
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 3000]);
        $this->post(route('fees.refunds.approve', $id))->assertSessionHasErrors('refund');

        $this->assertSame('pending', FeeRefund::find($id)->status);
        $this->assertSame(0, Expense::count());
    }

    public function test_rejecting_needs_a_reason_and_pays_nothing()
    {
        $this->advance(2000, 'QR / UPI');
        $this->actingAsRole('ACCOUNTANT');
        $this->refund(500);
        $id = FeeRefund::sole()->id;
        $this->actingAsAdmin();

        $this->post(route('fees.refunds.reject', $id), ['decision_note' => ''])->assertSessionHasErrors('decision_note');
        $this->post(route('fees.refunds.reject', $id), ['decision_note' => 'Parent will keep it as advance'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', FeeRefund::find($id)->status);
        $this->assertEquals(2000, $this->credit());
    }

    public function test_a_refund_expense_cannot_be_deleted_in_accounts()
    {
        $this->advance(1000, 'QR / UPI');
        $this->refund(400);

        $this->delete(route('accounts.expenses.destroy', Expense::sole()->id))->assertStatus(422);
        $this->assertSame(1, Expense::count());
    }

    public function test_the_refund_page_lists_holders_and_the_register()
    {
        $this->advance(1800, 'QR / UPI');
        $this->get(route('fees.refunds'))->assertOk()->assertSee('Students holding fee credit')->assertSee('1,800.00');
        $this->get(route('fees.refunds', ['admission_no' => $this->student->admission_no]))->assertOk()->assertSee('refund-balance', false);

        $this->refund(300);
        $this->get(route('fees.refunds'))->assertOk()->assertSee('refund-register', false)->assertSee('Student left, advance returned');
    }

    // ------------------------------------------------------------- checks

    public function test_drift_in_credit_is_reported()
    {
        $this->advance(1000);
        DB::table('fee_credit_entries')->where('entry_type', 'advance')->update(['amount' => 400]); // behind the app's back

        $issues = app(FeeReconciler::class)->run();
        $this->assertNotEmpty($issues['credit']);
        $this->assertStringContainsString('credit records show', $issues['credit'][0]['detail']);
    }

    public function test_credit_that_is_spent_twice_is_reported()
    {
        $this->advance(1000);
        DB::table('fee_credit_entries')->insert(['student_id' => $this->student->id, 'entry_type' => 'refund', 'amount' => -1500, 'created_at' => now()]);

        $this->assertNotEmpty(app(FeeReconciler::class)->run()['credit']);
    }

    public function test_a_refund_missing_from_accounts_is_reported()
    {
        $this->advance(1000, 'QR / UPI');
        $this->refund(300);
        DB::table('expenses')->where('source_type', 'fee_refund')->delete();

        $this->assertNotEmpty(app(FeeReconciler::class)->run()['refund']);
    }

    public function test_ledger_entries_are_written_for_credit_use()
    {
        $this->advance(2000);
        $this->post(route('fees.credit.apply'), ['student_id' => $this->student->id, 'amount' => 2000]);

        $this->assertEquals(2000, FeeLedger::sums($this->fee->id)['delta_paid']);
        $this->assertSame([], app(FeeReconciler::class)->run()['ledger']);
    }
}
