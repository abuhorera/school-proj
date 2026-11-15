<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Fee collection at the counter (FeeController::storePayment → FeeCollectionService).
 * Bug IDs refer to docs/BUGFIX_PLAN.md.
 */
class FeeCollectionTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $tuition;
    private StudentFeeAllocation $lab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000, 'Lab Fee' => 2000]);
        $this->tuition = $this->allocate($this->student, $masters[0]);
        $this->lab = $this->allocate($this->student, $masters[1]);
    }

    private function pay(array $fees, array $extra = [], ?Student $student = null)
    {
        $rows = [];
        foreach ($fees as $allocationId => $amount) {
            $rows[] = ['item_id' => $allocationId, 'amount' => $amount];
        }

        return $this->post(route('fees.collect.store'), array_merge([
            'student_id' => ($student ?? $this->student)->id,
            'payment_mode' => 'Cash',
            'send_whatsapp' => 0,
            'fees' => $rows,
        ], $extra));
    }

    // ------------------------------------------------------------------ pages

    public function test_collect_page_renders_for_a_student()
    {
        $this->get(route('fees.collect', ['admission_no' => $this->student->admission_no]))
            ->assertOk()
            ->assertSee($this->student->admission_no)
            ->assertSee('Tuition Fee');
    }

    public function test_collect_page_shows_partial_balance()
    {
        $this->pay([$this->tuition->id => 4000]);

        $this->get(route('fees.collect', ['admission_no' => $this->student->admission_no]))
            ->assertOk()
            ->assertSee('Partial')
            ->assertSee('6,000.00'); // remaining tuition
    }

    public function test_receipt_lists_every_fee_head_paid()
    {
        $this->pay([$this->tuition->id => 10000, $this->lab->id => 500]);
        $payment = FeePayment::sole();

        $this->get(route('fees.receipt', $payment->id))
            ->assertOk()
            ->assertSee($payment->invoice_no)
            ->assertSee('Tuition Fee')
            ->assertSee('Lab Fee')
            ->assertSee('10,500.00');
    }

    // ------------------------------------------------------------ happy paths

    public function test_full_payment_of_one_head_is_recorded()
    {
        $this->pay([$this->tuition->id => 10000])->assertRedirect();

        $payment = FeePayment::sole();
        $this->assertEquals(10000, (float) $payment->amount_paid);
        $this->assertSame('Cash', $payment->payment_method);
        $this->assertEquals($this->tuition->id, $payment->allocation_id);
        $this->assertSame('paid', $this->tuition->fresh()->status);
        $this->assertEquals(10000, (float) $this->tuition->fresh()->paid_amount);
        $this->assertSame('unpaid', $this->lab->fresh()->status);
    }

    public function test_one_receipt_can_cover_several_heads()
    {
        $this->pay([$this->tuition->id => 10000, $this->lab->id => 2000]);

        $payment = FeePayment::sole();
        $this->assertEquals(12000, (float) $payment->amount_paid);
        $this->assertNull($payment->allocation_id);
        $this->assertCount(2, $payment->items);
        $this->assertSame('paid', $this->tuition->fresh()->status);
        $this->assertSame('paid', $this->lab->fresh()->status);
    }

    /** B3 */
    public function test_partial_payment_marks_head_partial()
    {
        $this->pay([$this->tuition->id => 100]);

        $fresh = $this->tuition->fresh();
        $this->assertSame('partial', $fresh->status);
        $this->assertEquals(100, (float) $fresh->paid_amount);
        $this->assertEquals(9900, $fresh->balance);
    }

    public function test_paying_the_rest_after_a_partial_payment_settles_the_head()
    {
        $this->pay([$this->tuition->id => 4000]);
        $this->pay([$this->tuition->id => 6000])->assertSessionHasNoErrors();

        $this->assertSame('paid', $this->tuition->fresh()->status);
        $this->assertSame(2, FeePayment::count());
    }

    /** B2: only the per-item amounts count; a stray amount_paid is ignored */
    public function test_payment_amount_is_sum_of_items()
    {
        $this->pay([$this->tuition->id => 10000], ['amount_paid' => 2000]);

        $this->assertEquals(10000, (float) FeePayment::sole()->amount_paid);
    }

    public function test_split_tender_records_each_split()
    {
        $this->pay([$this->tuition->id => 10000], [
            'is_split_tender' => 1,
            'tender_cash' => 4000,
            'tender_upi' => 6000,
            'tender_upi_ref' => 'UTR123',
        ]);

        $payment = FeePayment::sole();
        $this->assertSame('Split (Mixed)', $payment->payment_method);
        $this->assertDatabaseHas('fee_payment_splits', ['fee_payment_id' => $payment->id, 'tender_mode' => 'Cash', 'amount' => 4000]);
        $this->assertDatabaseHas('fee_payment_splits', ['fee_payment_id' => $payment->id, 'tender_mode' => 'UPI / QR', 'amount' => 6000, 'reference_no' => 'UTR123']);
    }

    public function test_split_values_are_ignored_when_split_is_off()
    {
        $this->pay([$this->tuition->id => 10000], ['tender_cash' => 1, 'tender_upi' => 2])->assertSessionHasNoErrors();

        $this->assertSame('Cash', FeePayment::sole()->payment_method);
        $this->assertDatabaseCount('fee_payment_splits', 0);
    }

    // ------------------------------------------------------- receipt numbers

    /** B9 */
    public function test_receipt_numbers_are_sequential_per_year()
    {
        $this->pay([$this->tuition->id => 1000]);
        $this->pay([$this->tuition->id => 1000]);
        $this->pay([$this->lab->id => 1000]);

        $year = now()->format('Y');
        $this->assertSame(
            ["YIS-{$year}-000001", "YIS-{$year}-000002", "YIS-{$year}-000003"],
            FeePayment::orderBy('id')->pluck('invoice_no')->all()
        );
    }

    public function test_rejected_payment_does_not_use_up_a_receipt_number()
    {
        $this->pay([$this->tuition->id => 99999])->assertSessionHasErrors('fees');
        $this->pay([$this->tuition->id => 1000]);

        $this->assertStringEndsWith('-000001', FeePayment::sole()->invoice_no);
    }

    public function test_school_receipt_no_is_kept_separately_and_must_be_unique()
    {
        $this->pay([$this->tuition->id => 1000], ['school_receipt_no' => 'BOOK-17']);

        $payment = FeePayment::sole();
        $this->assertSame('BOOK-17', $payment->manual_receipt_no);
        $this->assertStringStartsWith('YIS-', $payment->invoice_no);

        $this->pay([$this->lab->id => 1000], ['school_receipt_no' => 'BOOK-17'])->assertSessionHasErrors('school_receipt_no');
        $this->assertSame(1, FeePayment::count());
    }

    // ------------------------------------------------------------- rejections

    /** B1: an empty amount must not become a ₹500 payment */
    public function test_zero_amount_payment_is_rejected()
    {
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'send_whatsapp' => 0])
            ->assertSessionHasErrors('fees');
        $this->pay([$this->tuition->id => 0])->assertSessionHasErrors('fees');

        $this->assertDatabaseCount('fee_payments', 0);
        $this->assertSame('unpaid', $this->tuition->fresh()->status);
    }

    public function test_overpaying_a_head_is_rejected()
    {
        $this->pay([$this->lab->id => 2000.01])->assertSessionHasErrors('fees');

        $this->assertDatabaseCount('fee_payments', 0);
        $this->assertEquals(0, (float) $this->lab->fresh()->paid_amount);
    }

    public function test_paying_a_settled_head_is_rejected()
    {
        $this->pay([$this->lab->id => 2000]);
        $this->pay([$this->lab->id => 1])->assertSessionHasErrors('fees');

        $this->assertSame(1, FeePayment::count());
    }

    public function test_paying_a_waived_head_is_rejected()
    {
        $this->lab->update(['status' => 'waived']);

        $this->pay([$this->lab->id => 100])->assertSessionHasErrors('fees');
        $this->assertDatabaseCount('fee_payments', 0);
    }

    /** B3: paying another student's allocation must be rejected */
    public function test_cannot_pay_another_students_allocation()
    {
        $other = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000], 'Other group');
        $othersAlloc = $this->allocate($other, $masters[0]);

        $this->pay([$othersAlloc->id => 10000])->assertSessionHasErrors('fees');

        $this->assertSame('unpaid', $othersAlloc->fresh()->status);
        $this->assertDatabaseCount('fee_payments', 0);
    }

    /** B5: one bad line rejects the whole payment; nothing is half-written */
    public function test_one_invalid_item_rejects_the_whole_payment()
    {
        $this->pay([$this->tuition->id => 10000, $this->lab->id => 5000])->assertSessionHasErrors('fees');

        $this->assertDatabaseCount('fee_payments', 0);
        $this->assertDatabaseCount('fee_payment_items', 0);
        $this->assertEquals(0, (float) $this->tuition->fresh()->paid_amount);
    }

    /** B7 */
    public function test_split_must_add_up_to_the_payment()
    {
        $this->pay([$this->tuition->id => 10000], ['is_split_tender' => 1, 'tender_cash' => 4000, 'tender_upi' => 5000])
            ->assertSessionHasErrors('tenders');

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_wallet_tender_is_rejected()
    {
        $this->pay([$this->tuition->id => 1000], ['is_split_tender' => 1, 'tender_wallet' => 1000])
            ->assertSessionHasErrors('tender_wallet');

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_future_payment_date_is_rejected()
    {
        $this->pay([$this->tuition->id => 1000], ['payment_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('payment_date');
    }

    public function test_unknown_payment_mode_is_rejected()
    {
        $this->pay([$this->tuition->id => 1000], ['payment_mode' => 'Bitcoin'])->assertSessionHasErrors('payment_mode');
    }

    // ---------------------------------------------------------------- revert

    /** B4: reverting a payment must restore what is owed */
    public function test_revert_restores_allocation()
    {
        $this->pay([$this->tuition->id => 10000]);
        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'wrong_amount'])->assertSessionHasNoErrors();

        $fresh = $this->tuition->fresh();
        $this->assertSame('unpaid', $fresh->status);
        $this->assertEquals(0, (float) $fresh->paid_amount);
        $this->assertSame(0, FeePayment::count());              // hidden from totals
        $this->assertSame('voided', FeePayment::withVoided()->sole()->status); // kept on record
    }

    public function test_revert_of_one_of_two_payments_leaves_head_partial()
    {
        $this->pay([$this->tuition->id => 4000]);
        $this->pay([$this->tuition->id => 6000]);
        $second = FeePayment::orderByDesc('id')->first();

        $this->post(route('fees.revert-payment', $second->id), ['revert_reason' => 'duplicate']);

        $fresh = $this->tuition->fresh();
        $this->assertSame('partial', $fresh->status);
        $this->assertEquals(4000, (float) $fresh->paid_amount);
    }

    public function test_revert_of_multi_head_receipt_restores_each_head()
    {
        $this->pay([$this->tuition->id => 10000, $this->lab->id => 2000]);

        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'wrong_student']);

        $this->assertSame('unpaid', $this->tuition->fresh()->status);
        $this->assertSame('unpaid', $this->lab->fresh()->status);
    }

    // ------------------------------------------------------- shift & totals

    public function test_payment_is_added_to_the_open_cashier_shift()
    {
        $shiftId = DB::table('cashier_shifts')->insertGetId([
            'user_id' => auth()->id(), 'cashier_name' => 'Test', 'opened_at' => now(), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->pay([$this->tuition->id => 3000]);
        $this->pay([$this->lab->id => 2000], ['is_split_tender' => 1, 'tender_cash' => 500, 'tender_card' => 1500]);

        $shift = DB::table('cashier_shifts')->find($shiftId);
        $this->assertEquals(3500, (float) $shift->expected_cash);
        $this->assertEquals(1500, (float) $shift->expected_card);
    }

    /** B11 / B14: dashboards use the same balances as the counter */
    public function test_due_figures_come_from_balances()
    {
        $this->pay([$this->tuition->id => 4000]);

        $this->get(route('fees.dashboard'))->assertOk()->assertViewHas('totalDue', fn ($v) => (float) $v === 8000.0);

        $this->getJson(route('fees.collect.data'))
            ->assertOk()
            ->assertJsonPath('data.0.total_due', '₹8,000.00');
    }

    public function test_student_with_nothing_due_shows_zero_not_a_placeholder()
    {
        $this->pay([$this->tuition->id => 10000, $this->lab->id => 2000]);

        $this->getJson(route('fees.collect.data'))
            ->assertOk()
            ->assertJsonPath('data.0.total_due', '₹0.00');
    }
}
