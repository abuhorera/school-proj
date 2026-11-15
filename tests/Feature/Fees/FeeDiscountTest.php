<?php

namespace Tests\Feature\Fees;

use App\Models\FeeDiscount;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * B10: discounts are worked out from the gross fee and never stack.
 */
class FeeDiscountTest extends TestCase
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

    private function discount(string $type, float $amount, bool $active = true): FeeDiscount
    {
        return FeeDiscount::create([
            'school_id' => 1, 'name' => "Disc {$type} {$amount}", 'code' => 'D' . random_int(1000, 9999),
            'type' => $type, 'amount' => $amount, 'is_active' => $active,
        ]);
    }

    private function apply(FeeDiscount $d, array $itemIds = [], ?int $anchor = null)
    {
        return $this->post(route('fees.apply-discount'), array_filter([
            'fee_discount_id' => $d->id,
            'item_ids' => $itemIds ?: null,
            'student_fee_id' => $anchor,
        ]));
    }

    public function test_percentage_discount_on_selected_item()
    {
        $this->apply($this->discount('percentage', 20), [$this->tuition->id])->assertSessionHasNoErrors();

        $t = $this->tuition->fresh();
        $this->assertEquals(2000, (float) $t->discount_amount);
        $this->assertEquals(8000, (float) $t->final_amount);
        $this->assertEquals(2000, (float) $this->lab->fresh()->final_amount); // untouched
    }

    public function test_applying_twice_does_not_stack()
    {
        $d = $this->discount('percentage', 20);
        $this->apply($d, [$this->tuition->id]);
        $this->apply($d, [$this->tuition->id]);

        $this->assertEquals(8000, (float) $this->tuition->fresh()->final_amount);
    }

    public function test_new_discount_replaces_the_old_one()
    {
        $this->apply($this->discount('percentage', 50), [$this->tuition->id]);
        $this->apply($this->discount('percentage', 10), [$this->tuition->id]);

        $t = $this->tuition->fresh();
        $this->assertEquals(1000, (float) $t->discount_amount);
        $this->assertEquals(9000, (float) $t->final_amount);
    }

    public function test_without_selection_applies_to_whole_group()
    {
        $this->apply($this->discount('percentage', 10), [], $this->tuition->id)->assertSessionHasNoErrors();

        $this->assertEquals(9000, (float) $this->tuition->fresh()->final_amount);
        $this->assertEquals(1800, (float) $this->lab->fresh()->final_amount);
    }

    public function test_fixed_discount_is_capped_at_the_fee()
    {
        $this->apply($this->discount('fixed', 2500), [$this->lab->id]);

        $lab = $this->lab->fresh();
        $this->assertEquals(2000, (float) $lab->discount_amount);
        $this->assertEquals(0, (float) $lab->final_amount);
        $this->assertSame('waived', $lab->status);
    }

    public function test_discount_on_partly_paid_head_keeps_the_payment()
    {
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id, 'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
        ]);

        $this->apply($this->discount('percentage', 50), [$this->tuition->id])->assertSessionHasNoErrors();

        $t = $this->tuition->fresh();
        $this->assertEquals(5000, (float) $t->final_amount);
        $this->assertEquals(1000, $t->balance);
        $this->assertSame('partial', $t->status);
    }

    public function test_discount_below_what_was_paid_is_rejected()
    {
        $this->post(route('fees.collect.store'), [
            'student_id' => $this->student->id, 'fees' => [['item_id' => $this->tuition->id, 'amount' => 9000]],
        ]);

        $this->apply($this->discount('percentage', 50), [$this->tuition->id])->assertSessionHasErrors('fee_discount_id');

        $this->assertEquals(10000, (float) $this->tuition->fresh()->final_amount);
    }

    public function test_unknown_or_inactive_discount_is_rejected()
    {
        $this->post(route('fees.apply-discount'), ['fee_discount_id' => 998, 'item_ids' => [$this->tuition->id]])
            ->assertSessionHasErrors('fee_discount_id');
        $this->apply($this->discount('percentage', 10, active: false), [$this->tuition->id])
            ->assertSessionHasErrors('fee_discount_id');

        $this->assertEquals(10000, (float) $this->tuition->fresh()->final_amount);
    }

    public function test_cannot_mix_students_in_one_discount()
    {
        $other = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000], 'Other');
        $theirs = $this->allocate($other, $masters[0]);

        $this->apply($this->discount('percentage', 10), [$this->tuition->id, $theirs->id])->assertSessionHasErrors('fee_discount_id');
    }
}
