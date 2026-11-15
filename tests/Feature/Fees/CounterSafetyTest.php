<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN V1: unique receipt numbers, double-submit protection,
 * shift rules, force-close, void window, corrections on closed shifts, new tenders.
 */
class CounterSafetyTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private User $me;
    private Student $student;
    private StudentFeeAllocation $fee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000]);
        $this->fee = $this->allocate($this->student, $masters[0]);
    }

    private function openShift(?User $user = null, float $float = 0): int
    {
        $user ??= $this->me;

        return DB::table('cashier_shifts')->insertGetId([
            'user_id' => $user->id, 'cashier_name' => $user->name, 'opened_at' => now(),
            'opening_float' => $float, 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function pay(float $amount, array $extra = [])
    {
        return $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $this->student->id,
            'payment_mode' => 'Cash',
            'fees' => [['item_id' => $this->fee->id, 'amount' => $amount]],
        ], $extra));
    }

    // ------------------------------------------------------------- receipts

    public function test_school_receipt_number_is_unique_in_the_database()
    {
        $this->pay(1000, ['school_receipt_no' => 'BK-77'])->assertSessionHasNoErrors();

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('fee_payments')->insert([
            'student_id' => $this->student->id, 'invoice_no' => 'X-1', 'manual_receipt_no' => 'BK-77',
            'amount_paid' => 1, 'payment_method' => 'Cash', 'payment_date' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_duplicate_school_receipt_number_is_refused_with_a_message()
    {
        $this->pay(1000, ['school_receipt_no' => 'BK-77'])->assertSessionHasNoErrors();
        $this->pay(1000, ['school_receipt_no' => 'BK-77'])->assertSessionHasErrors('school_receipt_no');

        $this->assertSame(1, FeePayment::count());
    }

    public function test_same_form_submitted_twice_records_one_receipt()
    {
        $key = 'form-key-123';
        $this->pay(2000, ['idempotency_key' => $key])->assertSessionHasNoErrors();
        $this->pay(2000, ['idempotency_key' => $key])->assertSessionHas('success', fn ($m) => str_contains($m, 'already recorded'));

        $this->assertSame(1, FeePayment::count());
        $this->assertEquals(2000, (float) $this->fee->fresh()->paid_amount);
    }

    public function test_collect_page_carries_a_fresh_key_each_time()
    {
        $a = $this->get(route('fees.collect', ['student_id' => $this->student->id]))->assertOk()->getContent();
        $b = $this->get(route('fees.collect', ['student_id' => $this->student->id]))->getContent();

        preg_match('/name="idempotency_key" value="([^"]+)"/', $a, $ma);
        preg_match('/name="idempotency_key" value="([^"]+)"/', $b, $mb);
        $this->assertNotEmpty($ma[1] ?? null);
        $this->assertNotSame($ma[1], $mb[1]);
    }

    public function test_receipt_number_follows_the_issue_date_not_the_payment_date()
    {
        $this->pay(500, ['payment_date' => now()->subDays(3)->toDateString()])->assertSessionHasNoErrors();

        $this->assertStringContainsString('-' . now()->format('Y') . '-', FeePayment::first()->invoice_no);
    }

    // ------------------------------------------------------------- shifts

    public function test_payment_can_require_an_open_shift()
    {
        config(['fees.require_open_shift' => true]);

        $this->pay(1000)->assertSessionHasErrors('shift');
        $this->assertSame(0, FeePayment::count());

        $this->openShift();
        $this->pay(1000)->assertSessionHasNoErrors();
        $this->assertSame(1, FeePayment::count());
    }

    public function test_bank_transfer_has_its_own_shift_column()
    {
        $id = $this->openShift();
        $this->pay(1000, ['payment_mode' => 'Bank Transfer'])->assertSessionHasNoErrors();

        $s = DB::table('cashier_shifts')->find($id);
        $this->assertEquals(1000, (float) $s->expected_bank);
        $this->assertEquals(0, (float) $s->expected_upi);
    }

    public function test_split_payment_can_use_cheque_and_bank_transfer()
    {
        $id = $this->openShift();
        $this->pay(5000, [
            'is_split_tender' => 1,
            'tender_cash' => 2000, 'tender_cheque' => 1500, 'tender_cheque_ref' => 'CHQ 004512', 'tender_bank' => 1500,
        ])->assertSessionHasNoErrors();

        $s = DB::table('cashier_shifts')->find($id);
        $this->assertEquals(2000, (float) $s->expected_cash);
        $this->assertEquals(1500, (float) $s->expected_cheque);
        $this->assertEquals(1500, (float) $s->expected_bank);
        $this->assertDatabaseHas('fee_payment_splits', ['tender_mode' => 'Cheque', 'reference_no' => 'CHQ 004512']);

        // Voiding takes each part back off.
        $payment = FeePayment::first();
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasNoErrors();
        $s = DB::table('cashier_shifts')->find($id);
        $this->assertEquals(0, (float) $s->expected_cheque + (float) $s->expected_bank + (float) $s->expected_cash);
    }

    public function test_supervisor_can_force_close_another_cashiers_shift_with_a_reason()
    {
        $cashier = User::factory()->create();
        $id = $this->openShift($cashier, 1000);

        $this->post(route('fees.shifts.force-close', $id), ['actual_cash' => 1000, 'notes' => ''])->assertSessionHasErrors('notes');
        $this->assertSame('open', DB::table('cashier_shifts')->find($id)->status);

        $this->post(route('fees.shifts.force-close', $id), ['actual_cash' => 950, 'notes' => 'Cashier on sick leave'])
            ->assertRedirect(route('fees.shifts.z-report', $id));

        $s = DB::table('cashier_shifts')->find($id);
        $this->assertSame('closed', $s->status);
        $this->assertEquals($this->me->id, $s->closed_by);
        $this->assertEquals(1, $s->force_closed);
        $this->assertEquals(-50, (float) $s->variance);
        $this->assertStringContainsString('Cashier on sick leave', $s->notes);
    }

    public function test_cashier_cannot_force_close()
    {
        $other = User::factory()->create();
        $id = $this->openShift($other);
        $this->actingAsRole('CASHIER');

        $this->post(route('fees.shifts.force-close', $id), ['actual_cash' => 0, 'notes' => 'trying my luck'])->assertForbidden();
        $this->assertSame('open', DB::table('cashier_shifts')->find($id)->status);
    }

    public function test_closed_shift_cannot_be_closed_twice()
    {
        $id = $this->openShift();
        $this->post(route('fees.shifts.close', $id), ['actual_cash' => 0])->assertSessionHasNoErrors();
        $this->post(route('fees.shifts.close', $id), ['actual_cash' => 999])->assertSessionHas('error');

        $this->assertEquals(0, (float) DB::table('cashier_shifts')->find($id)->actual_cash);
    }

    // ------------------------------------------------------------- void

    public function test_void_after_shift_closed_leaves_the_z_report_and_corrects_todays_drawer()
    {
        $old = $this->openShift(null, 0);
        $this->pay(3000)->assertSessionHasNoErrors();
        $payment = FeePayment::first();
        $this->post(route('fees.shifts.close', $old), ['actual_cash' => 3000]);

        $today = $this->openShift(null, 0);
        DB::table('cashier_shifts')->where('id', $today)->update(['expected_cash' => 500]);

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'wrong_amount'])->assertSessionHasNoErrors();

        $this->assertEquals(3000, (float) DB::table('cashier_shifts')->find($old)->expected_cash); // closed report unchanged
        $this->assertEquals(-2500, (float) DB::table('cashier_shifts')->find($today)->expected_cash); // 500 − 3000
        $this->assertDatabaseHas('fee_shift_adjustments', [
            'fee_payment_id' => $payment->id, 'original_shift_id' => $old, 'applied_shift_id' => $today, 'expected_cash' => -3000,
        ]);

        $this->get(route('fees.shifts.z-report', $old))->assertOk()->assertSee('Corrections for reverted receipts')->assertSee($payment->invoice_no);
    }

    public function test_void_after_close_with_no_open_shift_is_still_recorded()
    {
        $old = $this->openShift();
        $this->pay(1000);
        $payment = FeePayment::first();
        $this->post(route('fees.shifts.close', $old), ['actual_cash' => 1000]);

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('fee_shift_adjustments', ['original_shift_id' => $old, 'applied_shift_id' => null, 'expected_cash' => -1000]);
    }

    public function test_old_receipts_can_only_be_voided_by_an_admin()
    {
        $this->pay(1000);
        $payment = FeePayment::first();
        DB::table('fee_payments')->where('id', $payment->id)->update(['created_at' => now()->subDays(20)]);

        $this->actingAsRole('ACCOUNTANT');
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasErrors('revert_reason');
        $this->assertFalse(FeePayment::withVoided()->find($payment->id)->isVoided());

        $this->actingAsAdmin();
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasNoErrors();
        $this->assertTrue(FeePayment::withVoided()->find($payment->id)->isVoided());
    }

    public function test_recent_receipts_can_be_voided_by_an_accountant()
    {
        $this->pay(1000);
        $payment = FeePayment::first();

        $this->actingAsRole('ACCOUNTANT');
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertSessionHasNoErrors();
        $this->assertTrue(FeePayment::withVoided()->find($payment->id)->isVoided());
    }

    // ------------------------------------------------------------- back-dating

    public function test_back_dating_is_limited_for_accountants_but_not_admins()
    {
        $far = now()->subDays(30)->toDateString();

        $this->actingAsRole('ACCOUNTANT');
        $this->pay(500, ['payment_date' => $far])->assertSessionHasErrors('payment_date');
        $this->pay(500, ['payment_date' => now()->subDays(3)->toDateString()])->assertSessionHasNoErrors();

        $this->actingAsAdmin();
        $this->pay(500, ['payment_date' => $far])->assertSessionHasNoErrors();
        $this->assertSame(2, FeePayment::count());
    }

    public function test_z_report_flags_back_dated_receipts()
    {
        $id = $this->openShift();
        $this->pay(500, ['payment_date' => now()->subDays(2)->toDateString()]);

        $this->get(route('fees.shifts.z-report', $id))->assertOk()->assertSee('Back-dated receipts');
    }
}
