<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Services\AcademicsMetrics;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The Academics dashboard (/school/academics/dashboard).
 *
 * The figures were read from the database but counted the wrong rows:
 *
 *  - `SchoolClass::withCount('students')` goes through student_enrollments with no session
 *    filter, so each class showed the sum of every year it had ever taught, and a student
 *    who repeated a year counted once per enrolment row.
 *  - the students KPI was `Student::count()`, including withdrawn and anonymised records.
 *  - "Today's schedule" fell back to any day's rows when today held none, presenting
 *    another day's lessons as today's.
 *  - teacher workload counted class_subjects rows as subjects, so one subject taught to
 *    four sections read as "4 Subjects", and it listed non-teaching and former staff.
 *  - the timetable grid defaulted an unspecified room to '101'.
 *
 * Each test below pins one of those.
 */
class AcademicsDashboardTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $current;

    private AcademicSession $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->previous = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2025-26',
            'start_date' => '2025-04-01', 'end_date' => '2026-03-31',
        ]);
        $this->current = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $this->current->makeCurrent();
    }

    private function metrics(): AcademicsMetrics
    {
        return app(AcademicsMetrics::class);
    }

    private function student(string $status = 'active'): Student
    {
        return Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'status' => $status,
        ]);
    }

    private function enrol(Student $s, AcademicSession $session, SchoolClass $class, ?Section $section = null): void
    {
        StudentEnrollment::create([
            'student_id' => $s->id,
            'session_id' => $session->id,
            'class_id' => $class->id,
            'section_id' => $section?->id,
            'enrolled_at' => now(),
        ]);
    }

    private function teacher(string $status = 'active'): Staff
    {
        return Staff::create([
            'school_id' => 1,
            'employee_id' => 'EMP-' . Str::random(6),
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'designation' => 'Teacher',
            'status' => $status,
        ]);
    }

    // ------------------------------------------------------------ empty state

    public function test_an_empty_database_reads_as_zero(): void
    {
        $m = $this->metrics();

        $this->assertSame(0, $m->totalClasses());
        $this->assertSame(0, $m->totalSections());
        $this->assertSame(0, $m->totalSubjects());
        $this->assertSame(0, $m->totalStudents());
        $this->assertSame(0, $m->totalPeriods());
        $this->assertSame(0, $m->totalTimetableEntries());
        $this->assertSame(0, $m->teachingStaffCount());
        $this->assertTrue($m->classBreakdown()->isEmpty());
        $this->assertTrue($m->todaySchedule()->isEmpty());
        $this->assertTrue($m->teacherWorkload()->isEmpty());
        $this->assertSame([], $m->setupGaps());
    }

    // ------------------------------------------------------------ enrolment scoping

    public function test_a_class_roster_counts_only_the_current_session(): void
    {
        [$class, $section] = $this->makeClassWithSection();

        $thisYear = $this->student();
        $this->enrol($thisYear, $this->current, $class, $section);

        $lastYear = $this->student();
        $this->enrol($lastYear, $this->previous, $class, $section);

        $row = $this->metrics()->classBreakdown()->firstWhere('id', $class->id);

        $this->assertSame(1, $row->enrolled_count, 'last year\'s intake must not be added to this year\'s roster');
        $this->assertSame(1, $this->metrics()->totalStudents());
    }

    public function test_a_student_who_repeated_a_year_is_counted_once(): void
    {
        [$class, $section] = $this->makeClassWithSection();

        $repeater = $this->student();
        $this->enrol($repeater, $this->previous, $class, $section);
        $this->enrol($repeater, $this->current, $class, $section);

        $row = $this->metrics()->classBreakdown()->firstWhere('id', $class->id);

        $this->assertSame(1, $row->enrolled_count);
        $this->assertSame(1, $this->metrics()->totalStudents());
    }

    public function test_withdrawn_and_deleted_students_are_left_out_of_the_roster(): void
    {
        [$class, $section] = $this->makeClassWithSection();

        $active = $this->student();
        $this->enrol($active, $this->current, $class, $section);

        $withdrawn = $this->student('inactive');
        $this->enrol($withdrawn, $this->current, $class, $section);

        $deleted = $this->student();
        $this->enrol($deleted, $this->current, $class, $section);
        $deleted->delete();

        $this->assertSame(1, $this->metrics()->totalStudents());
        $this->assertSame(
            1,
            $this->metrics()->classBreakdown()->firstWhere('id', $class->id)->enrolled_count
        );
    }

    public function test_an_earlier_session_can_be_counted_on_request(): void
    {
        [$class, $section] = $this->makeClassWithSection();

        $this->enrol($this->student(), $this->previous, $class, $section);

        $this->assertSame(0, $this->metrics()->totalStudents());
        $this->assertSame(1, $this->metrics()->forSession($this->previous->id)->totalStudents());
    }

    public function test_a_student_with_no_enrolment_is_reported_not_hidden(): void
    {
        $this->student();

        $m = $this->metrics();

        $this->assertSame(0, $m->totalStudents(), 'an unenrolled student belongs to no class');
        $this->assertSame(1, $m->studentsNotEnrolled());
        $this->assertContains(
            'Students not enrolled this session',
            array_column($m->setupGaps(), 'label')
        );
    }

    // ------------------------------------------------------------ subjects

    public function test_a_subject_taught_to_several_sections_counts_once_for_the_class(): void
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 5']);
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        foreach (['A', 'B', 'C'] as $name) {
            $section = Section::create(['class_id' => $class->id, 'name' => $name]);
            ClassSubject::create([
                'school_id' => 1, 'class_id' => $class->id,
                'section_id' => $section->id, 'subject_id' => $maths->id,
            ]);
        }

        $row = $this->metrics()->classBreakdown()->firstWhere('id', $class->id);

        $this->assertSame(1, $row->subject_count, 'three section mappings are still one subject');
    }

    // ------------------------------------------------------------ periods

    public function test_a_break_is_not_counted_as_a_teaching_period(): void
    {
        TimeSlot::create(['school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1]);
        TimeSlot::create(['school_id' => 1, 'name' => 'Break', 'start_time' => '09:40', 'end_time' => '10:00', 'is_break' => true, 'sort_order' => 2]);

        $this->assertSame(1, $this->metrics()->totalPeriods());
        $this->assertSame(1, $this->metrics()->totalBreaks());
    }

    // ------------------------------------------------------------ today's schedule

    public function test_todays_schedule_does_not_fall_back_to_another_day(): void
    {
        [$class, $section] = $this->makeClassWithSection();
        $subject = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $slot = TimeSlot::create(['school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1]);

        $tomorrow = Carbon::today()->addDay()->format('l');
        Timetable::create([
            'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
            'day_of_week' => $tomorrow, 'time_slot_id' => $slot->id, 'subject_id' => $subject->id,
        ]);

        $m = $this->metrics();

        $this->assertSame(1, $m->totalTimetableEntries());
        $this->assertTrue(
            $m->todaySchedule()->isEmpty(),
            'a lesson scheduled for another day must not appear under today'
        );
    }

    public function test_todays_schedule_returns_todays_rows_in_period_order(): void
    {
        [$class, $section] = $this->makeClassWithSection();
        $subject = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $today = Carbon::today()->format('l');

        $second = TimeSlot::create(['school_id' => 1, 'name' => 'Period 2', 'start_time' => '10:00', 'end_time' => '10:40', 'is_break' => false, 'sort_order' => 2]);
        $first = TimeSlot::create(['school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1]);

        foreach ([$second, $first] as $slot) {
            Timetable::create([
                'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
                'day_of_week' => $today, 'time_slot_id' => $slot->id, 'subject_id' => $subject->id,
            ]);
        }

        $schedule = $this->metrics()->todaySchedule();

        $this->assertCount(2, $schedule);
        $this->assertSame('Period 1', $schedule->first()->timeSlot->name);
    }

    // ------------------------------------------------------------ teacher workload

    public function test_workload_counts_distinct_subjects_not_section_mappings(): void
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 5']);
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $teacher = $this->teacher();

        foreach (['A', 'B', 'C', 'D'] as $name) {
            $section = Section::create(['class_id' => $class->id, 'name' => $name]);
            ClassSubject::create([
                'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
                'subject_id' => $maths->id, 'teacher_id' => $teacher->id,
            ]);
        }

        $row = $this->metrics()->teacherWorkload()->firstWhere('id', $teacher->id);

        $this->assertSame(1, (int) $row->subjects_count, 'one subject across four sections is one subject');
        $this->assertSame(4, (int) $row->assignments_count, 'but it is four classes to teach');
    }

    public function test_workload_leaves_out_former_staff_and_staff_with_no_assignment(): void
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 5']);
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        $active = $this->teacher();
        $former = $this->teacher('inactive');
        $this->teacher();   // active, but holds no assignment

        // A section each: class_subjects is unique on (class, subject, section), so two
        // teachers cannot hold the same mapping.
        foreach ([['A', $active], ['B', $former]] as [$name, $t]) {
            $section = Section::create(['class_id' => $class->id, 'name' => $name]);
            ClassSubject::create([
                'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
                'subject_id' => $maths->id, 'teacher_id' => $t->id,
            ]);
        }

        $workload = $this->metrics()->teacherWorkload();

        $this->assertCount(1, $workload);
        $this->assertSame($active->id, (int) $workload->first()->id);
        $this->assertSame(1, $this->metrics()->teachingStaffCount());
        $this->assertSame(2, $this->metrics()->totalStaff(), 'two of the three staff are still active');
    }

    public function test_workload_reports_scheduled_periods_a_week(): void
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 5']);
        $section = Section::create(['class_id' => $class->id, 'name' => 'A']);
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $slot = TimeSlot::create(['school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1]);
        $teacher = $this->teacher();

        ClassSubject::create([
            'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
            'subject_id' => $maths->id, 'teacher_id' => $teacher->id,
        ]);

        foreach (['Monday', 'Wednesday'] as $day) {
            Timetable::create([
                'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
                'day_of_week' => $day, 'time_slot_id' => $slot->id,
                'subject_id' => $maths->id, 'teacher_id' => $teacher->id,
            ]);
        }

        $row = $this->metrics()->teacherWorkload()->firstWhere('id', $teacher->id);

        $this->assertSame(2, $row->periods_count);
    }

    // ------------------------------------------------------------ setup gaps

    public function test_setup_gaps_report_only_what_is_actually_missing(): void
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 5']);

        $labels = array_column($this->metrics()->setupGaps(), 'label');

        $this->assertContains('Classes with no section', $labels);
        $this->assertContains('Classes with no timetable', $labels);
        $this->assertNotContains('Sections with no class teacher', $labels, 'there are no sections at all');

        Section::create([
            'class_id' => $class->id, 'name' => 'A',
            'in_charge_teacher_id' => $this->teacher()->id,
        ]);

        $labels = array_column($this->metrics()->setupGaps(), 'label');

        $this->assertNotContains('Classes with no section', $labels);
        $this->assertNotContains('Sections with no class teacher', $labels);
    }

    // ------------------------------------------------------------ the page itself

    public function test_the_dashboard_renders_and_invents_no_room_number(): void
    {
        [$class, $section] = $this->makeClassWithSection();
        $subject = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $slot = TimeSlot::create(['school_id' => 1, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:40', 'is_break' => false, 'sort_order' => 1]);

        Timetable::create([
            'school_id' => 1, 'class_id' => $class->id, 'section_id' => $section->id,
            'day_of_week' => Carbon::today()->format('l'), 'time_slot_id' => $slot->id,
            'subject_id' => $subject->id, 'room_number' => null,
        ]);

        $this->actingAsAdmin();

        $response = $this->get('/school/academics/dashboard');

        $response->assertOk();
        $response->assertSee('Maths');
        $response->assertDontSee('Room 101');
        $response->assertSee('No teacher assigned');
    }

    public function test_the_dashboard_can_be_pointed_at_an_earlier_session(): void
    {
        [$class, $section] = $this->makeClassWithSection();
        $this->enrol($this->student(), $this->previous, $class, $section);

        $this->actingAsAdmin();

        $response = $this->get('/school/academics/dashboard?session_id=' . $this->previous->id);

        $response->assertOk();
        $response->assertSee('Showing enrolment for a past session, not the current one.', false);
    }
}
