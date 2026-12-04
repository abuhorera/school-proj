<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\CocurricularArea;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class TeacherMarksPanelTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;
    private SchoolClass $class2;
    private Section $secA;
    private Section $secB;
    private Subject $english;
    private Subject $maths;
    private Exam $exam;
    private Staff $teacherStaff;
    private User $teacherUser;
    private Student $studentA;
    private Student $studentB;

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

        $this->class2 = SchoolClass::create(['school_id' => 1, 'name' => 'STD-II']);
        $this->secA = Section::create(['class_id' => $this->class2->id, 'name' => 'A']);
        $this->secB = Section::create(['class_id' => $this->class2->id, 'name' => 'B']);

        $this->english = Subject::create(['school_id' => 1, 'name' => 'English', 'code' => 'ENG-2']);
        $this->maths = Subject::create(['school_id' => 1, 'name' => 'Mathematics', 'code' => 'MTH-2']);

        $this->teacherUser = User::factory()->create([
            'name' => 'Sunita Sharma',
            'email' => 'sunita@school.test',
            'role' => 'TEACHER',
            'school_id' => 1,
        ]);

        $this->teacherStaff = Staff::create([
            'school_id' => 1,
            'user_id' => $this->teacherUser->id,
            'employee_id' => 'EMP-101',
            'first_name' => 'Sunita',
            'last_name' => 'Sharma',
            'email' => 'sunita@school.test',
            'designation' => 'Assistant Teacher',
            'department' => 'Academics',
            'status' => 'active',
        ]);

        // Assign Sunita ONLY to STD-II Section A English (and make her Class Teacher of Section A)
        ClassSubject::create([
            'school_id' => 1,
            'class_id' => $this->class2->id,
            'section_id' => $this->secA->id,
            'subject_id' => $this->english->id,
            'teacher_id' => $this->teacherStaff->id,
        ]);
        $this->secA->update(['in_charge_teacher_id' => $this->teacherStaff->id]);

        $this->studentA = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-A1',
            'roll_no' => '1',
            'first_name' => 'Aarav',
            'last_name' => 'Das',
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->studentA->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class2->id,
            'section_id' => $this->secA->id,
            'enrolled_at' => now(),
        ]);

        $this->studentB = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-B1',
            'roll_no' => '1',
            'first_name' => 'Bikash',
            'last_name' => 'Roy',
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->studentB->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class2->id,
            'section_id' => $this->secB->id,
            'enrolled_at' => now(),
        ]);

        $this->exam = Exam::create([
            'school_id' => 1,
            'session_id' => $this->session->id,
            'name' => 'Half Yearly',
            'type' => 'Term Exam',
            'term' => 'Term 1',
            'start_date' => '2025-09-15',
            'end_date' => '2025-09-25',
            'status' => 'Active',
        ]);

        Grade::create([
            'school_id' => 1,
            'name' => 'A1',
            'min_percentage' => 91,
            'max_percentage' => 100,
            'grade_point' => 10,
        ]);
    }

    private function scheduleFor(Subject $subject): ExamSchedule
    {
        return ExamSchedule::create([
            'exam_id' => $this->exam->id,
            'class_id' => $this->class2->id,
            'subject_id' => $subject->id,
            'exam_date' => '2025-09-16',
            'periodic_max' => 10,
            'notebook_max' => 5,
            'sea_max' => 5,
            'written_max' => 80,
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
    }

    public function test_teacher_dashboard_shows_only_assigned_subjects_and_class_teacher_duties(): void
    {
        $this->actingAs($this->teacherUser);

        $html = $this->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Faculty Portal', $html);
        $this->assertStringContainsString('Sunita Sharma', $html);
        $this->assertStringContainsString('English', $html);
        $this->assertStringNotContainsString('Mathematics', $html);
        $this->assertStringNotContainsString('Collect Fee', $html);
    }

    public function test_teacher_enter_marks_shows_only_assigned_subject_and_section_students(): void
    {
        $this->scheduleFor($this->english);
        $this->scheduleFor($this->maths);

        $this->actingAs($this->teacherUser);

        $response = $this->get(route('exams.marks.entry', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class2->id,
            'subject_id' => $this->english->id,
        ]))->assertOk();

        $response->assertSee('ADM-A1');
        $response->assertSee('Aarav');
        $response->assertDontSee('ADM-B1');
        $response->assertDontSee('Bikash');
        $response->assertViewHas('subjects', fn ($subs) => $subs->pluck('id')->all() === [$this->english->id]);
    }

    public function test_teacher_can_save_marks_for_assigned_section_but_cannot_save_for_other_section_or_subject(): void
    {
        $engSchedule = $this->scheduleFor($this->english);
        $mathSchedule = $this->scheduleFor($this->maths);

        $this->actingAs($this->teacherUser);

        // Unauthorized subject GET & POST -> 403
        $this->get(route('exams.marks.entry', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class2->id,
            'subject_id' => $this->maths->id,
        ]))->assertForbidden();

        $this->post(route('exams.marks.save'), [
            'exam_schedule_id' => $mathSchedule->id,
            'periodic' => [$this->studentA->id => 9],
            'notebook' => [$this->studentA->id => 5],
            'sea' => [$this->studentA->id => 5],
            'written' => [$this->studentA->id => 75],
        ])->assertForbidden();

        // Trying to sneak Section B student into Section A teacher's English save -> Section A saved, Section B ignored!
        $this->post(route('exams.marks.save'), [
            'exam_schedule_id' => $engSchedule->id,
            'periodic' => [$this->studentA->id => 9.5, $this->studentB->id => 8],
            'notebook' => [$this->studentA->id => 5, $this->studentB->id => 5],
            'sea' => [$this->studentA->id => 5, $this->studentB->id => 5],
            'written' => [$this->studentA->id => 76, $this->studentB->id => 70],
        ])->assertRedirect();

        $this->assertSame(1, ExamMark::count());
        $mark = ExamMark::firstOrFail();
        $this->assertEquals($this->studentA->id, $mark->student_id);
        $this->assertEquals(95.5, (float) $mark->marks_obtained);
        $this->assertSame('A1', $mark->grade);
    }

    public function test_class_teacher_duties_are_scoped_to_in_charge_section_only(): void
    {
        CocurricularArea::seedCbseStandardAreas(1);
        $this->actingAs($this->teacherUser);

        // Class teacher can save cocurricular grades for Section A student, while Section B student is ignored
        $this->post(route('exams.cocurricular.save'), [
            'exam_id' => $this->exam->id,
            'grades' => [
                $this->studentA->id => ['DRAWING' => 'A'],
                $this->studentB->id => ['DRAWING' => 'B'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('cocurricular_grades', ['student_id' => $this->studentA->id, 'area_name' => 'DRAWING', 'grade' => 'A']);
        $this->assertDatabaseMissing('cocurricular_grades', ['student_id' => $this->studentB->id]);

        // Unassigned section remarks view -> 403
        $this->get(route('exams.marksheet.remarks', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class2->id,
            'section_id' => $this->secB->id,
        ]))->assertForbidden();
    }

    public function test_staff_onboarding_with_create_login_creates_and_links_teacher_user(): void
    {
        $this->actingAsAdmin();

        $this->post(route('staff.store'), [
            'employee_id' => 'EMP-999',
            'first_name' => 'Ramesh',
            'last_name' => 'Verma',
            'email' => 'ramesh.verma@school.test',
            'phone' => '9876543210',
            'designation' => 'Teacher',
            'department' => 'Academics',
            'basic_salary' => 30000,
            'create_login' => 1,
            'portal_password' => 'secret123',
        ])->assertRedirect(route('staff.index'));

        $staff = Staff::where('employee_id', 'EMP-999')->firstOrFail();
        $user = User::where('email', 'ramesh.verma@school.test')->firstOrFail();

        $this->assertSame('TEACHER', $user->role);
        $this->assertEquals($user->id, $staff->user_id);
        $this->assertEquals($staff->id, $user->staffProfile()?->id);
    }
}
