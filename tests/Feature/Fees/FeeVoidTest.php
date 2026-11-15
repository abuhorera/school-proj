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
 * B12: reverting a receipt voids it (kept, with an audit trail) instead of deleting it.
 */
class FeeVoidTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private \App\Models\User $user;
    private Student $student;
    private StudentFeeAllocation $tuition;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);
        $this->tuition = $this->allocate($this->student, $masters[0]);
    }

    private function pay(float $amount, array $extra = []): FeePayment
    {
        $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $this->student->id,
            'payment_mode' => 'Cash',
            'fees' => [['item_id' => $this->tuition->id, 'amount' => $amount]],
        ], $extra))->assertSessionHasNoErrors();

        return FeePayment::latest('id')->first();
    }

    public function test_void_keeps_the_receipt_with_who_when_and_why()
    {
        $payment = $this->pay(10000);

        $this->post(route('fees.revert-payment', $payment->id), [
            'revert_reason' => 'cheque_bounced',
            'revert_note' => 'Bank returned cheque 004512',
        ])->assertSessionHasNoErrors();

        $voided = FeePayment::withVoided()->find($payment->id);
        $this->assertSame('voided', $voided->status);
        $this->assertSame('cheque_bounced', $voided->void_reason);
        $this->assertSame('Bank returned cheque 004512', $voided->void_note);
        $this->assertEquals($this->user->id, $voided->voided_by);
        $this->assertNotNull($voided->voided_at);
        $this->assertDatabaseHas('fee_payment_items', ['fee_payment_id' => $payment->id]); // breakdown kept
    }

    public function test_voided_payments_are_left_out_of_totals()
    {
        $this->pay(4000);
        $second = $this->pay(6000);
        $this->post(route('fees.revert-payment', $second->id), ['revert_reason' => 'duplicate']);

        $this->assertEquals(4000, (float) FeePayment::sum('amount_paid'));
        $this->get(route('fees.dashboard'))->assertViewHas('totalCollected', fn ($v) => (float) $v === 4000.0);
        $this->assertEquals(4000, (float) $this->student->fresh()->feePayments->sum('amount_paid'));
    }

    public function test_voided_receipt_is_still_listed_and_viewable()
    {
        $payment = $this->pay(10000);
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'wrong_amount']);

        $this->get(route('fees.receipt', $payment->id))->assertOk()->assertSee('VOID');
        $this->get(route('fees.transactions'))->assertOk()->assertSee($payment->invoice_no)->assertSee('Void');
        $this->get(route('fees.collect', ['admission_no' => $this->student->admission_no]))->assertOk()->assertSee('VOID');
    }

    public function test_reason_is_required()
    {
        $payment = $this->pay(10000);

        $this->post(route('fees.revert-payment', $payment->id), [])->assertSessionHasErrors('revert_reason');
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'nonsense'])->assertSessionHasErrors('revert_reason');
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'other'])->assertSessionHasErrors('revert_note');

        $this->assertSame('active', $payment->fresh()->status);
        $this->assertSame('paid', $this->tuition->fresh()->status);
    }

    public function test_cannot_void_twice()
    {
        $payment = $this->pay(4000);
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate']);
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasErrors('revert_reason');

        $this->assertEquals(0, (float) $this->tuition->fresh()->paid_amount); // not reversed twice
    }

    public function test_void_takes_the_amount_off_the_open_shift()
    {
        $shiftId = DB::table('cashier_shifts')->insertGetId([
            'user_id' => $this->user->id, 'cashier_name' => 'Me', 'opened_at' => now(), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $cash = $this->pay(3000);
        $this->pay(2000, ['is_split_tender' => 1, 'tender_cash' => 500, 'tender_upi' => 1500]);
        $split = FeePayment::latest('id')->first();

        $this->post(route('fees.revert-payment', $cash->id), ['revert_reason' => 'wrong_amount']);
        $this->post(route('fees.revert-payment', $split->id), ['revert_reason' => 'wrong_amount']);

        $shift = DB::table('cashier_shifts')->find($shiftId);
        $this->assertEquals(0, (float) $shift->expected_cash);
        $this->assertEquals(0, (float) $shift->expected_upi);
    }

    public function test_void_after_shift_closed_leaves_the_z_report_alone()
    {
        $shiftId = DB::table('cashier_shifts')->insertGetId([
            'user_id' => $this->user->id, 'cashier_name' => 'Me', 'opened_at' => now(), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $payment = $this->pay(3000);
        DB::table('cashier_shifts')->where('id', $shiftId)->update(['status' => 'closed']);

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'wrong_amount']);

        $this->assertEquals(3000, (float) DB::table('cashier_shifts')->find($shiftId)->expected_cash);
    }

    public function test_voided_receipt_number_is_not_reused()
    {
        $first = $this->pay(1000);
        $this->post(route('fees.revert-payment', $first->id), ['revert_reason' => 'duplicate']);
        $second = $this->pay(1000);

        $this->assertNotSame($first->invoice_no, $second->invoice_no);
        $this->assertStringEndsWith('-000002', $second->invoice_no);
    }
}
