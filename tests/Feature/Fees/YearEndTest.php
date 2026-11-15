<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeMaster;
use App\Models\FeePayment;
use App\Models\FeeWriteOff;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use App\Services\Fees\CarryForwardService;
use App\Services\Fees\FeeLedger;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U6 (part 1): carry forward, session close, write-offs.
 */
class YearEndTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $old;
    private AcademicSession $next;
    private Student $student;
    private StudentFeeAllocation $tuition;
    private StudentFeeAllocation $lab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->old = $this->makeSession();
        $this->old->update(['name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $this->next = AcademicSession::create(['school_id' => 1, 'name' => '2027-28', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31', 'is_current' => false]);

        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 10000, 'Lab' => 2000], 'Term 1');
        FeeMaster::whereIn('id', collect($masters)->pluck('id'))->update(['session_id' => $this->old->id, 'due_date' => now()->subDays(30)->toDateString(), 'fine_amount' => 0]);
        $this->tuition = $this->allocate($this->student, $masters[0]);
        $this->lab = $this->allocate($this->student, $masters[1]);
    }

    private function pay(StudentFeeAllocation $a, float $amount)
    {
        return $this->post(route('fees.collect.store'), ['student_id' => $a->student_id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $a->id, 'amount' => $amount]]]);
    }

    private function carry(array $extra = [])
    {
        return $this->post(route('fees.carry-forward.run'), array_merge([
            'from_session_id' => $this->old->id, 'to_session_id' => $this->next->id, 'due_date' => '2027-05-01',
        ], $extra));
    }

    private function arrears(): ?StudentFeeAllocation
    {
        return StudentFeeAllocation::where('student_id', $this->student->id)->whereHas('feeMaster', fn ($m) => $m->where('is_arrears', true))->first();
    }

    private function clean(): void
    {
        $this->assertSame(0, app(FeeReconciler::class)->total(app(FeeReconciler::class)->run()), json_encode(app(FeeReconciler::class)->run()));
    }

    // ------------------------------------------------------------- carry forward

    public function test_preview_lists_who_would_be_carried_without_changing_anything()
    {
        $this->pay($this->tuition, 4000);

        $r = $this->get(route('fees.carry-forward', ['from_session_id' => $this->old->id, 'to_session_id' => $this->next->id]))->assertOk()->assertSee('would move');

        $this->assertEquals(8000, $r->viewData('plan')['total']); // 6000 + 2000
        $this->assertNull($this->arrears());
        $this->assertEquals(6000, $this->tuition->fresh()->balance);
    }

    public function test_carry_forward_moves_unpaid_fees_into_one_arrears_item()
    {
        $this->pay($this->tuition, 4000);

        $this->carry()->assertSessionHasNoErrors();

        $arrears = $this->arrears();
        $this->assertEquals(8000, (float) $arrears->final_amount);
        $this->assertEquals(8000, $arrears->balance);
        $this->assertEquals(8000, $arrears->gross_amount);
        $this->assertSame('unpaid', $arrears->status);
        $this->assertSame($this->next->id, (int) $arrears->feeMaster->session_id);
        $this->assertSame('2027-05-01', substr((string) $arrears->feeMaster->due_date, 0, 10));

        // Old items no longer owe; the part already paid stays paid.
        $this->assertEquals(0, $this->tuition->fresh()->balance);
        $this->assertEquals(4000, (float) $this->tuition->fresh()->final_amount);
        $this->assertSame('paid', $this->tuition->fresh()->status);
        $this->assertSame('carried', $this->lab->fresh()->status);
        $this->assertEquals(0, $this->lab->fresh()->balance);

        // The student owes exactly what they did, once.
        $owed = StudentFeeAllocation::where('student_id', $this->student->id)->get()->sum(fn ($a) => $a->balance);
        $this->assertEquals(8000, $owed);
        $this->assertDatabaseHas('fee_carry_forwards', ['student_id' => $this->student->id, 'amount' => 8000, 'new_allocation_id' => $arrears->id]);
        $this->clean();
    }

    public function test_carry_forward_is_recorded_in_the_ledger()
    {
        $this->carry();

        $this->assertSame(2, DB::table('fee_ledger_entries')->where('entry_type', 'carry_forward')->where('delta_final', '<', 0)->count());
        $this->assertSame(1, DB::table('fee_ledger_entries')->where('entry_type', 'carry_forward')->where('delta_final', '>', 0)->count());
        $this->assertEquals(12000, FeeLedger::sums($this->arrears()->id)['delta_final'] ?? 0);
        $this->clean();
    }

    public function test_running_it_twice_does_not_carry_the_same_money_twice()
    {
        $this->carry();
        $this->carry()->assertSessionHasErrors('from_session_id');

        $this->assertEquals(12000, (float) $this->arrears()->final_amount);
        $this->assertSame(1, DB::table('fee_carry_forwards')->count());
    }

    public function test_a_later_run_adds_what_became_unpaid_to_the_same_arrears_item()
    {
        $this->carry();
        // a new unpaid fee of the old session appears later
        [, $m2] = $this->makeFeeGroup(['Exam' => 500], 'Exam');
        FeeMaster::where('id', $m2[0]->id)->update(['session_id' => $this->old->id]);
        $this->allocate($this->student, $m2[0]);

        $this->carry()->assertSessionHasNoErrors();

        $this->assertSame(1, StudentFeeAllocation::whereHas('feeMaster', fn ($m) => $m->where('is_arrears', true))->count());
        $this->assertEquals(12500, (float) $this->arrears()->final_amount);
        $this->assertEquals(12500, (float) DB::table('fee_carry_forwards')->value('amount'));
    }

    public function test_arrears_can_be_collected_like_any_fee_and_show_on_the_due_list()
    {
        $this->carry();
        $arrears = $this->arrears();

        $this->get(route('fees.due'))->assertOk()->assertSee($this->student->first_name);
        $this->pay($arrears, 3000)->assertSessionHasNoErrors();

        $this->assertEquals(9000, $arrears->fresh()->balance);
        $this->clean();
    }

    public function test_students_who_left_are_not_carried_unless_asked()
    {
        $left = $this->makeStudent(['status' => 'transferred', 'first_name' => 'Gone']);
        [, $m] = $this->makeFeeGroup(['Bus' => 700], 'Bus');
        FeeMaster::where('id', $m[0]->id)->update(['session_id' => $this->old->id]);
        $this->allocate($left, $m[0]);

        $this->carry()->assertSessionHas('success', fn ($msg) => str_contains($msg, '1 student(s) who left were not carried'));
        $this->assertSame('unpaid', StudentFeeAllocation::where('student_id', $left->id)->value('status'));

        $this->carry(['include_left' => 1]);
        $this->assertSame('carried', StudentFeeAllocation::where('student_id', $left->id)->value('status'));
    }

    public function test_nothing_unpaid_is_reported()
    {
        $this->pay($this->tuition, 10000);
        $this->pay($this->lab, 2000);

        $this->carry()->assertSessionHasErrors('from_session_id');
    }

    public function test_cannot_carry_into_the_same_session()
    {
        $this->post(route('fees.carry-forward.run'), ['from_session_id' => $this->old->id, 'to_session_id' => $this->old->id, 'due_date' => '2027-05-01'])
            ->assertSessionHasErrors('to_session_id');
    }

    public function test_arrears_prices_cannot_be_revised()
    {
        $this->carry();
        $master = $this->arrears()->feeMaster;

        $this->post(route('fees.masters.revise', $master->id), ['amount' => 5, 'reason' => 'trying'])->assertSessionHasErrors('amount');
        $this->assertEquals(12000, (float) $this->arrears()->final_amount);
    }

    public function test_statement_shows_carried_amounts_and_balances_still_add_up()
    {
        $this->pay($this->tuition, 4000);
        $this->carry();

        $r = $this->get(route('fees.statement', $this->student->id))->assertOk()->assertSee('Carried / written off');
        $this->assertEquals(8000, $r->viewData('totals')['cleared']);
        $this->assertEquals(8000, $r->viewData('totals')['balance']);
    }

    // ------------------------------------------------------------- session close

    public function test_a_closed_session_takes_no_more_fee_activity()
    {
        $this->carry(['lock_from' => 1]);
        $this->assertNotNull($this->old->fresh()->fees_locked_at);

        // an item of the closed session that still owes (added behind the carry forward)
        [, $m] = $this->makeFeeGroup(['Late' => 900], 'Late');
        FeeMaster::where('id', $m[0]->id)->update(['session_id' => $this->old->id]);
        $item = $this->allocate($this->student, $m[0]);

        $this->pay($item, 100)->assertSessionHasErrors('fees');
        $this->assertSame(0, FeePayment::count());

        $this->post(route('fees.masters.revise', $m[0]->id), ['amount' => 1000, 'reason' => 'late hike'])->assertSessionHasErrors('amount');

        $group = FeeGroup::whereHas('feeTypes.feeMasters', fn ($q) => $q->where('id', $m[0]->id))->first();
        $other = $this->makeStudent();
        $this->post(route('fees.assign.store'), ['fee_group_id' => $group->id, 'student_ids' => [$other->id]])->assertSessionHasErrors('fee_group_id');
    }

    public function test_closing_and_reopening_a_session()
    {
        $this->post(route('fees.sessions.lock', $this->old->id))->assertSessionHas('success');
        $this->assertTrue(AcademicSession::feesLocked($this->old->id));

        $this->post(route('fees.sessions.unlock', $this->old->id))->assertSessionHas('success');
        $this->assertFalse(AcademicSession::feesLocked($this->old->id));
    }

    public function test_only_an_admin_can_reopen_a_closed_session()
    {
        $this->post(route('fees.sessions.lock', $this->old->id));
        $this->actingAsRole('ACCOUNTANT');

        $this->post(route('fees.sessions.unlock', $this->old->id))->assertForbidden();
        $this->assertTrue(AcademicSession::feesLocked($this->old->id));
    }

    public function test_a_cashier_cannot_carry_forward()
    {
        $this->actingAsRole('CASHIER');
        $this->carry()->assertForbidden();
        $this->get(route('fees.carry-forward'))->assertOk();
    }

    // ------------------------------------------------------------- write-offs

    private function writeOff(array $extra = [])
    {
        return $this->post(route('fees.write-offs.store'), array_merge([
            'student_id' => $this->student->id, 'reason_code' => 'leaver', 'note' => 'Moved abroad, no forwarding address',
        ], $extra));
    }

    public function test_an_admin_writes_off_directly_and_it_is_registered()
    {
        $this->pay($this->tuition, 4000);
        $this->tuition->feeMaster->update(['due_date' => now()->subDays(10)->toDateString(), 'fine_amount' => 300]);

        $this->writeOff()->assertSessionHasNoErrors();

        $w = FeeWriteOff::sole();
        $this->assertSame('approved', $w->status);
        $this->assertEquals(8000, (float) $w->amount);
        $this->assertEquals(300 + 0, (float) $w->fine_amount); // fine on the tuition item
        $this->assertSame('written_off', $this->lab->fresh()->status);
        $this->assertSame('paid', $this->tuition->fresh()->status);
        $this->assertEquals(0, StudentFeeAllocation::where('student_id', $this->student->id)->get()->sum(fn ($a) => $a->balance));
        $this->assertSame(2, DB::table('fee_ledger_entries')->where('entry_type', 'write_off')->count());
        $this->clean();
    }

    public function test_a_non_approver_only_files_a_request_and_nothing_changes()
    {
        $this->actingAsRole('ACCOUNTANT');

        $this->writeOff()->assertSessionHas('success', fn ($m) => str_contains($m, 'sent for approval'));

        $this->assertSame('pending', FeeWriteOff::sole()->status);
        $this->assertEquals(10000, $this->tuition->fresh()->balance);
        $this->assertSame(0, DB::table('fee_ledger_entries')->where('entry_type', 'write_off')->count());
    }

    public function test_another_approver_accepts_the_request_but_not_the_one_who_filed_it()
    {
        $maker = $this->actingAsRole('ACCOUNTANT');
        $this->writeOff();
        $id = FeeWriteOff::sole()->id;

        $this->actingAsAdmin();
        $this->post(route('fees.write-offs.approve', $id), ['decision_note' => 'Checked with the principal'])->assertSessionHasNoErrors();

        $w = FeeWriteOff::find($id);
        $this->assertSame('approved', $w->status);
        $this->assertEquals(12000, (float) $w->amount);
        $this->assertSame('written_off', $this->tuition->fresh()->status);
        $this->assertNotEquals($maker->id, $w->decided_by);
        $this->clean();
    }

    public function test_an_approver_cannot_approve_their_own_request()
    {
        $admin = $this->actingAsAdmin();
        $w = FeeWriteOff::create([
            'student_id' => $this->student->id, 'status' => 'pending', 'reason_code' => 'bad_debt', 'allocation_ids' => [$this->tuition->id],
            'requested_by' => $admin->id,
        ]);

        $this->post(route('fees.write-offs.approve', $w->id))->assertSessionHasErrors('writeoff');
        $this->assertSame('pending', $w->fresh()->status);
        $this->assertEquals(10000, $this->tuition->fresh()->balance);
    }

    public function test_an_accountant_cannot_approve()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->writeOff();
        $id = FeeWriteOff::sole()->id;

        $this->post(route('fees.write-offs.approve', $id))->assertForbidden();
        $this->post(route('fees.write-offs.reject', $id), ['decision_note' => 'no'])->assertForbidden();
    }

    public function test_rejecting_needs_a_reason_and_changes_nothing()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->writeOff();
        $id = FeeWriteOff::sole()->id;
        $this->actingAsAdmin();

        $this->post(route('fees.write-offs.reject', $id), ['decision_note' => ''])->assertSessionHasErrors('decision_note');
        $this->post(route('fees.write-offs.reject', $id), ['decision_note' => 'Parent has promised to pay'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', FeeWriteOff::find($id)->status);
        $this->assertEquals(10000, $this->tuition->fresh()->balance);
    }

    public function test_a_request_is_refused_if_the_fee_was_paid_in_the_meantime()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->writeOff(['allocation_ids' => [$this->lab->id]]);
        $id = FeeWriteOff::sole()->id;

        $this->actingAsAdmin();
        $this->pay($this->lab, 2000);
        $this->post(route('fees.write-offs.approve', $id))->assertSessionHasErrors('writeoff');

        $this->assertSame('pending', FeeWriteOff::find($id)->status);
        $this->assertSame('paid', $this->lab->fresh()->status);
    }

    public function test_only_the_chosen_items_are_written_off()
    {
        $this->writeOff(['allocation_ids' => [$this->lab->id]])->assertSessionHasNoErrors();

        $this->assertSame('written_off', $this->lab->fresh()->status);
        $this->assertSame('unpaid', $this->tuition->fresh()->status);
        $this->assertEquals(10000, $this->tuition->fresh()->balance);
    }

    public function test_reason_is_required_and_other_needs_a_note()
    {
        $this->writeOff(['reason_code' => ''])->assertSessionHasErrors('reason_code');
        $this->writeOff(['reason_code' => 'other', 'note' => ''])->assertSessionHasErrors('note');
        $this->assertSame(0, FeeWriteOff::count());
    }

    public function test_nothing_to_write_off_is_reported()
    {
        $this->pay($this->tuition, 10000);
        $this->pay($this->lab, 2000);

        $this->writeOff()->assertSessionHasErrors('allocation_ids');
    }

    public function test_write_off_page_lists_leavers_who_still_owe_and_the_register()
    {
        $left = $this->makeStudent(['status' => 'transferred', 'first_name' => 'Leaver']);
        [, $m] = $this->makeFeeGroup(['Bus' => 700], 'Bus');
        $this->allocate($left, $m[0]);

        $this->get(route('fees.write-offs'))->assertOk()->assertSee('Students who left and still owe')->assertSee('Leaver');
        $this->get(route('fees.write-offs', ['admission_no' => $left->admission_no]))->assertOk()->assertSee('700.00')->assertSee('Write off');

        $this->post(route('fees.write-offs.store'), ['student_id' => $left->id, 'reason_code' => 'leaver', 'note' => 'left school'])->assertSessionHasNoErrors();
        $this->get(route('fees.write-offs'))->assertOk()->assertSee('writeoff-register', false)->assertSee('Student left the school');
    }

    public function test_a_written_off_item_cannot_be_paid_again()
    {
        $this->writeOff();

        $this->pay($this->tuition, 100)->assertSessionHasErrors('fees');
    }
}
