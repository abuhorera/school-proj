<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\FeeAmountRevision;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeMaster;
use App\Models\FeePayment;
use App\Models\StudentFeeAllocation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U1: class-wise prices, sessions, reusable heads, safe
 * assignment, removal and price revision.
 */
class FeeStructureTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private $class5;
    private $class6;
    private $secA;
    private $secC;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->makeSession();
        [$this->class5, $this->secA] = $this->makeClassWithSection('Class 5', 'A');
        [$this->class6, $this->secC] = $this->makeClassWithSection('Class 6', 'C');
    }

    private function createGroup(array $rows, string $name = 'Tuition', array $extra = [])
    {
        return $this->post(route('fees.groups.store'), array_merge(['name' => $name, 'fees' => $rows], $extra));
    }

    private function row(string $head, float $amount, $classId = null, ?string $due = null): array
    {
        return ['fee_type_name' => $head, 'amount' => $amount, 'class_id' => $classId, 'due_date' => $due ?? now()->addMonth()->toDateString(), 'fine_amount' => 0];
    }

    /** Group: Tuition 1000 for all, 1500 for Class 6; Lab 300 for Class 5 only. */
    private function standardGroup(): FeeGroup
    {
        $this->createGroup([
            $this->row('Tuition', 1000),
            $this->row('Tuition', 1500, $this->class6->id),
            $this->row('Lab', 300, $this->class5->id),
        ])->assertSessionHasNoErrors();

        return FeeGroup::with('feeTypes.feeMasters')->latest('id')->first();
    }

    // ---------------------------------------------------------- structure

    public function test_group_with_class_prices_and_shared_heads()
    {
        $group = $this->standardGroup();

        $this->assertCount(2, $group->feeTypes);
        $this->assertCount(3, $group->feeTypes->flatMap->feeMasters);
        $this->assertEquals(AcademicSession::currentId(), $group->session_id);
        $this->assertSame([1000.0, 1500.0], $group->student_total_range); // other classes 1000, Class 5 1300, Class 6 1500

        $this->createGroup([$this->row('tuition ', 900)], 'Evening batch')->assertSessionHasNoErrors();
        $this->assertSame(2, FeeHead::count()); // "Tuition" reused, plus "Lab"
    }

    public function test_two_prices_for_the_same_head_and_class_are_rejected()
    {
        $this->createGroup([$this->row('Tuition', 1000), $this->row('Tuition', 1200)])->assertSessionHasErrors('fees');
        $this->createGroup([$this->row('Bus', 500, $this->class5->id), $this->row('Bus', 600, $this->class5->id)])->assertSessionHasErrors('fees');

        $this->assertSame(0, FeeGroup::count());
    }

    public function test_rows_need_name_amount_and_due_date()
    {
        $this->createGroup([['fee_type_name' => 'Tuition', 'amount' => 1000]])->assertSessionHasErrors('fees');
        $this->createGroup([['fee_type_name' => '', 'amount' => 1000, 'due_date' => '2026-12-01']])->assertSessionHasErrors('fees');
        $this->createGroup([['fee_type_name' => 'X', 'amount' => -5, 'due_date' => '2026-12-01']])->assertSessionHasErrors('fees');
    }

    // ---------------------------------------------------------- assignment

    public function test_each_student_gets_the_price_for_their_class()
    {
        $group = $this->standardGroup();
        $s5 = $this->makeStudent([], $this->class5, $this->secA);
        $s6 = $this->makeStudent([], $this->class6, $this->secC);

        $this->post(route('fees.groups.assign', $group->id), ['student_ids' => [$s5->id, $s6->id]])->assertSessionHas('success');

        $this->assertEqualsCanonicalizing([1000.0, 300.0], StudentFeeAllocation::where('student_id', $s5->id)->pluck('final_amount')->map(fn ($v) => (float) $v)->all());
        $this->assertEqualsCanonicalizing([1500.0], StudentFeeAllocation::where('student_id', $s6->id)->pluck('final_amount')->map(fn ($v) => (float) $v)->all());
    }

    public function test_preview_reports_without_writing_and_matches_the_assignment()
    {
        $group = $this->standardGroup();
        $s5 = $this->makeStudent([], $this->class5, $this->secA);
        $s6 = $this->makeStudent([], $this->class6, $this->secC);

        $preview = $this->getJson(route('fees.groups.assign-preview', ['id' => $group->id, 'student_ids' => [$s5->id, $s6->id]]))->assertOk()->json();
        $this->assertSame(0, StudentFeeAllocation::count());
        $this->assertSame(3, $preview['created']);
        $this->assertEquals(2800, $preview['amount']);
        $this->assertSame(1, $preview['no_price']); // Lab has no price for Class 6

        $this->post(route('fees.groups.assign', $group->id), ['student_ids' => [$s5->id, $s6->id]]);
        $this->assertSame(3, StudentFeeAllocation::count());

        $again = $this->getJson(route('fees.groups.assign-preview', ['id' => $group->id, 'student_ids' => [$s5->id, $s6->id]]))->json();
        $this->assertSame(0, $again['created']);
        $this->assertSame(3, $again['already']);
    }

    public function test_skip_past_due_for_mid_year_joiners()
    {
        $this->createGroup([
            $this->row('Term 1', 1000, null, now()->subMonth()->toDateString()),
            $this->row('Term 2', 1000, null, now()->addMonth()->toDateString()),
        ]);
        $group = FeeGroup::latest('id')->first();
        $s = $this->makeStudent([], $this->class5, $this->secA);

        $this->post(route('fees.groups.assign', $group->id), ['student_ids' => [$s->id], 'skip_past_due' => 1]);

        $this->assertSame(1, StudentFeeAllocation::where('student_id', $s->id)->count());
        $this->assertSame('Term 2', StudentFeeAllocation::where('student_id', $s->id)->first()->feeMaster->feeType->name);
    }

    public function test_assigning_by_class_only_reaches_that_class_and_never_duplicates()
    {
        $group = $this->standardGroup();
        $s5 = $this->makeStudent([], $this->class5, $this->secA);
        $s6 = $this->makeStudent([], $this->class6, $this->secC);

        $this->post(route('fees.groups.assign', $group->id), ['class_id' => $this->class5->id]);
        $this->post(route('fees.groups.assign', $group->id), ['class_id' => $this->class5->id]);

        $this->assertSame(2, StudentFeeAllocation::where('student_id', $s5->id)->count());
        $this->assertSame(0, StudentFeeAllocation::where('student_id', $s6->id)->count());
    }

    public function test_database_refuses_duplicate_fee_items()
    {
        $group = $this->standardGroup();
        $s = $this->makeStudent([], $this->class5, $this->secA);
        $master = $group->feeTypes->flatMap->feeMasters->first();
        $this->allocate($s, $master);

        $this->expectException(QueryException::class);
        $this->allocate($s, $master);
    }

    public function test_assign_fees_page_assigns_with_class_prices()
    {
        $group = $this->standardGroup();
        $s6 = $this->makeStudent([], $this->class6, $this->secC);

        $this->get(route('fees.assign', ['fee_group_id' => $group->id]))->assertOk()->assertSee('₹1,000–1,500');
        $this->post(route('fees.assign.store'), ['fee_group_id' => $group->id, 'student_ids' => [$s6->id]])->assertSessionHas('success');

        $this->assertEquals(1500, (float) StudentFeeAllocation::sole()->final_amount);
    }

    // ------------------------------------------------- editing assigned groups

    private function assignedGroup(): array
    {
        $group = $this->standardGroup();
        $s5 = $this->makeStudent([], $this->class5, $this->secA);
        $this->post(route('fees.groups.assign', $group->id), ['student_ids' => [$s5->id]]);
        $data = $this->getJson(route('fees.groups.data', $group->id))->json('group');

        return [$group, $s5, collect($data['fee_heads'])];
    }

    private function rowsFrom($rows, array $changes = []): array
    {
        return $rows->map(fn ($r) => array_merge([
            'fee_master_id' => $r['fee_master_id'], 'fee_type_name' => $r['name'], 'class_id' => $r['class_id'],
            'amount' => $r['amount'], 'due_date' => substr($r['due_date'], 0, 10), 'fine_amount' => $r['fine_amount'],
        ], $changes[$r['fee_master_id']] ?? []))->values()->all();
    }

    public function test_assigned_prices_are_locked_but_names_dates_and_new_rows_are_allowed()
    {
        [$group, , $rows] = $this->assignedGroup();
        $tuitionAll = $rows->first(fn ($r) => $r['name'] === 'Tuition' && $r['class_id'] === null);

        // amount change on an assigned price → refused
        $this->post(route('fees.groups.update', $group->id), ['name' => 'Tuition', 'fees' => $this->rowsFrom($rows, [$tuitionAll['fee_master_id'] => ['amount' => 1100]])])
            ->assertSessionHasErrors('fees');

        // new due date + extra row → fine
        $newDue = now()->addMonths(2)->toDateString();
        $payload = $this->rowsFrom($rows, [$tuitionAll['fee_master_id'] => ['due_date' => $newDue]]);
        $payload[] = $this->row('Library', 200);
        $this->post(route('fees.groups.update', $group->id), ['name' => 'Tuition 2026', 'fees' => $payload])->assertSessionHasNoErrors();

        $this->assertSame($newDue, substr(FeeMaster::find($tuitionAll['fee_master_id'])->due_date, 0, 10));
        $this->assertSame(4, $group->fresh()->masters()->count());
        $this->assertSame('Tuition 2026', $group->fresh()->name);
    }

    public function test_assigned_rows_cannot_be_removed_but_unassigned_ones_can()
    {
        [$group, , $rows] = $this->assignedGroup();
        $class6Row = $rows->first(fn ($r) => (int) $r['class_id'] === (int) $this->class6->id); // not assigned (student is Class 5)
        $assignedRow = $rows->first(fn ($r) => $r['name'] === 'Lab');

        $withoutAssigned = $this->rowsFrom($rows->reject(fn ($r) => $r['fee_master_id'] === $assignedRow['fee_master_id']));
        $this->post(route('fees.groups.update', $group->id), ['name' => 'Tuition', 'fees' => $withoutAssigned])->assertSessionHasErrors('fees');

        $withoutClass6 = $this->rowsFrom($rows->reject(fn ($r) => $r['fee_master_id'] === $class6Row['fee_master_id']));
        $this->post(route('fees.groups.update', $group->id), ['name' => 'Tuition', 'fees' => $withoutClass6])->assertSessionHasNoErrors();
        $this->assertNull(FeeMaster::find($class6Row['fee_master_id']));
    }

    public function test_session_of_an_assigned_group_cannot_change()
    {
        [$group, , $rows] = $this->assignedGroup();
        $other = AcademicSession::create(['school_id' => 1, 'name' => '2027-28', 'is_current' => false]);

        $this->post(route('fees.groups.update', $group->id), ['name' => 'Tuition', 'session_id' => $other->id, 'fees' => $this->rowsFrom($rows)])
            ->assertSessionHasErrors('session_id');
    }

    // ------------------------------------------------------------ revise price

    public function test_revise_price_updates_who_still_owes_and_logs_it()
    {
        $this->createGroup([$this->row('Tuition', 1000)]);
        $master = FeeMaster::sole();
        $unpaid = $this->allocate($this->makeStudent(), $master);
        $discounted = $this->allocate($this->makeStudent(), $master, 100);
        $overpaid = $this->allocate($this->makeStudent(), $master);
        $overpaid->update(['paid_amount' => 900, 'status' => 'partial']);

        $this->post(route('fees.masters.revise', $master->id), ['amount' => 800, 'reason' => 'Board decision'])->assertSessionHas('success');

        $this->assertEquals(800, (float) $unpaid->fresh()->final_amount);
        $this->assertEquals(700, (float) $discounted->fresh()->final_amount);
        $this->assertEquals(1000, (float) $overpaid->fresh()->final_amount); // left alone, reported
        $this->assertEquals(800, (float) $master->fresh()->amount);

        $rev = FeeAmountRevision::sole();
        $this->assertSame([2, 1], [$rev->applied_count, $rev->skipped_count]);
        $this->assertSame('Board decision', $rev->reason);
    }

    public function test_revise_price_needs_a_reason_and_a_different_amount()
    {
        $this->createGroup([$this->row('Tuition', 1000)]);
        $master = FeeMaster::sole();

        $this->post(route('fees.masters.revise', $master->id), ['amount' => 800])->assertSessionHasErrors('reason');
        $this->post(route('fees.masters.revise', $master->id), ['amount' => 1000, 'reason' => 'Same'])->assertSessionHasErrors('amount');
        $this->assertSame(0, FeeAmountRevision::count());
    }

    // -------------------------------------------------------- remove fee item

    public function test_remove_unpaid_fee_item_with_reason()
    {
        $this->createGroup([$this->row('Bus', 500)]);
        $item = $this->allocate($this->makeStudent(), FeeMaster::sole());

        $this->post(route('fees.items.remove', $item->id), ['reason' => 'Does not use the bus'])->assertSessionHas('success');

        $this->assertNull($item->fresh());
        $log = AuditLog::where('auditable_type', StudentFeeAllocation::class)->where('auditable_id', $item->id)->where('event', 'deleted')->sole();
        $this->assertSame('Does not use the bus', $log->new_values['removal_reason']);
    }

    public function test_cannot_remove_a_fee_with_payments_or_receipt_history()
    {
        $this->createGroup([$this->row('Bus', 500)]);
        $student = $this->makeStudent();
        $item = $this->allocate($student, FeeMaster::sole());
        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'fees' => [['item_id' => $item->id, 'amount' => 100]]]);

        $this->post(route('fees.items.remove', $item->id), ['reason' => 'Mistake'])->assertSessionHasErrors('reason');

        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'duplicate']);
        $this->post(route('fees.items.remove', $item->id), ['reason' => 'Mistake'])->assertSessionHasErrors('reason'); // reverted receipt still references it
        $this->post(route('fees.items.remove', $item->id), [])->assertSessionHasErrors('reason');

        $this->assertNotNull($item->fresh());
    }

    public function test_cashier_cannot_change_structure()
    {
        $this->createGroup([$this->row('Bus', 500)]);
        $master = FeeMaster::sole();
        $item = $this->allocate($this->makeStudent(), $master);

        $this->actingAsRole('CASHIER');
        $this->post(route('fees.items.remove', $item->id), ['reason' => 'x x x'])->assertForbidden();
        $this->post(route('fees.masters.revise', $master->id), ['amount' => 1, 'reason' => 'x x x'])->assertForbidden();
        $this->post(route('fees.groups.copy-session', $master->feeType->fee_group_id), ['session_id' => 1])->assertForbidden();
    }

    // ------------------------------------------------------------- sessions

    public function test_copy_to_session_moves_due_dates_and_renames()
    {
        $current = AcademicSession::find(AcademicSession::currentId());
        $current->update(['name' => '2026-27', 'start_date' => '2026-04-01']);
        $next = AcademicSession::create(['school_id' => 1, 'name' => '2027-28', 'start_date' => '2027-04-01', 'is_current' => false]);
        $this->createGroup([$this->row('Tuition', 1000, null, '2026-06-15'), $this->row('Tuition', 1500, $this->class6->id, '2026-06-15')], 'Tuition 2026-27');
        $group = FeeGroup::sole();

        $this->post(route('fees.groups.copy-session', $group->id), ['session_id' => $next->id])->assertSessionHas('success');

        $copy = FeeGroup::where('session_id', $next->id)->with('feeTypes.feeMasters')->sole();
        $this->assertSame('Tuition 2027-28', $copy->name);
        $this->assertSame(['2027-06-15'], $copy->feeTypes->flatMap->feeMasters->pluck('due_date')->map(fn ($d) => substr($d, 0, 10))->unique()->values()->all());
        $this->assertEqualsCanonicalizing([1000.0, 1500.0], $copy->feeTypes->flatMap->feeMasters->pluck('amount')->map(fn ($v) => (float) $v)->all());
        $this->assertSame($next->id, (int) $copy->feeTypes->flatMap->feeMasters->first()->session_id);

        $this->post(route('fees.groups.copy-session', $group->id), ['session_id' => $current->id])->assertSessionHas('error');
    }

    public function test_session_filters()
    {
        $next = AcademicSession::create(['school_id' => 1, 'name' => '2030-31', 'is_current' => false]);
        $this->createGroup([$this->row('Tuition', 1000)], 'Now Group');
        $this->createGroup([$this->row('Tuition', 2000)], 'Later Group', ['session_id' => $next->id]);
        $student = $this->makeStudent(['first_name' => 'Zara']);
        foreach (FeeMaster::all() as $m) {
            $this->allocate($student, $m);
        }

        $this->get(route('fees.groups'))->assertSee('group-name-cell">Now Group', false)->assertDontSee('group-name-cell">Later Group', false);
        $this->get(route('fees.groups', ['session_id' => $next->id]))->assertSee('Later Group')->assertDontSee('Now Group');
        $this->get(route('fees.groups', ['session_id' => 'all']))->assertSee('Now Group')->assertSee('Later Group');

        $all = $this->get(route('fees.collect', ['admission_no' => $student->admission_no]))->viewData('balanceDue');
        $this->assertEquals(3000, $all);
        $mine = $this->get(route('fees.collect', ['admission_no' => $student->admission_no, 'fees_scope' => 'session']))->viewData('balanceDue');
        $this->assertEquals(1000, $mine);

        $due = $this->get(route('fees.due', ['session_id' => $next->id]))->viewData('dueStudents')->first();
        $this->assertEquals(2000, $due->feeAllocations->sum(fn ($a) => $a->balance));
    }

    public function test_warning_when_several_sessions_are_marked_current()
    {
        // academic_sessions_one_current_unique now forbids a second current session, which is
        // the point of it — but this screen's warning still has to work on a database that
        // already got into that state, so the index is dropped to recreate it.
        \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS academic_sessions_one_current_unique');
        AcademicSession::create(['school_id' => 1, 'name' => 'Duplicate current', 'is_current' => true]);

        $this->get(route('fees.groups'))->assertOk()->assertSee('2 sessions are marked as current');
    }

    public function test_success_message_is_shown_once()
    {
        $html = $this->followingRedirects()->post(route('fees.groups.store'), ['name' => 'Once', 'fees' => [$this->row('Tuition', 100)]])->getContent();

        $this->assertSame(1, substr_count($html, "Fee Group &#039;Once&#039; created"));
    }

    // ------------------------------------------------------------ fee heads

    public function test_fee_heads_can_be_added_once()
    {
        $this->post(route('fees.heads.store'), ['name' => 'Activity Fee', 'code' => 'act'])->assertSessionHas('success');
        $this->post(route('fees.heads.store'), ['name' => 'activity fee'])->assertSessionHasErrors('name');

        $this->assertSame('ACT', FeeHead::sole()->code);
        $this->get(route('fees.types'))->assertOk()->assertSee('Activity Fee')->assertSee('Not used yet');
    }
}
