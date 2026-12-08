<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\FeeDiscount;
use App\Models\FeeGroup;
use App\Models\FeeMaster;
use App\Models\FeePayment;
use App\Models\OnlinePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class FinanceLoopholesRegressionTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    public function test_transport_fee_settings_requires_configure_permission(): void
    {
        $this->actingAsRole('CASHIER');
        $this->get(route('school.transport.fee-settings'))->assertForbidden();
        $this->post(route('school.transport.fee-settings.store'), [])->assertForbidden();

        $this->actingAsRole('TEACHER');
        $this->get(route('school.transport.fee-settings'))->assertForbidden();
        $this->post(route('school.transport.fee-settings.store'), [])->assertForbidden();

        $this->actingAsRole('ACCOUNTANT');
        $this->get(route('school.transport.fee-settings'))->assertOk();
    }

    public function test_write_offs_block_locked_sessions_and_unchecked_form_submissions(): void
    {
        $this->actingAsAdmin();
        $session = $this->makeSession();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000]);
        $alloc = $this->allocate($student, $masters[0]);

        // Unchecked checkboxes inside UI form must fail validation instead of blanket write-off.
        $this->post(route('fees.write-offs.store'), [
            'student_id' => $student->id,
            'has_allocation_selection' => '1',
            'reason_code' => 'leaver',
            'note' => 'None ticked',
        ])->assertSessionHasErrors('allocation_ids');
        $this->assertSame('unpaid', $alloc->fresh()->status);

        // Locking the session blocks write-off completely.
        $session->update(['fees_locked_at' => now()]);
        $this->post(route('fees.write-offs.store'), [
            'student_id' => $student->id,
            'allocation_ids' => [$alloc->id],
            'reason_code' => 'leaver',
            'note' => 'Locked session attempt',
        ])->assertSessionHasErrors('allocation_ids');
        $this->assertSame('unpaid', $alloc->fresh()->status);
    }

    public function test_carry_forward_blocks_locked_target_and_backward_sessions(): void
    {
        $this->actingAsAdmin();
        $s2026 = $this->makeSession();
        $s2026->update(['start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $s2027 = AcademicSession::create([
            'school_id' => $s2026->school_id, 'name' => '2027-28',
            'start_date' => '2027-04-01', 'end_date' => '2028-03-31',
            'is_current' => false, 'fees_locked_at' => now(),
        ]);

        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 4000]);
        $this->allocate($student, $masters[0]);

        // Cannot carry into a locked session.
        $this->post(route('fees.carry-forward.run'), [
            'from_session_id' => $s2026->id,
            'to_session_id' => $s2027->id,
            'due_date' => '2027-05-01',
        ])->assertSessionHasErrors('to_session_id');

        // Unlock 2027-28, then lock 2026-27 -> cannot carry backward 2027 -> 2026.
        $s2027->update(['fees_locked_at' => null]);
        $this->post(route('fees.carry-forward.run'), [
            'from_session_id' => $s2027->id,
            'to_session_id' => $s2026->id,
            'due_date' => '2026-05-01',
        ])->assertSessionHasErrors('to_session_id');
    }

    public function test_collection_scopes_idempotency_key_blocks_ghost_split_and_locked_fine_payment(): void
    {
        $this->actingAsAdmin();
        $session = $this->makeSession();
        $s1 = $this->makeStudent(['first_name' => 'Alpha']);
        $s2 = $this->makeStudent(['first_name' => 'Beta']);
        [, $masters] = $this->makeFeeGroup(['Tuition' => 3000]);
        $masters[0]->update(['due_date' => now()->subDays(5)->toDateString(), 'fine_amount' => 200]);
        $a1 = $this->allocate($s1, $masters[0]);
        $a2 = $this->allocate($s2, $masters[0]);

        // 1. Pay s1 with idempotency key K; paying s2 with same key K must NOT return s1's receipt.
        $this->post(route('fees.collect.store'), [
            'student_id' => $s1->id,
            'idempotency_key' => 'shared-key-123',
            'payment_mode' => 'Cash',
            'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $a1->id, 'amount' => 1000]],
        ])->assertSessionHasNoErrors();

        $this->post(route('fees.collect.store'), [
            'student_id' => $s2->id,
            'idempotency_key' => 'shared-key-123',
            'payment_mode' => 'Cash',
            'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $a2->id, 'amount' => 1000]],
        ])->assertSessionHasErrors('idempotency_key');
        $this->assertSame(1, FeePayment::count());

        // 2. Split mode without split tenders is refused.
        $this->post(route('fees.collect.store'), [
            'student_id' => $s2->id,
            'payment_mode' => 'Split (Mixed)',
            'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $a2->id, 'amount' => 500]],
        ])->assertSessionHasErrors('tenders');

        // 3. Locked session blocks fine-only payment (amount = 0, fine > 0).
        $session->update(['fees_locked_at' => now()]);
        $this->post(route('fees.collect.store'), [
            'student_id' => $s2->id,
            'payment_mode' => 'Cash',
            'fees' => [['item_id' => $a2->id, 'amount' => 0, 'fine' => 200]],
        ])->assertSessionHasErrors('fees');
    }

    public function test_webhook_amount_mismatch_does_not_promote_pending_order_to_success(): void
    {
        config(['fees.gateway.webhook_secret' => 'whsec_test']);
        $student = $this->makeStudent();
        $op = OnlinePayment::create([
            'school_id' => $student->school_id, 'student_id' => $student->id,
            'order_id' => 'order_RZP1', 'amount' => 5000, 'gateway' => 'Razorpay',
            'payment_mode' => 'UPI', 'status' => 'Pending', 'payment_date' => now(),
        ]);

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_tamper', 'order_id' => 'order_RZP1', 'amount' => 100, 'method' => 'upi']]],
        ]);
        $sig = hash_hmac('sha256', $payload, 'whsec_test');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_tamper',
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame('Pending', $op->fresh()->status);
    }

    public function test_external_link_blocks_voided_receipt_and_failed_payments(): void
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 2000]);
        $alloc = $this->allocate($student, $masters[0]);

        $this->post(route('fees.collect.store'), [
            'student_id' => $student->id, 'payment_mode' => 'Cash',
            'fees' => [['item_id' => $alloc->id, 'amount' => 2000]],
        ])->assertSessionHasNoErrors();
        $payment = FeePayment::sole();
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate']);

        $op = OnlinePayment::create([
            'school_id' => $student->school_id, 'student_id' => $student->id,
            'order_id' => 'ORD-V1', 'amount' => 2000, 'gateway' => 'Razorpay',
            'payment_mode' => 'UPI', 'status' => 'Success', 'payment_date' => now(),
        ]);

        $this->post(route('fees.external.link', ['online', $op->id]), ['invoice_no' => $payment->invoice_no])
            ->assertSessionHas('error');
        $this->assertNull($op->fresh()->fee_payment_id);

        $failed = OnlinePayment::create([
            'school_id' => $student->school_id, 'student_id' => $student->id,
            'order_id' => 'ORD-FAIL', 'amount' => 2000, 'gateway' => 'Razorpay',
            'payment_mode' => 'UPI', 'status' => 'Failed', 'payment_date' => now(),
        ]);
        $this->post(route('fees.external.settle', ['online', $failed->id]), ['note' => 'Should fail check'])
            ->assertSessionHas('error');
        $this->assertNull($failed->fresh()->reconciled_at);
    }

    public function test_carried_allocation_cannot_be_resurrected_by_discount(): void
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000]);
        $alloc = $this->allocate($student, $masters[0]);
        $alloc->update(['final_amount' => 0, 'status' => StudentFeeAllocation::STATUS_CARRIED]);

        $disc = FeeDiscount::create(['school_id' => 1, 'name' => 'Half', 'code' => 'HALF', 'type' => 'fixed', 'amount' => 1000, 'is_active' => true]);

        $this->post(route('fees.apply-discount'), [
            'student_fee_id' => $alloc->id,
            'fee_discount_id' => $disc->id,
            'item_ids' => [$alloc->id],
            'reason' => 'Should not apply',
        ])->assertSessionHasErrors('fee_discount_id');
        $this->assertSame(StudentFeeAllocation::STATUS_CARRIED, $alloc->fresh()->status);
    }

    public function test_transactions_soft_deleted_student_receipt_null_safety_and_reconciler_empty_split(): void
    {
        $this->actingAsAdmin();
        $class = $this->makeClassWithSection('Grade 7', 'Rose');
        $student = $this->makeStudent([], $class[0], $class[1]);
        [, $masters] = $this->makeFeeGroup(['Tuition' => 1000]);
        $alloc = $this->allocate($student, $masters[0]);

        $this->post(route('fees.collect.store'), [
            'student_id' => $student->id, 'payment_mode' => 'QR / UPI',
            'fees' => [['item_id' => $alloc->id, 'amount' => 1000]],
        ])->assertSessionHasNoErrors();
        $payment = FeePayment::sole();

        // Transactions UPI filter works and assign_fees renders non-A/B/C section 'Rose'.
        $this->get(route('fees.transactions', ['mode' => 'UPI']))->assertOk()->assertSee($payment->invoice_no);
        $this->get(route('fees.assign'))->assertOk()->assertSee('Section Rose');

        // Soft-deleted student does not 500 on transactions or receipt, and fake PII is gone.
        $student->delete();
        $this->get(route('fees.transactions'))->assertOk()->assertSee($payment->invoice_no);
        $this->get(route('fees.receipt', $payment->id))->assertOk()->assertDontSee('Suresh Mishra')->assertDontSee('yugschool.com');

        // Reconciler catches a corrupted Split (Mixed) payment with zero split rows.
        DB::table('fee_payments')->where('id', $payment->id)->update(['payment_method' => 'Split (Mixed)']);
        $issues = app(FeeReconciler::class)->run();
        $this->assertNotEmpty($issues['split_total']);
    }
}
