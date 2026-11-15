<?php

namespace Tests\Feature\Fees;

use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeLedger;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN V2: the fee ledger records every change to a fee item's money.
 */
class LedgerTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $fee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000], 'Term');
        $this->fee = $this->allocate($this->student, $masters[0]);
    }

    private function pay(float $amount, array $extra = [])
    {
        return $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $this->fee->id, 'amount' => $amount]],
        ], $extra));
    }

    private function ledgerOk(): void
    {
        $this->assertSame([], app(FeeReconciler::class)->run()['ledger'], json_encode(app(FeeReconciler::class)->run()['ledger']));
    }

    private function types(): array
    {
        return FeeLedgerEntry::where('allocation_id', $this->fee->id)->orderBy('id')->pluck('entry_type')->all();
    }

    public function test_assigning_a_fee_writes_a_charge()
    {
        $e = FeeLedgerEntry::where('allocation_id', $this->fee->id)->sole();

        $this->assertSame('charge', $e->entry_type);
        $this->assertEquals(10000, (float) $e->delta_final);
        $this->assertEquals(10000, FeeLedger::sums($this->fee->id)['delta_final']);
        $this->ledgerOk();
    }

    public function test_bulk_assignment_writes_charges_too()
    {
        [$group] = $this->makeFeeGroup(['Bus' => 700], 'Transport');
        $other = $this->makeStudent();
        $this->post(route('fees.assign.store'), ['fee_group_id' => $group->id, 'student_ids' => [$other->id]])->assertSessionHasNoErrors();

        $item = StudentFeeAllocation::where('student_id', $other->id)->sole();
        $this->assertEquals(700, FeeLedger::sums($item->id)['delta_final']);
        $this->assertSame(['charge'], FeeLedgerEntry::where('allocation_id', $item->id)->pluck('entry_type')->all());
        $this->ledgerOk();
    }

    public function test_payment_and_void_are_recorded_with_the_receipt()
    {
        $this->pay(4000)->assertSessionHasNoErrors();
        $payment = FeePayment::sole();

        $e = FeeLedgerEntry::where('entry_type', 'payment')->sole();
        $this->assertEquals(4000, (float) $e->delta_paid);
        $this->assertEquals($payment->id, $e->fee_payment_id);
        $this->assertSame($payment->invoice_no, $e->reference);
        $this->ledgerOk();

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate']);
        $void = FeeLedgerEntry::where('entry_type', 'void')->sole();
        $this->assertEquals(-4000, (float) $void->delta_paid);
        $this->assertSame(['charge', 'payment', 'void'], $this->types());
        $this->assertEquals(0, FeeLedger::sums($this->fee->id)['delta_paid']);
        $this->ledgerOk();
    }

    public function test_split_payment_and_fine_are_in_the_ledger()
    {
        $this->fee->feeMaster->update(['due_date' => now()->subDays(10)->toDateString(), 'fine_amount' => 200]);
        $this->pay(3000, ['fees' => [['item_id' => $this->fee->id, 'amount' => 3000, 'fine' => 200]], 'fine_waiver_reason' => null]);

        $sums = FeeLedger::sums($this->fee->id);
        $this->assertEquals(3000, $sums['delta_paid']);
        $this->assertEquals(200, $sums['delta_fine_paid']);
        $this->assertEquals(200, $sums['delta_fine_assessed']);
        $this->ledgerOk();
    }

    public function test_concession_fine_waiver_and_price_revision_are_recorded()
    {
        $discount = \App\Models\FeeDiscount::create(['school_id' => 1, 'name' => 'Merit', 'code' => 'MER', 'type' => 'fixed', 'amount' => 1000, 'is_active' => true]);
        $this->post(route('fees.apply-discount'), ['student_fee_id' => $this->fee->id, 'fee_discount_id' => $discount->id, 'item_ids' => [$this->fee->id], 'reason' => 'merit'])->assertSessionHasNoErrors();
        $c = FeeLedgerEntry::where('entry_type', 'concession')->sole();
        $this->assertEquals(-1000, (float) $c->delta_final);
        $this->assertEquals(1000, (float) $c->delta_discount);

        $this->post(route('fees.masters.revise', $this->fee->fee_master_id), ['amount' => 11000, 'reason' => 'Annual hike'])->assertSessionHasNoErrors();
        $r = FeeLedgerEntry::where('entry_type', 'price_revision')->sole();
        $this->assertEquals(1000, (float) $r->delta_final);
        $this->assertSame('Annual hike', $r->note);

        $this->fee->feeMaster->update(['due_date' => now()->subDays(5)->toDateString(), 'fine_amount' => 300]);
        $this->post(route('fees.waive-fine'), ['student_fee_item_id' => $this->fee->id, 'amount' => 100, 'reason' => 'first_late'])->assertSessionHasNoErrors();
        $w = FeeLedgerEntry::where('entry_type', 'fine_waiver')->sole();
        $this->assertEquals(100, (float) $w->delta_fine_waived);

        $this->ledgerOk();
    }

    public function test_removing_a_fee_nets_to_zero()
    {
        $this->post(route('fees.items.remove', $this->fee->id), ['reason' => 'Assigned by mistake'])->assertSessionHasNoErrors();

        $this->assertNull(StudentFeeAllocation::find($this->fee->id));
        $this->assertSame(['charge', 'removal'], $this->types());
        $this->assertEquals(0, array_sum(array_map('abs', FeeLedger::sums($this->fee->id))));
        $this->ledgerOk();
    }

    public function test_changes_made_behind_the_apps_back_are_reported()
    {
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['paid_amount' => 2500]);

        $issues = app(FeeReconciler::class)->run()['ledger'];
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('paid is ₹2,500.00 on the item but ₹0.00 in the ledger', $issues[0]['detail']);
    }

    public function test_a_removed_item_that_does_not_net_to_zero_is_reported()
    {
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->delete(); // raw: no reversing entry

        $this->assertCount(1, app(FeeReconciler::class)->run()['ledger']);
    }

    public function test_ledger_entries_cannot_be_edited_or_deleted()
    {
        $e = FeeLedgerEntry::first();

        try {
            $e->update(['delta_paid' => 1]);
            $this->fail('update should be refused');
        } catch (\LogicException $x) {
            $this->assertStringContainsString('cannot be changed', $x->getMessage());
        }
        $this->expectException(\LogicException::class);
        $e->delete();
    }

    public function test_every_other_flow_keeps_the_ledger_in_step()
    {
        $this->pay(2000);
        $this->pay(1000, ['is_split_tender' => 1, 'tender_cash' => 400, 'tender_bank' => 600]);
        $this->post(route('fees.revert-payment', FeePayment::first()->id), ['revert_reason' => 'wrong_amount']);

        $this->ledgerOk();
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()), json_encode(app(FeeReconciler::class)->run()));
    }

    public function test_statement_activity_follows_the_ledger_and_ends_at_the_balance()
    {
        $this->pay(4000);
        $r = $this->get(route('fees.statement', $this->student->id))->assertOk()->assertSee('Account activity')->assertSee('Payment received')->assertSee('Fee charged');

        $activity = $r->viewData('activity');
        $this->assertCount(2, $activity);
        $this->assertEquals(6000, $activity->last()['running']);
        $this->assertEquals($r->viewData('totals')['balance'], $activity->last()['running']);
    }

    public function test_the_audit_page_lists_ledger_drift()
    {
        DB::table('student_fee_allocations')->where('id', $this->fee->id)->update(['discount_amount' => 50]);

        $this->get(route('fees.audit'))->assertOk()->assertSee("amounts differ from its ledger");
    }
}
