<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentElective;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class ExamGapsFixedTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;
    private SchoolClass $class;
    private Section $section;
    private Student $s1;
    private Student $s2;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->session = AcademicSession::create([
            'school_id' => $school->id,
            'name' => '2025-26',
            'start_date' => '2025-04-01',
            'end_date' => '2026-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => 1, 'name' => 'STD-VIII']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);

        $this->s1 = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-01', 'roll_no' => '1',
            'first_name' => 'Aarav', 'middle_name' => null, 'last_name' => 'Das', 'status' => 'active',
        ]);
        $this->s2 = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-02', 'roll_no' => '2',
            'first_name' => 'Meera', 'middle_name' => null, 'last_name' => 'Sen', 'status' => 'active',
        ]);
        foreach ([$this->s1, $this->s2] as $st) {
            StudentEnrollment::create([
                'student_id' => $st->id, 'session_id' => $this->session->id,
                'class_id' => $this->class->id, 'section_id' => $this->section->id, 'enrolled_at' => now(),
            ]);
        }

        Grade::create(['school_id' => 1, 'name' => 'A1', 'min_percentage' => 91, 'max_percentage' => 100, 'grade_point' => 10]);
        Grade::create(['school_id' => 1, 'name' => 'A2', 'min_percentage' => 81, 'max_percentage' => 90.99, 'grade_point' => 9]);
    }

    public function test_student_full_name_has_no_double_space_when_middle_name_is_null(): void
    {
        $this->assertSame('Aarav Das', $this->s1->full_name);
    }

    public function test_existing_section_class_teacher_and_existing_staff_login_can_be_updated(): void
    {
        $this->actingAsAdmin();

        $staff = Staff::create([
            'school_id' => 1, 'employee_id' => 'EMP-50',
            'first_name' => 'Kavita', 'last_name' => 'Mishra',
            'email' => 'kavita@school.test', 'designation' => 'Teacher', 'department' => 'Academics', 'status' => 'active',
        ]);

        // Edit existing section to assign Class Teacher
        $this->post(route('academics.sections.update', $this->section->id), [
            'name' => 'A',
            'capacity' => 45,
            'in_charge_teacher_id' => $staff->id,
        ])->assertRedirect(route('academics.sections'));

        $this->assertEquals($staff->id, $this->section->fresh()->in_charge_teacher_id);

        // Edit existing staff to create & link Teacher Portal login
        $this->post(route('staff.update', $staff->id), [
            'employee_id' => 'EMP-50',
            'first_name' => 'Kavita',
            'last_name' => 'Mishra',
            'email' => 'kavita@school.test',
            'designation' => 'Teacher',
            'department' => 'Academics',
            'status' => 'active',
            'create_login' => 1,
            'portal_password' => 'teach123',
        ])->assertRedirect(route('staff.index'));

        $user = User::where('email', 'kavita@school.test')->firstOrFail();
        $this->assertEquals($user->id, $staff->fresh()->user_id);
        $this->assertTrue($user->isTeacher());
    }

    public function test_scoped_teacher_is_blocked_from_admin_exam_setup_routes(): void
    {
        $teacher = User::factory()->create(['role' => 'TEACHER', 'email' => 't1@school.test', 'school_id' => 1]);
        $this->actingAs($teacher);

        $this->get(route('exams.create'))->assertForbidden();
        $this->get(route('exams.schedule'))->assertForbidden();
        $this->get(route('exams.grades'))->assertForbidden();
        $this->get(route('exams.settings'))->assertForbidden();
        $this->post(route('exams.store'), ['name' => 'Hack Exam'])->assertForbidden();
    }

    public function test_elective_subject_filters_enter_marks_and_save_marks_to_opted_students_only(): void
    {
        $this->actingAsAdmin();

        $sanskrit = Subject::create(['school_id' => 1, 'name' => 'Sanskrit', 'code' => 'SAN', 'is_elective' => true]);
        $exam = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id, 'name' => 'Half Yearly',
            'type' => 'Term Exam', 'term' => 'Term 1', 'status' => 'Active',
        ]);
        $schedule = ExamSchedule::create([
            'exam_id' => $exam->id, 'class_id' => $this->class->id, 'subject_id' => $sanskrit->id,
            'exam_date' => '2025-09-16', 'periodic_max' => 10, 'notebook_max' => 5, 'sea_max' => 5, 'written_max' => 80,
            'max_marks' => 100, 'pass_marks' => 33,
        ]);

        // Only s1 opted for Sanskrit
        StudentElective::create([
            'student_id' => $this->s1->id, 'session_id' => $this->session->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id, 'subject_id' => $sanskrit->id,
        ]);

        $this->get(route('exams.marks.entry', [
            'exam_id' => $exam->id, 'class_id' => $this->class->id, 'subject_id' => $sanskrit->id,
        ]))->assertOk()->assertSee('Aarav Das')->assertDontSee('Meera Sen');

        // Attempting to submit marks for s2 is ignored
        $this->post(route('exams.marks.save'), [
            'exam_schedule_id' => $schedule->id,
            'written' => [$this->s1->id => 75, $this->s2->id => 80],
        ])->assertRedirect();

        $this->assertSame(1, ExamMark::count());
        $this->assertEquals($this->s1->id, ExamMark::firstOrFail()->student_id);
    }

    public function test_exam_lock_blocks_marks_editing_and_pa_scaling_and_csv_import_and_broadsheet_work(): void
    {
        $this->actingAsAdmin();

        $english = Subject::create(['school_id' => 1, 'name' => 'English', 'code' => 'ENG']);
        $pa1 = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id, 'name' => 'PA-1',
            'type' => 'Periodic Test', 'status' => 'Completed',
        ]);
        $pa2 = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id, 'name' => 'PA-2',
            'type' => 'Periodic Test', 'status' => 'Completed',
        ]);
        $term1 = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id, 'name' => 'Half Yearly',
            'type' => 'Term Exam', 'term' => 'Term 1', 'status' => 'Active',
        ]);

        $pa1Sched = ExamSchedule::create([
            'exam_id' => $pa1->id, 'class_id' => $this->class->id, 'subject_id' => $english->id,
            'exam_date' => '2025-07-10', 'max_marks' => 20, 'pass_marks' => 7,
        ]);
        $pa2Sched = ExamSchedule::create([
            'exam_id' => $pa2->id, 'class_id' => $this->class->id, 'subject_id' => $english->id,
            'exam_date' => '2025-08-10', 'max_marks' => 20, 'pass_marks' => 7,
        ]);
        $term1Sched = ExamSchedule::create([
            'exam_id' => $term1->id, 'class_id' => $this->class->id, 'subject_id' => $english->id,
            'exam_date' => '2025-09-16', 'periodic_max' => 10, 'notebook_max' => 5, 'sea_max' => 5, 'written_max' => 80,
            'max_marks' => 100, 'pass_marks' => 33,
        ]);

        // PA-1: 19/20 (95%), PA-2: 20/20 (100%) => avg 97.5% => 9.75/10
        ExamMark::create(['exam_schedule_id' => $pa1Sched->id, 'student_id' => $this->s1->id, 'marks_obtained' => 19, 'is_absent' => false]);
        ExamMark::create(['exam_schedule_id' => $pa2Sched->id, 'student_id' => $this->s1->id, 'marks_obtained' => 20, 'is_absent' => false]);

        $this->post(route('exams.marks.pull-periodic'), [
            'exam_schedule_id' => $term1Sched->id,
            'source_exam_ids' => [$pa1->id, $pa2->id],
        ])->assertRedirect();

        $mark = ExamMark::where('exam_schedule_id', $term1Sched->id)->where('student_id', $this->s1->id)->firstOrFail();
        $this->assertEquals(9.75, (float) $mark->periodic_marks);

        // CSV Template + CSV Import
        $this->get(route('exams.marks.template', ['exam_schedule_id' => $term1Sched->id]))->assertOk();

        $csv = "student_id,admission_no,roll_no,student_name,periodic,notebook,sea,written,absent,remarks\n"
            . "{$this->s1->id},ADM-01,1,Aarav Das,9.75,5,5,78,0,Great\n"
            . "{$this->s2->id},ADM-02,2,Meera Sen,8.5,5,5,70,0,Good\n";
        $file = UploadedFile::fake()->createWithContent('marks.csv', $csv);

        $this->post(route('exams.marks.import'), [
            'exam_schedule_id' => $term1Sched->id,
            'csv_file' => $file,
        ])->assertRedirect();

        $this->assertEquals(97.75, (float) $mark->fresh()->marks_obtained);
        $this->assertEquals(88.5, (float) ExamMark::where('exam_schedule_id', $term1Sched->id)->where('student_id', $this->s2->id)->value('marks_obtained'));

        // Consolidated Broadsheet + Export
        $this->get(route('exams.broadsheet', [
            'exam_id' => $term1->id, 'class_id' => $this->class->id,
        ]))->assertOk()->assertSee('97.75')->assertSee('88.5');

        $this->get(route('exams.broadsheet.export', [
            'exam_id' => $term1->id, 'class_id' => $this->class->id,
        ]))->assertOk();

        // Lock exam -> saveMarks is blocked!
        $this->post(route('exams.toggle-lock', $term1->id))->assertRedirect();
        $this->assertTrue($term1->fresh()->is_locked);

        $this->post(route('exams.marks.save'), [
            'exam_schedule_id' => $term1Sched->id,
            'written' => [$this->s1->id => 10],
        ])->assertSessionHas('error');

        $this->assertEquals(97.75, (float) $mark->fresh()->marks_obtained);
    }

    public function test_report_card_settings_save_website_and_assets(): void
    {
        $this->actingAsAdmin();

        $this->post(route('exams.settings.save'), [
            'website' => 'www.idpsbachhol.in',
            'phone' => '8093356383',
            'email' => 'idpsbachhol@gmail.com',
            'address' => 'BACHHOL, SINGHPUR',
        ])->assertRedirect();

        $this->get(route('exams.marksheet.show', [$this->s1->id]))
            ->assertOk()
            ->assertSee('www.idpsbachhol.in');
    }
}
