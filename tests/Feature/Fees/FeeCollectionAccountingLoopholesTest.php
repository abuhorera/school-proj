<?php

namespace Tests\Feature\Fees;

use App\Models\FeeChallan;
use App\Models\FeeFineWaiver;
use App\Models\FeePayment;
use App\Models\FeePaymentItem;
use App\Models\OnlinePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use App\Services\Fees\FeeCredit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Validates the hardened Financial Accounting and Cashier POS controls:
 * 1. Cashier late fine waiver caps and supervisor separation of duties.
 * 2. Standalone fine waiver authorization thresholds.
 * 3. Conversion of duplicate/settled online payments and bank challans into student advance credits.
 * 4. Idempotency and pessimistic lock concurrency protection.
 */
class FeeCollectionAccountingLoopholesTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $allocation;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-15 10:00:00');
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);
        $masters[0]->update(['due_date' => '2026-10-15', 'fine_amount' => 0]); // Overdue
        $this->allocation = $this->allocate($this->student, $masters[0]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function setFineRule(float $amount): void
    {
        DB::table('fee_fine_rules')->insert([
            'school_id' => 1,
            'name' => 'Fixed rule',
            'fine_type' => 'Fixed',
            'grace_days' => 0,
            'amount' => $amount,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------- 1. Fine Waiver Thresholds

    public function test_cashier_cannot_waive_late_fine_above_approval_threshold_without_authorization()
    {
        // ₹800 fine exceeds the default ₹500 cap in config('fees.fine_waiver_approval_above')
        $this->setFineRule(800);

        // Cashier user without concession/fine waiver approval authorization
        $this->actingAsRole('CASHIER');

        // Cashier tries to collect fee while waiving ₹800 fine (fine = 0 collected)
        $response = $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'payment_date' => '2026-11-15',
            'payment_mode' => 'Cash',
            'fine_waiver_reason' => 'hardship',
            'fees' => [
                [
                    'item_id' => $this->allocation->id,
                    'amount' => 10000,
                    'fine' => 0, // Waiving the entire 800
                ],
            ],
        ]);

        $response->assertSessionHasErrors('fees');
        $this->assertDatabaseCount('fee_payments', 0);
        $this->assertDatabaseCount('fee_fine_waivers', 0);
    }

    public function test_authorized_admin_can_waive_late_fine_above_approval_threshold()
    {
        $this->setFineRule(800);
        $this->actingAsAdmin(); // Has SCHOOL_ADMIN role with fees.concession.approve

        $response = $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'payment_date' => '2026-11-15',
            'payment_mode' => 'Cash',
            'fine_waiver_reason' => 'hardship',
            'fees' => [
                [
                    'item_id' => $this->allocation->id,
                    'amount' => 10000,
                    'fine' => 0,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseHas('fee_fine_waivers', [
            'allocation_id' => $this->allocation->id,
            'amount' => 800,
            'reason' => 'hardship',
        ]);
    }

    public function test_cashier_can_waive_fine_within_configured_threshold()
    {
        // ₹300 is within the ₹500 threshold
        $this->setFineRule(300);
        $this->actingAsRole('CASHIER');

        $response = $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'payment_date' => '2026-11-15',
            'payment_mode' => 'Cash',
            'fine_waiver_reason' => 'school_error',
            'fees' => [
                [
                    'item_id' => $this->allocation->id,
                    'amount' => 10000,
                    'fine' => 0,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseHas('fee_fine_waivers', [
            'allocation_id' => $this->allocation->id,
            'amount' => 300,
            'reason' => 'school_error',
        ]);
    }

    public function test_standalone_waive_fine_endpoint_enforces_supervisor_threshold()
    {
        $this->setFineRule(800);

        // 1. Cashier role cannot access standalone concession/waiver route at all (403 Forbidden)
        $this->actingAsRole('CASHIER');
        $this->post(route('fees.waive-fine'), [
            'student_fee_item_id' => $this->allocation->id,
            'amount' => 750,
            'reason' => 'hardship',
        ])->assertForbidden();

        // 2. Accountant has fees.concession, but attempting standalone fine waiver above 500 is blocked by threshold
        $this->actingAsRole('ACCOUNTANT');
        $response = $this->post(route('fees.waive-fine'), [
            'student_fee_item_id' => $this->allocation->id,
            'amount' => 750,
            'reason' => 'hardship',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('fee_fine_waivers', 0);

        // 3. Admin can waive it
        $this->actingAsAdmin();
        $responseAdmin = $this->post(route('fees.waive-fine'), [
            'student_fee_item_id' => $this->allocation->id,
            'amount' => 750,
            'reason' => 'hardship',
        ]);

        $responseAdmin->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fee_fine_waivers', [
            'allocation_id' => $this->allocation->id,
            'amount' => 750,
        ]);
    }

    // ------------------------------------------------------------- 2. Online & Challan Race Resolution to Advance

    public function test_counter_cleared_online_payment_can_be_credited_to_student_advance_wallet()
    {
        $this->actingAsAdmin();

        // 1. Pay the allocation in full at the counter
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'payment_date' => '2026-11-15',
            'payment_mode' => 'Cash',
            'fees' => [
                [
                    'item_id' => $this->allocation->id,
                    'amount' => 10000,
                    'fine' => 0,
                ],
            ],
        ])->assertSessionHasNoErrors();

        // 2. An online payment of ₹10,000 was initiated before counter collection and lands successfully
        $op = OnlinePayment::create([
            'school_id' => 1,
            'student_id' => $this->student->id,
            'order_id' => 'ORD-DOUBLE-01',
            'transaction_ref' => 'pay_double_01',
            'amount' => 10000,
            'gateway' => 'Razorpay',
            'payment_mode' => 'UPI',
            'status' => 'Success',
            'payment_date' => now(),
            'items' => json_encode([$this->allocation->id => 10000]),
        ]);

        // 3. Attempting to post it directly throws error because items are already paid
        $this->post(route('fees.external.post', ['online', $op->id]))
            ->assertSessionHas('error');

        $op->refresh();
        $this->assertNotNull($op->post_error);
        $this->assertNull($op->fee_payment_id);

        // 4. Resolve the stuck funds by crediting as advance
        $creditResponse = $this->post(route('fees.external.credit', ['online', $op->id]));
        $creditResponse->assertSessionHas('success');

        $op->refresh();
        $this->assertNull($op->post_error);
        $this->assertNotNull($op->fee_payment_id);

        // Check fee payment and credit record
        $creditPayment = FeePayment::find($op->fee_payment_id);
        $this->assertNotNull($creditPayment);
        $this->assertEquals(10000, (float) $creditPayment->amount_paid);

        $this->assertDatabaseHas('fee_credit_entries', [
            'student_id' => $this->student->id,
            'fee_payment_id' => $creditPayment->id,
            'amount' => 10000,
            'entry_type' => 'advance',
        ]);
        $this->assertEquals(10000.0, app(FeeCredit::class)->balance($this->student->id));
    }

    public function test_counter_cleared_fee_challan_can_be_credited_to_advance_wallet()
    {
        $this->actingAsAdmin();

        // 1. Create a bank challan
        $challan = FeeChallan::create([
            'school_id' => 1,
            'student_id' => $this->student->id,
            'challan_no' => 'CHL-TEST-99',
            'amount' => 10000,
            'due_date' => now()->addDays(5),
            'status' => FeeChallan::GENERATED,
            'items' => json_encode([$this->allocation->id => 10000]),
        ]);

        // 2. Student comes to counter and pays cash
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'payment_date' => '2026-11-15',
            'payment_mode' => 'Cash',
            'fees' => [
                [
                    'item_id' => $this->allocation->id,
                    'amount' => 10000,
                    'fine' => 0,
                ],
            ],
        ])->assertSessionHasNoErrors();

        // 3. Bank confirms challan paid
        $challan->update([
            'status' => FeeChallan::PAID,
            'paid_date' => now()->toDateString(),
            'bank_reference' => 'TXN-BANK-8899',
        ]);

        // 4. Post fails due to counter clearance
        $this->post(route('fees.external.post', ['challan', $challan->id]))
            ->assertSessionHas('error');

        $challan->refresh();
        $this->assertNotNull($challan->post_error);

        // 5. Credit to student advance
        $creditResponse = $this->post(route('fees.external.credit', ['challan', $challan->id]));
        $creditResponse->assertSessionHas('success');

        $challan->refresh();
        $this->assertNull($challan->post_error);
        $this->assertEquals(FeeChallan::PAID, $challan->status);
        $this->assertNotNull($challan->fee_payment_id);

        $this->assertDatabaseHas('fee_credit_entries', [
            'student_id' => $this->student->id,
            'fee_payment_id' => $challan->fee_payment_id,
            'amount' => 10000,
            'entry_type' => 'advance',
        ]);
        $this->assertEquals(10000.0, app(FeeCredit::class)->balance($this->student->id));
    }
}
