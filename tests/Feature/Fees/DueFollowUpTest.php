<?php

namespace Tests\Feature\Fees;

use App\Models\FeeDueSlip;
use App\Models\FeePayment;
use App\Models\Student;
use App\Services\Fees\DueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U4: ageing, left students, reminders, statement, due slips, receipt copies.
 */
class DueFollowUpTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
    }

    /** A student with one fee due $daysAgo days ago (negative = in the future). */
    private function owing(string $name, float $amount, int $daysAgo, array $student = []): array
    {
        $st = $this->makeStudent(array_merge(['first_name' => $name], $student));
        [, $masters] = $this->makeFeeGroup(['Tuition' => $amount], 'Grp' . ++$this->n);
        $masters[0]->update(['due_date' => now()->subDays($daysAgo)->toDateString(), 'fine_amount' => 0]);

        return [$st, $this->allocate($st, $masters[0])];
    }

    // ------------------------------------------------------------- ageing

    public function test_buckets()
    {
        $this->assertSame('current', DueService::bucketFor(null));
        $this->assertSame('current', DueService::bucketFor(now()->toDateString()));
        $this->assertSame('d30', DueService::bucketFor(now()->subDay()->toDateString()));
        $this->assertSame('d30', DueService::bucketFor(now()->subDays(30)->toDateString()));
        $this->assertSame('d60', DueService::bucketFor(now()->subDays(31)->toDateString()));
        $this->assertSame('d90', DueService::bucketFor(now()->subDays(90)->toDateString()));
        $this->assertSame('d90p', DueService::bucketFor(now()->subDays(91)->toDateString()));
    }

    public function test_due_list_ageing_summary_and_bucket_filter()
    {
        $this->owing('Early', 1000, -5);
        $this->owing('Mid', 2000, 10);
        $this->owing('Old', 4000, 120);

        $r = $this->get(route('fees.due'))->assertOk();
        $ageing = $r->viewData('ageing');
        $this->assertEquals(1000, $ageing['current']);
        $this->assertEquals(2000, $ageing['d30']);
        $this->assertEquals(4000, $ageing['d90p']);

        $this->get(route('fees.due', ['ageing' => 'd90p']))->assertOk()->assertSee('Old')->assertDontSee('Mid')->assertDontSee('Early');
    }

    public function test_students_who_left_are_hidden_but_counted_and_can_be_shown()
    {
        $this->owing('Stays', 1000, 5);
        $this->owing('Gone', 1000, 5, ['status' => 'transferred']);

        $r = $this->get(route('fees.due'))->assertOk()->assertSee('Stays')->assertDontSee('Gone');
        $this->assertSame(1, $r->viewData('leftCount'));

        $this->get(route('fees.due', ['include_left' => 1]))->assertSee('Gone')->assertSee('Left ·');
    }

    public function test_due_list_is_paged_and_searchable()
    {
        foreach (range(1, 27) as $i) {
            $this->owing(sprintf('Pupil%02d', $i), 100, 5);
        }

        $r = $this->get(route('fees.due'))->assertOk();
        $this->assertSame(25, $r->viewData('dueStudents')->count());
        $this->assertSame(27, $r->viewData('dueStudents')->total());

        $this->get(route('fees.due', ['search' => 'Pupil27']))->assertSee('Pupil27')->assertDontSee('Pupil01');
    }

    // ------------------------------------------------------------- reminders

    public function test_reminders_are_queued_not_sent_and_not_twice_a_day()
    {
        [$a] = $this->owing('Asha', 1500, 5);
        [$noPhone] = $this->owing('Nophone', 1500, 5);
        $noPhone->guardian->update(['father_phone' => null, 'mother_phone' => null]);
        $paid = $this->makeStudent(['first_name' => 'Paid']);

        $this->post(route('fees.reminders'), ['student_ids' => [$a->id, $noPhone->id, $paid->id]])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 reminder(s) queued') && str_contains($m, 'nothing has been sent'));

        $this->assertDatabaseCount('fee_reminders', 1);
        $this->assertDatabaseHas('fee_reminders', ['student_id' => $a->id, 'status' => 'queued', 'amount_due' => 1500]);
        $this->assertDatabaseMissing('fee_reminders', ['status' => 'sent']);

        $this->post(route('fees.reminders'), ['student_ids' => [$a->id]])->assertSessionHas('success', fn ($m) => str_contains($m, 'already queued today'));
        $this->assertDatabaseCount('fee_reminders', 1);
    }

    public function test_reminder_needs_a_student_and_a_cashier_cannot_queue()
    {
        $this->post(route('fees.reminders'), ['student_ids' => []])->assertSessionHasErrors('student_ids');

        $this->actingAsRole('CASHIER');
        $this->post(route('fees.reminders'), ['student_ids' => [1]])->assertForbidden();
    }

    // ------------------------------------------------------------- statement

    public function test_statement_adds_up_and_matches_collect_screen()
    {
        [$st, $alloc] = $this->owing('Stmt', 10000, 20);
        $this->post(route('fees.collect.store'), ['student_id' => $st->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $alloc->id, 'amount' => 4000]], 'fine_waiver_reason' => 'later']);
        $paymentId = FeePayment::first()->id;

        $r = $this->get(route('fees.statement', $st->id))->assertOk()->assertSee('Statement of fee account')->assertSee(FeePayment::first()->invoice_no);
        $this->assertEquals(6000, $r->viewData('totals')['balance']);
        $this->assertEquals(4000, $r->viewData('totals')['paid']);

        $this->post(route('fees.revert-payment', $paymentId), ['revert_reason' => 'duplicate']);
        $r = $this->get(route('fees.statement', $st->id))->assertOk()->assertSee('Reverted');
        $this->assertEquals(10000, $r->viewData('totals')['balance']);
    }

    // ------------------------------------------------------------- due slips

    public function test_slip_lines_split_arrears_and_current()
    {
        $this->owing('Slip', 1000, 45);                      // due 45 days ago: arrears for this month
        [$st] = $this->owing('Slip2', 600, 0);               // due today: current
        $svc = app(DueService::class);

        $a = \App\Models\StudentFeeAllocation::with('feeMaster.feeType')->where('student_id', $st->id)->get();
        $slip = $svc->slipLines($a, now()->startOfMonth(), 'both');
        $this->assertEquals(600, $slip['current']);
        $this->assertEquals(0, $slip['previous']);

        $old = \App\Models\StudentFeeAllocation::with('feeMaster.feeType')->get()->filter(fn ($x) => $x->feeMaster->due_date < now()->startOfMonth()->toDateString());
        if ($old->isNotEmpty()) {
            $this->assertEquals(1000, $svc->slipLines($old, now()->startOfMonth(), 'both')['previous']);
            $this->assertEquals(0, $svc->slipLines($old, now()->startOfMonth(), 'current')['total']);
        }
    }

    public function test_generate_saves_real_slips_and_reprints_them()
    {
        [$st] = $this->owing('Slipy', 2500, 3);
        $month = now()->format('Y-m');
        // Make sure it is billed in the chosen month whatever day the test runs.
        \App\Models\FeeMaster::query()->update(['due_date' => now()->startOfMonth()->toDateString()]);

        $this->get(route('fees.due-slips', ['month' => $month]))->assertOk()->assertSee('Slipy')->assertSee('2,500.00')->assertDontSee('Class 10 - Section A');

        $resp = $this->post(route('fees.due-slips.generate'), ['month' => $month, 'basis' => 'both', 'pay_by' => now()->addDays(10)->toDateString()]);
        $slip = FeeDueSlip::sole();
        $resp->assertRedirect(route('fees.due-slips.print', ['ids' => (string) $slip->id]));
        $this->assertEquals(2500, (float) $slip->total_due);
        $this->assertEquals($st->id, $slip->student_id);
        $this->assertCount(1, $slip->lines());

        $this->get(route('fees.due-slips.print', ['ids' => $slip->id]))->assertOk()->assertSee($slip->slip_code)->assertSee('2,500.00');
        $this->get(route('fees.due-slips-history'))->assertOk()->assertSee($slip->slip_code)->assertSee('Reprint');

        // Money paid later does not change the stored slip; generating again refreshes the same slip.
        $alloc = \App\Models\StudentFeeAllocation::first();
        $this->post(route('fees.collect.store'), ['student_id' => $st->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $alloc->id, 'amount' => 1000]], 'fine_waiver_reason' => 'later']);
        $this->assertEquals(2500, (float) FeeDueSlip::sole()->total_due);

        $this->post(route('fees.due-slips.generate'), ['month' => $month, 'basis' => 'both', 'pay_by' => now()->addDays(10)->toDateString()]);
        $this->assertSame(1, FeeDueSlip::count());
        $this->assertEquals(1500, (float) FeeDueSlip::sole()->total_due);
    }

    public function test_generate_with_nothing_due_says_so()
    {
        $this->post(route('fees.due-slips.generate'), ['month' => now()->format('Y-m'), 'basis' => 'both', 'pay_by' => now()->addDay()->toDateString()])
            ->assertSessionHas('error');
        $this->assertSame(0, FeeDueSlip::count());
    }

    public function test_unknown_slip_ids_are_not_found()
    {
        $this->get(route('fees.due-slips.print', ['ids' => '99999']))->assertNotFound();
    }

    // ------------------------------------------------------------- receipt copies

    public function test_first_open_is_original_later_opens_are_duplicates_with_balance_after()
    {
        [$st, $alloc] = $this->owing('Rcpt', 10000, -10);
        $this->post(route('fees.collect.store'), ['student_id' => $st->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $alloc->id, 'amount' => 3000]]]);
        $p = FeePayment::first();

        $this->get(route('fees.receipt', $p->id))->assertOk()->assertDontSee('DUPLICATE COPY')->assertSee('balance-after', false)->assertSee('7,000.00');
        $this->get(route('fees.receipt', $p->id))->assertOk()->assertSee('DUPLICATE COPY');
        $this->assertSame(2, (int) DB::table('fee_payments')->where('id', $p->id)->value('print_count'));

        // A later payment does not change what was left right after the first one.
        $this->post(route('fees.collect.store'), ['student_id' => $st->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $alloc->id, 'amount' => 2000]]]);
        $this->get(route('fees.receipt', $p->id))->assertSee('7,000.00');
    }
}
