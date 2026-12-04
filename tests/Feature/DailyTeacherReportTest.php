<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\LessonPlan;
use App\Models\LessonPlanTopic;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudyClasswork;
use App\Models\StudyHomework;
use App\Models\Subject;
use App\Models\TeacherDailyReport;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class DailyTeacherReportTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;
    private SchoolClass $class;
    private Section $section;
    private Subject $math;
    private User $teacherUser1;
    private Staff $staff1;
    private User $teacherUser2;
    private Staff $staff2;
    private LessonPlanTopic $topic;
    private string $today;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();
        $this->today = Carbon::today()->toDateString();

        $this->session = AcademicSession::create([
            'school_id' => $school->id,
            'name' => '2026-27',
            'is_current' => true,
        ]);

        $this->class = SchoolClass::create(['school_id' => $school->id, 'name' => 'STD-VII']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);
        $this->math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH']);

        $this->teacherUser1 = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'TEACHER',
            'email' => 'amit@school.test',
        ]);
        $this->staff1 = Staff::create([
            'school_id' => $school->id,
            'user_id' => $this->teacherUser1->id,
            'employee_id' => 'EMP-101',
            'first_name' => 'Amit',
            'last_name' => 'Kumar',
            'email' => 'amit@school.test',
            'designation' => 'Teacher',
            'status' => 'active',
        ]);

        $this->teacherUser2 = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'TEACHER',
            'email' => 'neha@school.test',
        ]);
        $this->staff2 = Staff::create([
            'school_id' => $school->id,
            'user_id' => $this->teacherUser2->id,
            'employee_id' => 'EMP-102',
            'first_name' => 'Neha',
            'last_name' => 'Rao',
            'email' => 'neha@school.test',
            'designation' => 'Teacher',
            'status' => 'active',
        ]);

        ClassSubject::create([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->staff1->id,
        ]);

        // Students + attendance snapshot for today (1 present out of 2 enrolled)
        $s1 = Student::create([
            'school_id' => $school->id, 'admission_no' => 'D-01', 'roll_no' => '1',
            'first_name' => 'Riya', 'last_name' => 'Sen', 'status' => 'active',
        ]);
        $s2 = Student::create([
            'school_id' => $school->id, 'admission_no' => 'D-02', 'roll_no' => '2',
            'first_name' => 'Dev', 'last_name' => 'Das', 'status' => 'active',
        ]);
        foreach ([$s1, $s2] as $st) {
            StudentEnrollment::create([
                'student_id' => $st->id, 'session_id' => $this->session->id,
                'class_id' => $this->class->id, 'section_id' => $this->section->id, 'enrolled_at' => now(),
            ]);
        }
        Attendance::create([
            'school_id' => $school->id, 'student_id' => $s1->id, 'type' => 'student',
            'date' => $this->today, 'status' => 'present',
        ]);
        Attendance::create([
            'school_id' => $school->id, 'student_id' => $s2->id, 'type' => 'student',
            'date' => $this->today, 'status' => 'absent',
        ]);

        // Timetable slot for today
        $slot = TimeSlot::create([
            'school_id' => $school->id, 'name' => 'Period 1',
            'start_time' => '09:00:00', 'end_time' => '09:45:00', 'sort_order' => 1,
        ]);
        Timetable::create([
            'school_id' => $school->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'day_of_week' => Carbon::today()->format('l'),
            'time_slot_id' => $slot->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->staff1->id,
        ]);

        // Staff attendance
        StaffAttendance::create([
            'school_id' => $school->id, 'staff_id' => $this->staff1->id, 'date' => $this->today, 'status' => 'P',
        ]);
        StaffAttendance::create([
            'school_id' => $school->id, 'staff_id' => $this->staff2->id, 'date' => $this->today, 'status' => 'P',
        ]);

        // Lesson plan topic
        $plan = LessonPlan::create([
            'school_id' => $school->id, 'class_id' => $this->class->id, 'subject_id' => $this->math->id,
            'teacher_id' => $this->staff1->id, 'week_number' => 1, 'topic' => 'Algebra Basics',
        ]);
        $this->topic = LessonPlanTopic::create([
            'school_id' => $school->id, 'lesson_plan_id' => $plan->id,
            'topic_name' => 'Linear Equations', 'coverage_status' => 'Pending',
        ]);
    }

    public function test_teacher_auto_loads_timetable_and_attendance_and_saves_draft(): void
    {
        $this->actingAs($this->teacherUser1);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee("Today's Daily Report", false)
            ->assertSee('Fill Daily Report');

        $this->get(route('daily-reports.edit', ['date' => $this->today]))
            ->assertOk()
            ->assertSee('Period 1 (09:00-09:45)')
            ->assertSee('Linear Equations')
            ->assertSee('value="1"', false)
            ->assertSee('value="2"', false);

        $this->post(route('daily-reports.save'), [
            'report_date' => $this->today,
            'action' => 'draft',
            'day_summary' => 'Good class participation',
            'entries' => [
                [
                    'class_id' => $this->class->id,
                    'section_id' => $this->section->id,
                    'subject_id' => $this->math->id,
                    'period_label' => 'Period 1 (09:00-09:45)',
                    'period_status' => 'taught',
                    'topic_taught' => 'Intro to Linear Equations',
                    'teaching_method' => 'Lecture',
                ],
            ],
        ])->assertRedirect();

        $report = TeacherDailyReport::where('staff_id', $this->staff1->id)->firstOrFail();
        $this->assertSame('draft', $report->status);
        $this->assertSame(1, $report->periods_taught);
        $this->assertSame(1, $report->entries()->firstOrFail()->students_present);
        $this->assertSame(2, $report->entries()->firstOrFail()->students_total);
    }

    public function test_submitting_syncs_lesson_plan_and_study_center_and_locks_further_teacher_edits(): void
    {
        $this->actingAs($this->teacherUser1);

        $this->post(route('daily-reports.save'), [
            'report_date' => $this->today,
            'action' => 'submit',
            'day_summary' => 'Completed Unit 1 exercises',
            'entries' => [
                [
                    'class_id' => $this->class->id,
                    'section_id' => $this->section->id,
                    'subject_id' => $this->math->id,
                    'lesson_plan_topic_id' => $this->topic->id,
                    'period_label' => 'Period 1 (09:00-09:45)',
                    'period_status' => 'taught',
                    'topic_taught' => 'Linear Equations',
                    'teaching_method' => 'Smart Board',
                    'classwork_summary' => 'Solved Ex 1.1 Q1-5',
                    'homework_assigned' => 'Complete Q6-10 in notebook',
                    'mark_topic_covered' => 1,
                    'sync_study_center' => 1,
                ],
            ],
        ])->assertRedirect();

        $report = TeacherDailyReport::where('staff_id', $this->staff1->id)->firstOrFail();
        $this->assertSame('submitted', $report->status);
        $this->assertNotNull($report->submitted_at);
        $this->assertSame('Covered', $this->topic->fresh()->coverage_status);
        $this->assertSame(1, StudyClasswork::count());
        $this->assertSame(1, StudyHomework::count());

        // Locked once submitted: teacher cannot overwrite directly
        $this->post(route('daily-reports.save'), [
            'report_date' => $this->today,
            'action' => 'draft',
            'entries' => [
                [
                    'class_id' => $this->class->id,
                    'period_label' => 'Tamper',
                    'period_status' => 'taught',
                ],
            ],
        ])->assertSessionHas('error');
    }

    public function test_teacher_cannot_access_other_teachers_reports_or_admin_review_routes(): void
    {
        $rep2 = TeacherDailyReport::create([
            'school_id' => 1,
            'staff_id' => $this->staff2->id,
            'report_date' => $this->today,
            'status' => 'submitted',
        ]);

        $this->actingAs($this->teacherUser1);

        $this->get(route('daily-reports.admin'))->assertForbidden();
        $this->post(route('daily-reports.review', $rep2->id), ['decision' => 'approve'])->assertForbidden();
        $this->get(route('daily-reports.print', $rep2->id))->assertForbidden();

        // Spoofing another teacher's staff_id fails
        $this->post(route('daily-reports.save'), [
            'staff_id' => $this->staff2->id,
            'report_date' => $this->today,
            'action' => 'draft',
            'entries' => [
                ['class_id' => $this->class->id, 'period_label' => 'P1', 'period_status' => 'taught'],
            ],
        ])->assertForbidden();
    }

    public function test_admin_tracks_missing_teachers_returns_and_approves_report_and_exports_csv(): void
    {
        $rep1 = TeacherDailyReport::create([
            'school_id' => 1,
            'session_id' => $this->session->id,
            'staff_id' => $this->staff1->id,
            'report_date' => $this->today,
            'status' => 'submitted',
            'periods_scheduled' => 1,
            'periods_taught' => 1,
        ]);
        $rep1->entries()->create([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->math->id,
            'period_label' => 'Period 1',
            'period_status' => 'taught',
            'topic_taught' => 'Algebra',
        ]);

        $this->actingAsAdmin();

        $this->get(route('daily-reports.admin', ['date' => $this->today]))
            ->assertOk()
            ->assertSee('Amit Kumar')
            ->assertSee('Neha Rao')
            ->assertSee('missing');

        // Return to teacher with note -> teacher can edit again!
        $this->post(route('daily-reports.review', $rep1->id), [
            'decision' => 'return',
            'reviewer_remarks' => 'Please add homework details',
        ])->assertRedirect();

        $this->assertSame('returned', $rep1->fresh()->status);

        $this->actingAs($this->teacherUser1);
        $this->get(route('dashboard'))->assertOk()->assertSee('Please add homework details');
        $this->post(route('daily-reports.save'), [
            'report_date' => $this->today,
            'action' => 'submit',
            'entries' => [
                [
                    'class_id' => $this->class->id,
                    'subject_id' => $this->math->id,
                    'period_label' => 'Period 1',
                    'period_status' => 'taught',
                    'topic_taught' => 'Algebra',
                    'homework_assigned' => 'Ex 2.1',
                ],
            ],
        ])->assertRedirect();
        $this->assertSame('submitted', $rep1->fresh()->status);

        // Admin approves & exports CSV
        $this->actingAsAdmin();
        $this->post(route('daily-reports.review', $rep1->id), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $rep1->fresh()->status);

        $csvRes = $this->get(route('daily-reports.export', ['date' => $this->today]));
        $csvRes->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString('Amit Kumar', $csv);
        $this->assertStringContainsString('Ex 2.1', $csv);
    }
}
