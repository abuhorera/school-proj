<?php

namespace Tests\Feature\Fees;

use App\Models\FeeFineWaiver;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\LateFineCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * B6 / B13: late fines come from the rules, can be collected or waived, and are
 * never lost or invented.
 */
class LateFineTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $fee;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);
        $masters[0]->update(['due_date' => '2026-10-20']); // 20 days late on 9 Nov
        $this->fee = $this->allocate($this->student, $masters[0]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rule(string $type, float $amount, int $grace): void
    {
        DB::table('fee_fine_rules')->insert([
            'school_id' => 1, 'name' => "{$type} rule", 'fine_type' => $type, 'grace_days' => $grace,
            'amount' => $amount, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function due(?string $date = null): float
    {
        return app(LateFineCalculator::class)->due($this->fee->fresh(), $date ? Carbon::parse($date) : null);
    }

    // ---------------------------------------------------------- calculation

    public function test_no_rules_no_fine()
    {
        $this->assertEquals(0, $this->due());
    }

    public function test_daily_rule_counts_days_after_grace()
    {
        $this->rule('Daily', 20, 5);
        $this->assertEquals(15 * 20, $this->due());                 // 20 days late − 5 grace
        $this->assertEquals(0, $this->due('2026-10-25'));           // within grace
    }

    public function test_fixed_rule_applies_once_after_grace()
    {
        $this->rule('Fixed', 250, 10);
        $this->assertEquals(250, $this->due());
        $this->assertEquals(0, $this->due('2026-10-30'));
    }

    public function test_percentage_rule_uses_unpaid_fee()
    {
        $this->rule('Percentage', 2, 0);
        $this->assertEquals(200, $this->due());
    }

    public function test_head_specific_fine_overrides_rules()
    {
        $this->rule('Daily', 20, 5);
        $this->fee->feeMaster->update(['fine_amount' => 500]);
        $this->assertEquals(500, $this->due());
    }

    public function test_not_due_yet_means_no_fine()
    {
        $this->rule('Fixed', 250, 0);
        $this->fee->feeMaster->update(['due_date' => '2026-12-01']);
        $this->assertEquals(0, $this->due());
    }

    public function test_fines_can_be_switched_off()
    {
        $this->rule('Fixed', 250, 0);
        config(['fees.late_fines_enabled' => false]);
        $this->assertEquals(0, $this->due());
    }

    // ------------------------------------------------------------ collection

    public function test_fine_is_collected_with_the_fee_and_shown_on_receipt()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 250]],
        ])->assertSessionHasNoErrors();

        $payment = FeePayment::sole();
        $this->assertEquals(10250, (float) $payment->amount_paid);
        $f = $this->fee->fresh();
        $this->assertEquals(250, (float) $f->fine_paid);
        $this->assertSame('paid', $f->status);
        $this->assertEquals(0, $this->due());

        $this->get(route('fees.receipt', $payment->id))->assertSee('Late fine')->assertSee('10,250.00');
    }

    public function test_unpaid_fine_needs_a_decision()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 0]],
        ])->assertSessionHasErrors('fees');

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_fine_can_be_left_for_later_and_is_not_lost_when_fee_is_paid()
    {
        $this->rule('Daily', 20, 5);

        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 0]],
            'fine_waiver_reason' => 'later',
        ])->assertSessionHasNoErrors();

        // Fee is paid, so the fine stops growing — but the ₹300 accrued is still owed.
        Carbon::setTestNow('2026-11-30 10:00:00');
        $this->assertSame('paid', $this->fee->fresh()->status);
        $this->assertEquals(300, $this->due());

        // ...and can be paid on its own later.
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 0, 'fine' => 300]],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0, $this->due());
    }

    public function test_fine_waived_while_collecting_is_recorded()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 50]],
            'fine_waiver_reason' => 'first_late',
        ])->assertSessionHasNoErrors();

        $waiver = FeeFineWaiver::sole();
        $this->assertEquals(200, (float) $waiver->amount);
        $this->assertSame('first_late', $waiver->reason);
        $this->assertEquals(FeePayment::sole()->id, $waiver->fee_payment_id);
        $this->assertEquals(0, $this->due());
    }

    public function test_cannot_collect_more_fine_than_due()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 300]],
        ])->assertSessionHasErrors('fees');
    }

    public function test_voiding_restores_the_fine_and_cancels_its_waiver()
    {
        $this->rule('Fixed', 250, 0);
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id,
            'fees' => [['item_id' => $this->fee->id, 'amount' => 10000, 'fine' => 50]],
            'fine_waiver_reason' => 'hardship',
        ]);

        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'wrong_amount']);

        $this->assertEquals(250, $this->due());
        $this->assertNotNull(FeeFineWaiver::sole()->voided_at);
    }

    // ---------------------------------------------------------- waive screen

    public function test_waive_fine_endpoint_records_a_waiver()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.waive-fine'), [
            'student_fee_item_id' => $this->fee->id, 'amount' => 100, 'reason' => 'school_error',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(150, $this->due());
        $this->assertDatabaseHas('fee_fine_waivers', ['allocation_id' => $this->fee->id, 'amount' => 100, 'reason' => 'school_error']);
    }

    public function test_cannot_waive_more_than_due_or_without_reason()
    {
        $this->rule('Fixed', 250, 0);

        $this->post(route('fees.waive-fine'), ['student_fee_item_id' => $this->fee->id, 'amount' => 300, 'reason' => 'hardship'])
            ->assertSessionHasErrors('amount');
        $this->post(route('fees.waive-fine'), ['student_fee_item_id' => $this->fee->id, 'amount' => 100, 'reason' => 'other'])
            ->assertSessionHasErrors('note');
        $this->post(route('fees.waive-fine'), ['student_fee_item_id' => $this->fee->id, 'amount' => 100, 'reason' => 'because'])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('fee_fine_waivers', 0);
    }

    public function test_fine_quote_returns_fines_for_a_date()
    {
        $this->rule('Daily', 20, 5);

        $this->getJson(route('fees.fine-quote', ['student_id' => $this->student->id, 'date' => '2026-11-09']))
            ->assertOk()
            ->assertJsonPath("fines.{$this->fee->id}", 300);

        $this->getJson(route('fees.fine-quote', ['student_id' => $this->student->id, 'date' => '2026-10-21']))
            ->assertOk()
            ->assertExactJson(['status' => 'success', 'date' => '2026-10-21', 'fines' => []]);
    }

    public function test_collect_page_shows_the_fine()
    {
        $this->rule('Fixed', 250, 0);

        $this->get(route('fees.collect', ['admission_no' => $this->student->admission_no]))
            ->assertOk()
            ->assertViewHas('totalFine', 250.0)
            ->assertSee('data-fine="250"', false);
    }
}
