<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeCollectionService;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN V2: read-only integrity checks and one spelling per payment mode.
 */
class ReconciliationTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $fee;
    private int $shift;

    protected function setUp(): void
    {
        parent::setUp();
        $user = $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000]);
        $this->fee = $this->allocate($this->student, $masters[0]);
        $this->shift = DB::table('cashier_shifts')->insertGetId([
            'user_id' => $user->id, 'cashier_name' => $user->name, 'opened_at' => now(),
            'opening_float' => 0, 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function pay(float $amount, array $extra = []): void
    {
        $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $this->student->id, 'payment_mode' => 'Cash',
            'fees' => [['item_id' => $this->fee->id, 'amount' => $amount]],
        ], $extra))->assertSessionHasNoErrors();
    }

    private function issues(): array
    {
        return app(FeeReconciler::class)->run();
    }

    public function test_normal_activity_reconciles_cleanly()
    {
        $this->pay(3000);
        $this->pay(2000, ['payment_mode' => 'QR / UPI']);
        $this->pay(1500, ['is_split_tender' => 1, 'tender_cash' => 500, 'tender_bank' => 1000]);
        $this->post(route('fees.revert-payment', FeePayment::first()->id), ['revert_reason' => 'duplicate']);

        $this->assertSame(0, app(FeeReconciler::class)->total($this->issues()), json_encode($this->issues()));
    }

    public function test_voids_after_a_shift_closed_still_reconcile()
    {
        $this->pay(3000);
        $payment = FeePayment::first();
        $this->post(route('fees.shifts.close', $this->shift), ['actual_cash' => 3000]);
        $new = DB::table('cashier_shifts')->insertGetId([
            'user_id' => auth()->id(), 'cashier_name' => 'x', 'opened_at' => now(), 'opening_float' => 0,
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'wrong_amount']);

        $this->assertSame(0, app(FeeReconciler::class)->total($this->issues()), json_encode($this->issues()));
        $this->assertEquals(-3000, (float) DB::table('cashier_shifts')->find($new)->expected_cash);
    }

    public function test_drift_in_a_fee_item_is_reported_not_fixed()
    {
        $this->pay(3000);
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['paid_amount' => 4000]);

        $issues = $this->issues();
        $this->assertCount(1, $issues['paid_amount']);
        $this->assertStringContainsString('₹4,000.00', $issues['paid_amount'][0]['detail']);
        $this->assertStringContainsString('₹3,000.00', $issues['paid_amount'][0]['detail']);
        $this->assertEquals(4000, (float) $this->fee->fresh()->paid_amount); // untouched
    }

    public function test_receipt_total_split_total_and_overpayment_are_reported()
    {
        $this->pay(3000);
        $p = FeePayment::first();
        DB::table('fee_payments')->where('id', $p->id)->update(['amount_paid' => 3500]);
        DB::table('fee_payment_splits')->insert(['fee_payment_id' => $p->id, 'tender_mode' => 'Cash', 'amount' => 100, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['final_amount' => 2000]);

        $issues = $this->issues();
        $this->assertCount(1, $issues['receipt_total']);
        $this->assertCount(1, $issues['split_total']);
        $this->assertCount(1, $issues['overpaid']);
    }

    public function test_shift_totals_that_do_not_match_receipts_are_reported()
    {
        $this->pay(3000);
        DB::table('cashier_shifts')->where('id', $this->shift)->update(['expected_cash' => 2500]);

        $issues = $this->issues();
        $this->assertCount(1, $issues['shift_totals']);
        $this->assertStringContainsString('cash shows ₹2,500.00', $issues['shift_totals'][0]['detail']);
    }

    public function test_status_mismatch_is_reported()
    {
        $this->pay(3000);
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['status' => 'paid']);

        $this->assertCount(1, $this->issues()['status']);
    }

    public function test_command_exits_non_zero_when_something_is_wrong()
    {
        $this->artisan('fees:reconcile')->assertSuccessful();

        $this->pay(3000);
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['paid_amount' => 1]);
        $this->artisan('fees:reconcile')->assertFailed();
    }

    public function test_audit_page_shows_the_checks()
    {
        $this->pay(3000);
        $this->get(route('fees.audit'))->assertOk()->assertSee('Integrity Checks')->assertSee('All records agree');

        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['paid_amount' => 1]);
        $this->get(route('fees.audit'))->assertOk()->assertSee('problem(s) found')->assertSee($this->student->admission_no);
    }

    // ------------------------------------------------------------- modes

    public function test_payment_modes_are_normalised()
    {
        $cases = [
            'cash' => 'Cash', ' CASH ' => 'Cash', 'UPI' => 'QR / UPI', 'upi/qr' => 'QR / UPI', 'qr / upi' => 'QR / UPI',
            'card' => 'Card / POS', 'POS' => 'Card / POS', 'neft' => 'Bank Transfer', 'check' => 'Cheque',
            'Split Tender' => FeeCollectionService::SPLIT_MODE, 'Other' => 'Other', '' => 'Cash',
        ];
        foreach ($cases as $in => $out) {
            $this->assertSame($out, FeeCollectionService::normaliseMode($in), "'{$in}'");
        }
        $this->assertSame('Bitcoin', FeeCollectionService::normaliseMode('Bitcoin')); // left as typed so it is refused
    }

    public function test_lowercase_mode_is_stored_in_the_standard_spelling_and_counted_in_the_shift()
    {
        $this->pay(1000, ['payment_mode' => 'upi']);

        $this->assertSame('QR / UPI', FeePayment::first()->payment_method);
        $this->assertEquals(1000, (float) DB::table('cashier_shifts')->find($this->shift)->expected_upi);
    }

    public function test_unknown_mode_is_still_refused()
    {
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id, 'payment_mode' => 'Bitcoin',
            'fees' => [['item_id' => $this->fee->id, 'amount' => 100]],
        ])->assertSessionHasErrors('payment_mode');
    }

    public function test_unknown_modes_in_old_data_are_listed()
    {
        $this->pay(1000);
        DB::table('fee_payments')->update(['payment_method' => 'Wallet']);

        $this->assertCount(1, $this->issues()['unknown_mode']);
    }
}
