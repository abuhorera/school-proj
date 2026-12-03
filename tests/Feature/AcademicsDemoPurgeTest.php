<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentElective;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\User;
use App\Services\DemoDataPurger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * What data:purge-demo leaves the Academics module in.
 *
 * The purge keeps the academic setup (classes, sections, subjects, class_subjects,
 * time_slots) and academic_sessions, and empties the records filed under them. Two things
 * on those kept rows pointed at demo people or demo actions:
 *
 *  - the staff assignments, already handled by DETACH: a class keeps its subject whoever
 *    teaches it, so the mapping stays and the teacher is cleared.
 *  - academic_sessions.fees_locked_at, which was NOT handled. It is the year-end fee lock,
 *    and AcademicSession::feesLocked() gates fee collection, imports, price changes,
 *    adjustments, credits and receipt linking. A demo year-end therefore survived the
 *    purge on a kept session and left the school that inherited the database unable to
 *    take a single payment — with fees_locked_by naming a demo user the purge had just
 *    deleted. These tests pin that it is cleared.
 */
class AcademicsDemoPurgeTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;

    private SchoolClass $class;

    private Section $section;

    private Subject $subject;

    private Staff $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->teacher = Staff::create([
            'school_id' => $school->id, 'employee_id' => 'EMP-' . Str::random(6),
            'first_name' => 'Asha', 'last_name' => 'Rao',
            'designation' => 'Teacher', 'status' => 'active',
        ]);

        $this->class = SchoolClass::create([
            'school_id' => $school->id, 'name' => 'Class 9',
            'coordinator_id' => $this->teacher->id,
        ]);
        $this->section = Section::create([
            'class_id' => $this->class->id, 'name' => 'A',
            'in_charge_teacher_id' => $this->teacher->id,
        ]);
        $this->subject = Subject::create(['school_id' => $school->id, 'name' => 'Maths']);

        ClassSubject::create([
            'school_id' => $school->id, 'class_id' => $this->class->id,
            'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
        ]);
    }

    private function purge(): array
    {
        return app(DemoDataPurger::class)->run();
    }

    // ------------------------------------------------------- the setup is kept

    public function test_the_academic_setup_survives_the_purge(): void
    {
        $slot = TimeSlot::create([
            'school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00',
            'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1,
        ]);

        $this->purge();

        $this->assertDatabaseHas('classes', ['id' => $this->class->id]);
        $this->assertDatabaseHas('sections', ['id' => $this->section->id]);
        $this->assertDatabaseHas('subjects', ['id' => $this->subject->id]);
        $this->assertDatabaseHas('time_slots', ['id' => $slot->id]);
        $this->assertDatabaseHas('academic_sessions', ['id' => $this->session->id]);
        $this->assertSame(1, ClassSubject::count(), 'the class keeps its subject');
    }

    public function test_the_records_filed_under_the_setup_are_emptied(): void
    {
        $student = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Test', 'last_name' => 'Student', 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'session_id' => $this->session->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'enrolled_at' => now(),
        ]);
        StudentElective::create([
            'student_id' => $student->id, 'session_id' => $this->session->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
        ]);
        $slot = TimeSlot::create([
            'school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00',
            'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1,
        ]);
        Timetable::create([
            'school_id' => 1, 'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'day_of_week' => 'Monday', 'time_slot_id' => $slot->id,
            'subject_id' => $this->subject->id, 'teacher_id' => $this->teacher->id,
        ]);

        $this->purge();

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('staff', 0);
        $this->assertDatabaseCount('student_enrollments', 0);
        $this->assertDatabaseCount('timetables', 0);
        $this->assertDatabaseCount('student_electives', 0);
    }

    // ------------------------------------------------------- demo staff detached

    public function test_demo_staff_assignments_on_kept_rows_are_cleared(): void
    {
        $result = $this->purge();

        $this->assertSame(3, $result['detached']);
        $this->assertNull(SchoolClass::find($this->class->id)->coordinator_id);
        $this->assertNull(Section::find($this->section->id)->in_charge_teacher_id);
        $this->assertNull(ClassSubject::first()->teacher_id);
    }

    public function test_no_kept_academics_row_points_at_a_deleted_staff_member(): void
    {
        $this->purge();

        $this->assertSame(0, DB::table('classes')->whereNotNull('coordinator_id')->count());
        $this->assertSame(0, DB::table('sections')->whereNotNull('in_charge_teacher_id')->count());
        $this->assertSame(0, DB::table('class_subjects')->whereNotNull('teacher_id')->count());
    }

    // ------------------------------------------------------- the fee lock is released

    public function test_a_demo_year_end_fee_lock_does_not_survive_the_purge(): void
    {
        $locker = User::factory()->create(['email' => 'locker@test.local', 'role' => 'SCHOOL_ADMIN']);
        $this->session->forceFill([
            'fees_locked_at' => now(),
            'fees_locked_by' => $locker->id,
        ])->save();

        $this->assertTrue(
            AcademicSession::feesLocked($this->session->id),
            'the session must start out locked for this test to mean anything'
        );

        $this->purge();

        $this->assertFalse(
            AcademicSession::feesLocked($this->session->id),
            'a demo lock left on a kept session blocks fee collection for the real school'
        );
        $this->assertDatabaseHas('academic_sessions', [
            'id' => $this->session->id,
            'fees_locked_at' => null,
            'fees_locked_by' => null,
        ]);
    }

    public function test_the_lock_is_counted_in_the_result_and_in_the_plan(): void
    {
        $locker = User::factory()->create(['email' => 'locker2@test.local', 'role' => 'SCHOOL_ADMIN']);
        $this->session->forceFill([
            'fees_locked_at' => now(), 'fees_locked_by' => $locker->id,
        ])->save();

        $purger = app(DemoDataPurger::class);

        $plan = $purger->resetPlan();
        $this->assertSame(1, $plan['academic_sessions.fees_locked_at'] ?? 0);
        $this->assertSame(1, $plan['academic_sessions.fees_locked_by'] ?? 0);
        $this->assertSame(2, $purger->resetCount());

        $this->assertSame(2, $purger->run()['cleared']);
    }

    public function test_an_unlocked_session_is_left_alone(): void
    {
        $this->assertSame([], app(DemoDataPurger::class)->resetPlan());
        $this->assertSame(0, $this->purge()['cleared']);
    }

    public function test_the_dry_run_names_the_lock_before_anything_is_deleted(): void
    {
        $locker = User::factory()->create(['email' => 'locker3@test.local', 'role' => 'SCHOOL_ADMIN']);
        $this->session->forceFill([
            'fees_locked_at' => now(), 'fees_locked_by' => $locker->id,
        ])->save();

        $this->artisan('data:purge-demo --dry-run')
            ->expectsOutputToContain('academic_sessions.fees_locked_at')
            ->assertSuccessful();

        $this->assertTrue(
            AcademicSession::feesLocked($this->session->id),
            'a dry run must change nothing'
        );
    }

    // ------------------------------------------------------- the module still works

    public function test_the_session_is_still_current_and_usable_after_the_purge(): void
    {
        $this->purge();

        $this->assertSame($this->session->id, AcademicSession::currentId());
        $this->assertSame('2026-27', AcademicSession::currentName());
    }

    public function test_the_academics_dashboard_renders_after_the_purge(): void
    {
        $this->purge();
        $this->actingAsAdmin();

        $this->get('/school/academics/dashboard')->assertOk();
    }

    public function test_running_the_purge_twice_changes_nothing_the_second_time(): void
    {
        $locker = User::factory()->create(['email' => 'locker4@test.local', 'role' => 'SCHOOL_ADMIN']);
        $this->session->forceFill([
            'fees_locked_at' => now(), 'fees_locked_by' => $locker->id,
        ])->save();

        $this->purge();
        $second = $this->purge();

        $this->assertSame(0, $second['rows']);
        $this->assertSame(0, $second['detached']);
        $this->assertSame(0, $second['cleared']);
    }
}
