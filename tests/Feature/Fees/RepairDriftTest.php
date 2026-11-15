<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class RepairDriftTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function seedDrift(): array
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['A' => 10000, 'B' => 2000], 'G1');
        $paidOnce = $this->allocate($student, $masters[0]);
        $ghost = $this->allocate($student, $masters[1]);

        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $paidOnce->id, 'amount' => 10000]]]);
        $good = FeePayment::first();
        // Old test receipt that never counted towards the item.
        $extra = FeePayment::create(['student_id' => $student->id, 'invoice_no' => 'OLD-1', 'amount_paid' => 4000, 'payment_method' => 'Cash', 'payment_date' => now(), 'status' => 'active']);
        DB::table('fee_payment_items')->insert(['fee_payment_id' => $extra->id, 'allocation_id' => $paidOnce->id, 'amount' => 4000, 'fine' => 0, 'created_at' => now(), 'updated_at' => now()]);
        // Item marked paid with no receipt.
        DB::table('student_fee_allocations')->where('id', $ghost->id)->update(['paid_amount' => 2000, 'status' => 'paid']);

        return [$paidOnce, $ghost, $good, $extra];
    }

    public function test_dry_run_changes_nothing()
    {
        [$paidOnce, $ghost, , $extra] = $this->seedDrift();

        $this->artisan('fees:repair-drift')->assertSuccessful();

        $this->assertEquals(2000, (float) $ghost->fresh()->paid_amount);
        $this->assertFalse(FeePayment::withVoided()->find($extra->id)->isVoided());
    }

    public function test_apply_fixes_both_kinds_and_reconciles()
    {
        [$paidOnce, $ghost, $good, $extra] = $this->seedDrift();
        $this->assertNotEmpty(app(FeeReconciler::class)->run()['paid_amount']);

        $this->artisan('fees:repair-drift --apply')->assertSuccessful();

        $this->assertEquals(0, (float) $ghost->fresh()->paid_amount);
        $this->assertSame('unpaid', $ghost->fresh()->status);
        $this->assertTrue(FeePayment::withVoided()->find($extra->id)->isVoided());
        $this->assertFalse(FeePayment::withVoided()->find($good->id)->isVoided());
        $this->assertEquals(10000, (float) $paidOnce->fresh()->paid_amount); // untouched
        // Receipts and fee items agree again. (The test faked the drift with raw SQL, which bypasses the
        // ledger, so the ledger check may still list the item; real drift made through the app would not.)
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame([], $issues['paid_amount']);
        $this->assertSame([], $issues['status']);
        $this->assertSame([], $issues['receipt_total']);
    }
}
