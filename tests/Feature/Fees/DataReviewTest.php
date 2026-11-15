<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U6 (part 4): the Data Review screen. Nothing is fixed silently.
 */
class DataReviewTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $fee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent(['first_name' => 'Reva']);
        [, $m] = $this->makeFeeGroup(['Tuition' => 10000], 'Term');
        $this->fee = $this->allocate($this->student, $m[0]);
    }

    /** A receipt taken but never applied to a fee (as in older data). */
    private function stray(float $amount = 2000, ?Student $student = null): FeePayment
    {
        $p = FeePayment::create(['student_id' => ($student ?? $this->student)->id, 'invoice_no' => 'OLD-' . random_int(1000, 9999), 'amount_paid' => $amount, 'payment_method' => 'Cash',
            'payment_date' => now(), 'status' => 'active', 'remarks' => 'Test Fee Payment Counter']);
        DB::table('fee_payments')->where('id', $p->id)->update(['accounts_legacy' => true]);

        return $p;
    }

    private function clean(): void
    {
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame(0, app(FeeReconciler::class)->total($issues), json_encode($issues));
    }

    public function test_the_page_lists_each_kind_of_odd_record()
    {
        $this->fee->update(['needs_review' => true]);
        $this->stray(1500);
        $bare = $this->makeStudent(['first_name' => 'Nofees']);
        $this->fee->update(['discount_amount' => 100]);

        $r = $this->get(route('fees.data-review'))->assertOk()
            ->assertSee('Fee items flagged for review (1)')->assertSee('Receipts not applied to any fee (1')->assertSee('Active students with no fees')->assertSee('Nofees')
            ->assertSee('Concessions with no discount type (1');

        $this->assertSame(1 + 1 + 1 + 1, $r->viewData('openCount'));
    }

    public function test_an_empty_page_says_nothing_is_left()
    {
        $this->get(route('fees.data-review'))->assertOk()->assertSee('Nothing left to review.');
    }

    // ------------------------------------------------------------- marking as fine

    public function test_flagged_items_can_be_marked_reviewed_with_a_note()
    {
        $this->fee->update(['needs_review' => true]);

        $this->post(route('fees.data-review.mark'), ['kind' => 'item', 'ids' => [$this->fee->id], 'note' => 'Checked against the paper register'])->assertSessionHasNoErrors();

        $this->assertFalse((bool) $this->fee->fresh()->needs_review);
        $this->assertDatabaseHas('fee_review_marks', ['kind' => 'item', 'subject_id' => $this->fee->id, 'note' => 'Checked against the paper register', 'user_id' => auth()->id()]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => StudentFeeAllocation::class, 'auditable_id' => $this->fee->id, 'event' => 'updated']);
        $this->get(route('fees.data-review'))->assertSee('Checked against the paper register');
    }

    public function test_a_note_and_a_record_are_required()
    {
        $this->post(route('fees.data-review.mark'), ['kind' => 'item', 'ids' => [$this->fee->id], 'note' => ''])->assertSessionHasErrors('note');
        $this->post(route('fees.data-review.mark'), ['kind' => 'item', 'ids' => [], 'note' => 'ok then'])->assertSessionHasErrors('ids');
        $this->post(route('fees.data-review.mark'), ['kind' => 'nonsense', 'ids' => [1], 'note' => 'ok then'])->assertSessionHasErrors('kind');
    }

    public function test_a_stray_receipt_marked_fine_leaves_the_list_and_the_audit_count()
    {
        $p = $this->stray();
        $this->assertSame(1, $this->get(route('fees.audit'))->viewData('unlinkedReceipts'));

        $this->post(route('fees.data-review.mark'), ['kind' => 'receipt', 'ids' => [$p->id], 'note' => 'Old test receipt, left as is']);

        $this->assertSame(0, $this->get(route('fees.audit'))->viewData('unlinkedReceipts'));
        $this->assertCount(0, $this->get(route('fees.data-review'))->viewData('strays'));
        $this->assertFalse(FeePayment::withVoided()->find($p->id)->isVoided()); // marking never changes the receipt
    }

    public function test_students_without_fees_and_untyped_concessions_can_be_acknowledged()
    {
        $bare = $this->makeStudent();
        $this->fee->update(['discount_amount' => 50]);

        $this->post(route('fees.data-review.mark'), ['kind' => 'student', 'ids' => [$bare->id], 'note' => 'Scholarship student']);
        $this->post(route('fees.data-review.mark'), ['kind' => 'concession', 'ids' => [$this->fee->id], 'note' => 'Principal approved 2026']);

        $r = $this->get(route('fees.data-review'));
        $this->assertCount(0, $r->viewData('noFees'));
        $this->assertCount(0, $r->viewData('untyped'));
        $this->assertEquals(50, (float) $this->fee->fresh()->discount_amount); // amounts untouched
    }

    public function test_marking_twice_does_not_fail()
    {
        $this->fee->update(['needs_review' => true]);
        $body = ['kind' => 'item', 'ids' => [$this->fee->id], 'note' => 'fine'];
        $this->post(route('fees.data-review.mark'), $body)->assertSessionHasNoErrors();
        $this->post(route('fees.data-review.mark'), $body)->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('fee_review_marks')->count());
    }

    // ------------------------------------------------------------- applying a stray receipt

    public function test_a_stray_receipt_can_be_applied_to_a_fee_that_owes_enough()
    {
        $p = $this->stray(2000);

        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $this->fee->id])->assertSessionHasNoErrors();

        $this->assertEquals(2000, (float) $this->fee->fresh()->paid_amount);
        $this->assertSame('partial', $this->fee->fresh()->status);
        $this->assertDatabaseHas('fee_payment_items', ['fee_payment_id' => $p->id, 'allocation_id' => $this->fee->id, 'amount' => 2000]);
        $this->assertEquals($this->fee->id, $p->fresh()->allocation_id);
        $this->assertDatabaseHas('fee_ledger_entries', ['allocation_id' => $this->fee->id, 'entry_type' => 'payment', 'fee_payment_id' => $p->id, 'delta_paid' => 2000]);
        $this->assertCount(0, $this->get(route('fees.data-review'))->viewData('strays'));
        $this->clean();
    }

    public function test_it_cannot_be_applied_twice_or_to_a_fee_that_owes_less()
    {
        [, $lab] = $this->makeFeeGroup(['Lab' => 500], 'Lab');
        $small = $this->allocate($this->student, $lab[0]);
        $p = $this->stray(2000);

        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $small->id])->assertSessionHasErrors('allocation_id');
        $this->assertEquals(0, (float) $small->fresh()->paid_amount);

        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $this->fee->id])->assertSessionHasNoErrors();
        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $this->fee->id])->assertSessionHasErrors('allocation_id');
        $this->assertEquals(2000, (float) $this->fee->fresh()->paid_amount); // not 4000
    }

    public function test_it_cannot_be_applied_to_another_students_fee()
    {
        $other = $this->makeStudent();
        [, $m] = $this->makeFeeGroup(['Bus' => 5000], 'Bus');
        $theirs = $this->allocate($other, $m[0]);
        $p = $this->stray(1000);

        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $theirs->id])->assertSessionHasErrors('allocation_id');
        $this->assertEquals(0, (float) $theirs->fresh()->paid_amount);
    }

    public function test_it_cannot_be_applied_to_a_closed_session()
    {
        $this->fee->feeMaster->update(['session_id' => $this->makeSession()->id]);
        $this->makeSession()->update(['fees_locked_at' => now()]);
        $p = $this->stray(1000);

        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $this->fee->id])->assertSessionHasErrors('allocation_id');
        $this->assertEquals(0, (float) $this->fee->fresh()->paid_amount);
    }

    public function test_a_cashier_cannot_apply_or_mark_but_can_look()
    {
        $p = $this->stray(500);
        $this->actingAsRole('CASHIER');

        $this->get(route('fees.data-review'))->assertOk();
        $this->post(route('fees.data-review.apply', $p->id), ['allocation_id' => $this->fee->id])->assertForbidden();
        $this->post(route('fees.data-review.mark'), ['kind' => 'receipt', 'ids' => [$p->id], 'note' => 'whatever'])->assertForbidden();
    }

    public function test_a_stray_can_be_reverted_from_the_page_with_the_normal_revert()
    {
        $p = $this->stray(500);
        $this->get(route('fees.data-review'))->assertOk()->assertSee(route('fees.revert-payment', $p->id), false);

        $this->post(route('fees.revert-payment', $p->id), ['revert_reason' => 'other', 'revert_note' => 'Test data'])->assertSessionHasNoErrors();

        $this->assertTrue(FeePayment::withVoided()->find($p->id)->isVoided());
        $this->assertCount(0, $this->get(route('fees.data-review'))->viewData('strays'));
    }
}
