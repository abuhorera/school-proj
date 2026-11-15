<?php

namespace Tests\Feature\Fees;

use App\Models\FeeChallan;
use App\Models\FeePayment;
use App\Models\OnlinePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U3: online payments and bank challans become real receipts.
 */
class ExternalPaymentsTest extends TestCase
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
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000, 'Lab' => 2000], 'Term 1');
        $masters[0]->update(['due_date' => now()->subDays(40)->toDateString(), 'fine_amount' => 0]);
        $masters[1]->update(['due_date' => now()->subDays(10)->toDateString(), 'fine_amount' => 0]);
        $this->tuition = $this->allocate($this->student, $masters[0]);
        $this->lab = $this->allocate($this->student, $masters[1]);
        config(['fees.challan_bank' => ['name' => 'Test Bank', 'account' => '123456789']]);
    }

    private function online(float $amount, array $extra = []): OnlinePayment
    {
        static $n = 0;
        $n++;

        return OnlinePayment::create(array_merge([
            'school_id' => 1, 'student_id' => $this->student->id, 'order_id' => "ORD-T{$n}", 'transaction_ref' => "pay_T{$n}",
            'amount' => $amount, 'gateway' => 'Razorpay', 'payment_mode' => 'UPI', 'status' => 'Success', 'payment_date' => now(),
        ], $extra));
    }

    // ------------------------------------------------------------- online payments

    public function test_posting_an_online_payment_makes_a_receipt_and_lowers_dues_oldest_first()
    {
        $op = $this->online(11000);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('success');

        $payment = FeePayment::sole();
        $this->assertEquals(11000, (float) $payment->amount_paid);
        $this->assertSame('QR / UPI', $payment->payment_method);
        $this->assertSame('pay_T1', $payment->transaction_id);
        $this->assertNull($payment->cashier_shift_id);
        $this->assertEquals($payment->id, $op->fresh()->fee_payment_id);
        $this->assertEquals(10000, (float) $this->tuition->fresh()->paid_amount); // oldest due first
        $this->assertEquals(1000, (float) $this->lab->fresh()->paid_amount);
    }

    public function test_the_same_online_payment_can_never_make_two_receipts()
    {
        $op = $this->online(5000);

        $this->post(route('fees.external.post', ['online', $op->id]));
        $this->post(route('fees.external.post', ['online', $op->id]));

        $this->assertSame(1, FeePayment::count());
        $this->assertEquals(5000, (float) $this->tuition->fresh()->paid_amount);
        $this->assertSame('online-' . $op->id, FeePayment::sole()->idempotency_key);
    }

    public function test_it_pays_the_items_it_was_made_for()
    {
        $op = $this->online(2000, ['items' => json_encode([$this->lab->id => 2000])]);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('success');

        $this->assertEquals(2000, (float) $this->lab->fresh()->paid_amount);
        $this->assertEquals(0, (float) $this->tuition->fresh()->paid_amount);
    }

    public function test_money_beyond_the_dues_becomes_fee_credit()
    {
        $op = $this->online(20000);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('success');

        $payment = FeePayment::sole();
        $this->assertEquals(20000, (float) $payment->amount_paid);
        $this->assertEquals(8000, (float) $payment->advance_amount); // 20000 − 12000 owed
        $this->assertEquals(8000, app(\App\Services\Fees\FeeCredit::class)->balance($this->student->id));
        $this->assertEquals(10000, (float) $this->tuition->fresh()->paid_amount);
        $this->assertEquals(2000, (float) $this->lab->fresh()->paid_amount);
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()), json_encode(app(FeeReconciler::class)->run()));
    }

    public function test_a_fee_already_paid_at_the_counter_is_not_paid_twice()
    {
        $op = $this->online(2000, ['items' => json_encode([$this->lab->id => 2000])]);
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $this->lab->id, 'amount' => 2000]]]);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('error');

        $this->assertSame(1, FeePayment::count()); // only the counter receipt
        $this->assertEquals(2000, (float) $this->lab->fresh()->paid_amount);
        $this->assertNotNull($op->fresh()->post_error);
        $this->assertNotEmpty(app(FeeReconciler::class)->run()['external_unposted']); // still on the problem list
    }

    public function test_failed_payments_cannot_be_posted()
    {
        $op = $this->online(1000, ['status' => 'Failed']);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('error');
        $this->assertSame(0, FeePayment::count());
    }

    public function test_link_to_an_existing_receipt_checks_student_and_amount()
    {
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'QR / UPI', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $this->tuition->id, 'amount' => 3000]]]);
        $receipt = FeePayment::sole();

        $wrongAmount = $this->online(2500);
        $this->post(route('fees.external.link', ['online', $wrongAmount->id]), ['invoice_no' => $receipt->invoice_no])->assertSessionHas('error', fn ($m) => str_contains($m, '₹3,000.00'));

        $good = $this->online(3000);
        $this->post(route('fees.external.link', ['online', $good->id]), ['invoice_no' => $receipt->invoice_no])->assertSessionHas('success');
        $this->assertEquals($receipt->id, $good->fresh()->fee_payment_id);

        $again = $this->online(3000);
        $this->post(route('fees.external.link', ['online', $again->id]), ['invoice_no' => $receipt->invoice_no])->assertSessionHas('error', fn ($m) => str_contains($m, 'already linked'));

        $this->assertSame(1, FeePayment::count()); // linking never makes a receipt
    }

    public function test_settling_outside_needs_a_reason_and_blocks_posting()
    {
        $op = $this->online(1000);

        $this->post(route('fees.external.settle', ['online', $op->id]), ['note' => 'x'])->assertSessionHasErrors('note');
        $this->post(route('fees.external.settle', ['online', $op->id]), ['note' => 'Refunded to parent by bank on 5 Nov'])->assertSessionHas('success');
        $this->assertNotNull($op->fresh()->reconciled_at);

        $this->post(route('fees.external.post', ['online', $op->id]))->assertSessionHas('error');
        $this->assertSame(0, FeePayment::count());
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()));
    }

    public function test_unposted_money_is_flagged_everywhere_until_it_is_posted()
    {
        $op = $this->online(4000);

        $issues = app(FeeReconciler::class)->run();
        $this->assertCount(1, $issues['external_unposted']);
        $dash = $this->get(route('fees.dashboard'))->assertOk();
        $this->assertEquals(4000, $dash->viewData('onlineWaiting'));
        $this->get(route('fees.online'))->assertOk()->assertSee('Needs posting');

        $this->post(route('fees.external.post', ['online', $op->id]));
        $this->assertCount(0, app(FeeReconciler::class)->run()['external_unposted']);
        $this->assertEquals(0, $this->get(route('fees.dashboard'))->viewData('onlineWaiting'));
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()), json_encode(app(FeeReconciler::class)->run()));
    }

    public function test_reverting_the_receipt_of_an_online_payment_is_flagged()
    {
        $op = $this->online(4000);
        $this->post(route('fees.external.post', ['online', $op->id]));
        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'duplicate']);

        $this->assertCount(1, app(FeeReconciler::class)->run()['external_link']);
    }

    public function test_a_cashier_cannot_post_or_settle()
    {
        $op = $this->online(1000);
        $this->actingAsRole('CASHIER');

        $this->post(route('fees.external.post', ['online', $op->id]))->assertForbidden();
        $this->post(route('fees.external.settle', ['online', $op->id]), ['note' => 'something long enough'])->assertForbidden();
        $this->get(route('fees.online'))->assertOk(); // may look
    }

    // ------------------------------------------------------------- challans

    public function test_no_challan_without_the_schools_bank_account()
    {
        config(['fees.challan_bank' => ['name' => null, 'account' => null]]);

        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()])->assertSessionHasErrors('bank');
        $this->assertSame(0, FeeChallan::count());
    }

    public function test_generating_a_challan_covers_unpaid_fees_and_prints()
    {
        $resp = $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()]);
        $ch = FeeChallan::sole();

        $resp->assertRedirect(route('fees.challans.print', $ch->id));
        $this->assertEquals(12000, (float) $ch->amount);
        $this->assertMatchesRegularExpression('/^CH-\d{4}-\d{5}$/', $ch->challan_no);
        $this->assertSame('Test Bank', $ch->bank_name);
        $this->assertCount(2, $ch->itemLines());

        $page = $this->get(route('fees.challans.print', $ch->id))->assertOk()->assertSee($ch->challan_no)->assertSee('12,000.00');
        foreach (['Bank Copy', 'School Copy', 'Student Copy'] as $c) {
            $page->assertSee($c);
        }
    }

    public function test_a_second_open_challan_for_the_same_fee_is_refused()
    {
        $payload = ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()];
        $this->post(route('fees.challans.generate'), $payload);
        $this->post(route('fees.challans.generate'), $payload)->assertSessionHasErrors('items');

        $this->assertSame(1, FeeChallan::count());

        // After cancelling, a new one is allowed.
        $this->post(route('fees.challans.cancel', FeeChallan::sole()->id), ['reason' => 'Parent lost it']);
        $this->post(route('fees.challans.generate'), $payload)->assertSessionHasNoErrors();
        $this->assertSame(2, FeeChallan::count());
    }

    public function test_challan_numbers_continue_after_existing_ones()
    {
        DB::table('fee_challans')->insert([
            'school_id' => 1, 'student_id' => $this->student->id, 'challan_no' => 'CH-' . now()->format('Y') . '-00101', 'amount' => 1,
            'due_date' => now()->subDay()->toDateString(), 'challan_type' => 'x', 'bank_name' => 'x', 'account_no' => 'x', 'status' => 'Cancelled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()]);

        $this->assertSame('CH-' . now()->format('Y') . '-00102', FeeChallan::latest('id')->first()->challan_no);
    }

    public function test_marking_a_challan_paid_makes_a_bank_receipt_once()
    {
        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()]);
        $ch = FeeChallan::sole();

        $this->post(route('fees.challans.paid', $ch->id), ['bank_reference' => 'UTR778899'])->assertSessionHas('success');
        $this->post(route('fees.challans.paid', $ch->id), ['bank_reference' => 'UTR778899']);

        $payment = FeePayment::sole();
        $this->assertSame('Bank Transfer', $payment->payment_method);
        $this->assertSame('UTR778899', $payment->transaction_id);
        $this->assertEquals(12000, (float) $payment->amount_paid);
        $this->assertSame('Paid', $ch->fresh()->status);
        $this->assertEquals($payment->id, $ch->fresh()->fee_payment_id);
        $this->assertEquals(12000, (float) $this->tuition->fresh()->paid_amount + (float) $this->lab->fresh()->paid_amount);
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()));
    }

    public function test_challan_paid_after_the_counter_took_the_money_is_not_double_counted()
    {
        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()]);
        $ch = FeeChallan::sole();
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $this->lab->id, 'amount' => 2000]]]);

        $this->post(route('fees.challans.paid', $ch->id), ['bank_reference' => 'UTR1'])->assertSessionHas('error');

        $this->assertSame(1, FeePayment::count());
        $this->assertSame('Paid', $ch->fresh()->status); // the bank did take the money...
        $this->assertNull($ch->fresh()->fee_payment_id);  // ...but it has no receipt and stays on the problem list
        $this->assertNotNull($ch->fresh()->post_error);
        $this->assertCount(1, app(FeeReconciler::class)->run()['external_unposted']);
    }

    public function test_expired_challans_are_marked_by_the_command_and_can_still_be_paid()
    {
        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->toDateString()]);
        $ch = FeeChallan::sole();
        $ch->forceFill(['due_date' => now()->subDay()->toDateString()])->save();

        $this->artisan('fees:expire-challans')->assertSuccessful();
        $this->assertSame('Expired', $ch->fresh()->status);

        $this->post(route('fees.challans.paid', $ch->id), ['bank_reference' => 'LATE1'])->assertSessionHas('success');
        $this->assertSame('Paid', $ch->fresh()->status);
    }

    public function test_cancelled_challans_cannot_be_paid_and_need_a_reason()
    {
        $this->post(route('fees.challans.generate'), ['admission_no' => $this->student->admission_no, 'due_date' => now()->addDays(5)->toDateString()]);
        $ch = FeeChallan::sole();

        $this->post(route('fees.challans.cancel', $ch->id), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('fees.challans.cancel', $ch->id), ['reason' => 'Wrong amount']);
        $this->post(route('fees.challans.paid', $ch->id), [])->assertSessionHas('error');

        $this->assertSame('Cancelled', $ch->fresh()->status);
        $this->assertSame(0, FeePayment::count());
    }

    public function test_challan_pages_render_without_made_up_data()
    {
        $this->get(route('fees.challans'))->assertOk()->assertDontSee('50200088991122')->assertDontSee('HDFC Bank');
        $this->get(route('fees.online'))->assertOk()->assertSee('No gateway connected');
    }

    // ------------------------------------------------------------- webhook

    private function sign(string $body, string $secret = 'whsec'): array
    {
        return ['HTTP_X-Razorpay-Signature' => hash_hmac('sha256', $body, $secret)];
    }

    private function captured(string $id = 'pay_W1', int $paise = 500000, array $notes = null, string $eventId = 'evt_1'): array
    {
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => $id, 'order_id' => 'order_' . $id, 'amount' => $paise, 'method' => 'upi',
            'notes' => $notes ?? ['admission_no' => $this->student->admission_no],
        ]]]]);

        return [$body, $this->sign($body) + ['HTTP_X-Razorpay-Event-Id' => $eventId]];
    }

    private function hook(string $body, array $server)
    {
        return $this->call('POST', '/webhooks/razorpay', [], [], [], $server + ['CONTENT_TYPE' => 'application/json'], $body);
    }

    public function test_webhook_refuses_everything_until_a_secret_is_set()
    {
        config(['fees.gateway.webhook_secret' => null]);
        [$body, $server] = $this->captured();

        $this->hook($body, $server)->assertStatus(503);
        $this->assertSame(0, OnlinePayment::count());
    }

    public function test_webhook_rejects_a_bad_signature_and_stores_nothing()
    {
        config(['fees.gateway.webhook_secret' => 'whsec']);
        [$body] = $this->captured();

        $this->hook($body, ['HTTP_X-Razorpay-Signature' => 'forged'])->assertStatus(400);
        $this->hook($body, [])->assertStatus(400);
        $this->assertSame(0, OnlinePayment::count());
        $this->assertSame(0, DB::table('gateway_events')->count());
    }

    public function test_signed_capture_waits_in_the_inbox_by_default()
    {
        config(['fees.gateway.webhook_secret' => 'whsec']);
        [$body, $server] = $this->captured('pay_W1', 500000);

        $this->hook($body, $server)->assertOk();

        $op = OnlinePayment::sole();
        $this->assertEquals(5000, (float) $op->amount);
        $this->assertSame('pay_W1', $op->transaction_ref);
        $this->assertSame('Success', $op->status);
        $this->assertSame(0, FeePayment::count());
        $this->assertTrue($op->needsPosting());
    }

    public function test_a_retried_event_changes_nothing()
    {
        config(['fees.gateway.webhook_secret' => 'whsec', 'fees.gateway.auto_post' => true]);
        [$body, $server] = $this->captured('pay_W2', 300000, null, 'evt_dup');

        $this->hook($body, $server)->assertOk();
        $this->hook($body, $server)->assertOk()->assertJson(['status' => 'duplicate']);
        // Same payment announced again under a new event id.
        [$body2, $server2] = $this->captured('pay_W2', 300000, null, 'evt_other');
        $this->hook($body2, $server2)->assertOk();

        $this->assertSame(1, OnlinePayment::count());
        $this->assertSame(1, FeePayment::count());
        $this->assertEquals(3000, (float) $this->tuition->fresh()->paid_amount);
    }

    public function test_auto_post_makes_the_receipt_when_enabled()
    {
        config(['fees.gateway.webhook_secret' => 'whsec', 'fees.gateway.auto_post' => true]);
        [$body, $server] = $this->captured('pay_W3', 1200000);

        $this->hook($body, $server)->assertOk();

        $this->assertSame(1, FeePayment::count());
        $this->assertStringContainsString('posted as receipt', DB::table('gateway_events')->value('result'));
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()));
    }

    public function test_auto_post_keeps_the_excess_as_credit()
    {
        config(['fees.gateway.webhook_secret' => 'whsec', 'fees.gateway.auto_post' => true]);
        [$body, $server] = $this->captured('pay_W4', 9900000); // ₹99,000 against ₹12,000 of fees

        $this->hook($body, $server)->assertOk();

        $this->assertSame(1, FeePayment::count());
        $this->assertEquals(87000, (float) FeePayment::sole()->advance_amount);
        $this->assertEquals(87000, app(\App\Services\Fees\FeeCredit::class)->balance($this->student->id));
    }

    public function test_capture_for_an_unknown_student_is_kept_and_shown()
    {
        config(['fees.gateway.webhook_secret' => 'whsec']);
        [$body, $server] = $this->captured('pay_W5', 100000, ['admission_no' => 'NOPE']);

        $this->hook($body, $server)->assertOk();

        $this->assertSame(0, OnlinePayment::count());
        $this->get(route('fees.online'))->assertOk()->assertSee('could not be tied to a student')->assertSee('pay_W5');
    }

    public function test_failed_event_marks_a_pending_order_failed_but_never_a_success()
    {
        config(['fees.gateway.webhook_secret' => 'whsec']);
        $pending = $this->online(1000, ['status' => 'Pending', 'order_id' => 'order_pay_F1', 'transaction_ref' => null]);
        $done = $this->online(1000, ['order_id' => 'order_pay_F2']);

        foreach ([['pay_F1', 'order_pay_F1', 'e1'], ['pay_F2', 'order_pay_F2', 'e2']] as [$pid, $oid, $eid]) {
            $body = json_encode(['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => ['id' => $pid, 'order_id' => $oid]]]]);
            $this->hook($body, $this->sign($body) + ['HTTP_X-Razorpay-Event-Id' => $eid])->assertOk();
        }

        $this->assertSame('Failed', $pending->fresh()->status);
        $this->assertSame('Success', $done->fresh()->status);
    }
}
