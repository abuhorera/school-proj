<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeCredit;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * COLLECT_FEES_MATH_UPGRADE_PLAN P0-3: one cash handover is one receipt.
 *
 * A parent paying more than the dues used to need two receipt numbers — one here and one
 * through the separate Fee credit > Advance form — because the Collect Fees form never
 * sent `advance` even though FeeCollectionService has always supported it.
 *
 * Also P1-5: FeeReconciler must report a receipt that has no fee lines at all.
 */
class CounterOverpayTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private StudentFeeAllocation $tuition;
    private StudentFeeAllocation $exam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 4000, 'Exam' => 800], 'Term 1');
        $this->tuition = $this->allocate($this->student, $masters[0]);
        $this->exam = $this->allocate($this->student, $masters[1]);
    }

    private function credit(): float
    {
        return app(FeeCredit::class)->balance($this->student->id);
    }

    private function clean(): void
    {
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame(0, app(FeeReconciler::class)->total($issues), json_encode($issues));
    }

    /** Posts the Collect Fees form. */
    private function collect(array $payload)
    {
        return $this->post(route('fees.pay'), array_merge([
            'student_id' => $this->student->id,
            'payment_mode' => 'Cash',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
        ], $payload));
    }

    // ------------------------------------------------- overpay in one receipt

    public function test_paying_over_the_dues_keeps_the_excess_as_credit_on_the_same_receipt()
    {
        // ₹4,800 owed, parent hands over ₹5,000 and leaves the ₹200 with the school.
        $this->collect([
            'fees' => [
                ['item_id' => $this->tuition->id, 'amount' => 4000],
                ['item_id' => $this->exam->id, 'amount' => 800],
            ],
            'tendered' => 5000,
            'advance' => 200,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, FeePayment::count(), 'one handover must be one receipt');

        $payment = FeePayment::sole();
        $this->assertEquals(5000, (float) $payment->amount_paid);
        $this->assertEquals(200, (float) $payment->advance_amount);
        $this->assertEquals(4800, (float) $payment->items()->sum('amount'));

        $this->assertEquals(0, $this->tuition->fresh()->balance);
        $this->assertEquals(0, $this->exam->fresh()->balance);
        $this->assertEquals(200, $this->credit());
        $this->clean();
    }

    public function test_the_excess_can_be_returned_as_change_instead_of_kept()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'tendered' => 4500,
            'advance' => 0,
        ])->assertSessionHasNoErrors();

        $payment = FeePayment::sole();
        $this->assertEquals(4000, (float) $payment->amount_paid, 'change handed back is not school money');
        $this->assertEquals(0, (float) $payment->advance_amount);
        $this->assertEquals(0.0, $this->credit());
        $this->clean();
    }

    public function test_an_advance_bigger_than_the_excess_is_refused()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'tendered' => 4100,
            'advance' => 500,
        ])->assertSessionHasErrors('advance');

        $this->assertSame(0, FeePayment::count());
    }

    public function test_a_negative_advance_is_refused()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'advance' => -100,
        ])->assertSessionHasErrors('advance');

        $this->assertSame(0, FeePayment::count());
    }

    public function test_reverting_the_receipt_takes_back_both_the_fees_and_the_credit()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'tendered' => 4300,
            'advance' => 300,
        ])->assertSessionHasNoErrors();

        $payment = FeePayment::sole();
        $this->assertEquals(300, $this->credit());

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'wrong_amount'])
            ->assertSessionHasNoErrors();

        $this->assertEquals(4000, $this->tuition->fresh()->balance);
        $this->assertEquals(0.0, $this->credit(), 'the credit must go back with the receipt');
        $this->clean();
    }

    public function test_a_split_payment_must_cover_the_credit_too()
    {
        // Fee lines ₹4,000 + ₹200 credit = ₹4,200, but the split only adds to ₹4,000.
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'tendered' => 4200,
            'advance' => 200,
            'is_split_tender' => 1,
            'tender_cash' => 2000,
            'tender_upi' => 2000,
        ])->assertSessionHasErrors('tenders');

        $this->assertSame(0, FeePayment::count());
    }

    public function test_a_split_payment_that_covers_the_credit_is_accepted()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
            'tendered' => 4200,
            'advance' => 200,
            'is_split_tender' => 1,
            'tender_cash' => 2200,
            'tender_upi' => 2000,
        ])->assertSessionHasNoErrors();

        $payment = FeePayment::sole();
        $this->assertEquals(4200, (float) $payment->amount_paid);
        $this->assertEquals(200, $this->credit());
        $this->clean();
    }

    // --------------------------------------------- the reconciler's blind spot

    public function test_the_reconciler_reports_a_receipt_with_no_fee_lines_at_all()
    {
        $this->collect([
            'fees' => [['item_id' => $this->tuition->id, 'amount' => 4000]],
        ])->assertSessionHasNoErrors();

        $payment = FeePayment::sole();
        $this->clean();

        // Exactly the shape found in the live data: money on the receipt, no breakdown.
        // The old check used an INNER JOIN, so this receipt could never be reported.
        DB::table('fee_payment_items')->where('fee_payment_id', $payment->id)->delete();

        $issues = app(FeeReconciler::class)->run();
        $this->assertNotEmpty($issues['receipt_total'], 'a receipt with no lines must be reported');
        $this->assertSame($payment->invoice_no, $issues['receipt_total'][0]['ref']);
        $this->assertStringContainsString('no fee lines', $issues['receipt_total'][0]['detail']);
    }

    public function test_a_pure_advance_receipt_is_not_reported_as_missing_lines()
    {
        // The Fee credit > Advance form makes a receipt with no items on purpose.
        $this->post(route('fees.credit.advance'), [
            'student_id' => $this->student->id,
            'amount' => 1000,
            'payment_mode' => 'Cash',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, FeePayment::sole()->items()->count());
        $this->clean();
    }

    public function test_the_collect_page_gives_each_head_its_due_date_for_the_allocator()
    {
        // The lump-sum allocator orders heads by this attribute; without it the order
        // falls back to how the groups happen to render (P0-2).
        $this->get(route('fees.collect', ['admission_no' => $this->student->admission_no]))
            ->assertOk()
            ->assertSee('data-due-date="' . \Carbon\Carbon::parse($this->tuition->feeMaster->due_date)->toDateString() . '"', false);
    }
}
