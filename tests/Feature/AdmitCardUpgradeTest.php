<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\Guardian;
use App\Models\School;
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

class AdmitCardUpgradeTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private School $school;
    private AcademicSession $session;
    private SchoolClass $classV;
    private SchoolClass $classVI;
    private Section $sectionA;
    private Section $sectionB;
    private Student $s1;
    private Student $s2;
    private Student $otherClassStudent;
    private Exam $exam;
    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'International Delhi Public School',
            'code' => 'IDPS',
            'address' => 'At/Po- Bachhol, College Road Singhpur, Jajpur, Odisha- 755012',
            'phone' => '+91 8984566382',
            'email' => 'idpsbachhol@gmail.com',
        ]);

        $this->session = AcademicSession::create([
            'school_id' => $this->school->id,
            'name' => '2026-27',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->classV = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'V']);
        $this->sectionA = Section::create(['class_id' => $this->classV->id, 'name' => 'A']);

        $this->classVI = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'VI']);
        $this->sectionB = Section::create(['class_id' => $this->classVI->id, 'name' => 'B']);

        $this->s1 = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => '2023058',
            'roll_no' => '4',
            'first_name' => 'Kailash',
            'last_name' => 'Panda',
            'status' => 'active',
        ]);
        Guardian::create([
            'student_id' => $this->s1->id,
            'father_name' => 'Pradeep Panda',
            'father_phone' => '9876543210',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->s1->id,
            'session_id' => $this->session->id,
            'class_id' => $this->classV->id,
            'section_id' => $this->sectionA->id,
            'enrolled_at' => now(),
        ]);

        $this->s2 = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => '2023059',
            'roll_no' => '5',
            'first_name' => 'Ananya',
            'last_name' => 'Mohanty',
            'status' => 'active',
        ]);
        Guardian::create([
            'student_id' => $this->s2->id,
            'father_name' => 'Ramesh Mohanty',
            'father_phone' => '9876543211',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->s2->id,
            'session_id' => $this->session->id,
            'class_id' => $this->classV->id,
            'section_id' => $this->sectionA->id,
            'enrolled_at' => now(),
        ]);

        $this->otherClassStudent = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => '2023099',
            'roll_no' => '1',
            'first_name' => 'Rohan',
            'last_name' => 'Verma',
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->otherClassStudent->id,
            'session_id' => $this->session->id,
            'class_id' => $this->classVI->id,
            'section_id' => $this->sectionB->id,
            'enrolled_at' => now(),
        ]);

        $this->math = Subject::create([
            'school_id' => $this->school->id,
            'name' => 'Mathematics',
            'code' => 'MATH',
        ]);

        $this->exam = Exam::create([
            'school_id' => $this->school->id,
            'session_id' => $this->session->id,
            'name' => 'Periodic Test 2',
            'type' => 'Periodic Test',
            'term' => 'Term 2',
            'start_date' => '2026-11-25',
            'end_date' => '2026-12-02',
            'status' => 'Active',
        ]);

        ExamSchedule::create([
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
            'subject_id' => $this->math->id,
            'exam_date' => '2026-11-25',
            'start_time' => '09:00 AM',
            'end_time' => '11:00 AM',
            'room_no' => 'Hall-101',
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
    }

    public function test_admit_card_register_displays_dynamic_admit_card_number_guardian_and_batch_print_buttons(): void
    {
        $this->actingAsAdmin();

        $expectedAdmitNo1 = 'IDPS/2026-27/' . str_pad((string) $this->s1->id, 5, '0', STR_PAD_LEFT);
        $expectedAdmitNo2 = 'IDPS/2026-27/' . str_pad((string) $this->s2->id, 5, '0', STR_PAD_LEFT);

        $res = $this->get(route('exams.admit-cards', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
            'section_id' => $this->sectionA->id,
        ]));

        $res->assertOk()
            ->assertSee($expectedAdmitNo1)
            ->assertSee($expectedAdmitNo2)
            ->assertSee('Kailash Panda')
            ->assertSee('Pradeep Panda')
            ->assertSee('Print All (Compact Slip)')
            ->assertSee('Print All (Detailed)')
            ->assertDontSee('HT-26-');
    }

    public function test_compact_admit_card_prints_idps_layout_with_commencing_date_and_seal(): void
    {
        $this->actingAsAdmin();

        $expectedAdmitNo = 'IDPS/2026-27/' . str_pad((string) $this->s1->id, 5, '0', STR_PAD_LEFT);

        $res = $this->get(route('exams.admit-cards.print', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->exam->id,
            'format' => 'compact',
        ]));

        $res->assertOk()
            ->assertSee('International Delhi Public School')
            ->assertSee('At/Po- Bachhol, College Road Singhpur, Jajpur, Odisha- 755012')
            ->assertSee('+91 8984566382')
            ->assertSee('idpsbachhol@gmail.com')
            ->assertSee('ADMIT CARD')
            ->assertSee('Admit Card NO:')
            ->assertSee($expectedAdmitNo)
            ->assertSee('Name of the student:')
            ->assertSee('Kailash Panda')
            ->assertSee('Guardians Name:')
            ->assertSee('Pradeep Panda')
            ->assertSee('Student Id:')
            ->assertSee('2023058')
            ->assertSee('CLASS:')
            ->assertSee('ROLL NO.')
            ->assertSee('25/11/2026')
            ->assertSee('Periodic Test 2')
            ->assertSee('N.B Keep this card safely and must bring to the exam venue on every exam date.')
            ->assertSee('EXAMINATION AUTHORITY')
            ->assertSee('SCHOOL SEAL');
    }

    public function test_detailed_admit_card_prints_timetable_and_candidate_details(): void
    {
        $this->actingAsAdmin();

        $res = $this->get(route('exams.admit-cards.print', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->exam->id,
            'format' => 'detailed',
        ]));

        $res->assertOk()
            ->assertSee('Examination Admit Card / Hall Ticket')
            ->assertSee('Kailash Panda')
            ->assertSee('Mathematics')
            ->assertSee('Hall-101')
            ->assertSee('25-11-2026');
    }

    public function test_batch_print_all_renders_all_students_of_selected_class_in_compact_and_detailed_modes(): void
    {
        $this->actingAsAdmin();

        $compactRes = $this->get(route('exams.admit-cards.print-all', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
            'section_id' => $this->sectionA->id,
            'format' => 'compact',
        ]));

        $compactRes->assertOk()
            ->assertSee('Kailash Panda')
            ->assertSee('Pradeep Panda')
            ->assertSee('Ananya Mohanty')
            ->assertSee('Ramesh Mohanty')
            ->assertDontSee('Rohan Verma');

        $detailedRes = $this->get(route('exams.admit-cards.print-all', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
            'section_id' => $this->sectionA->id,
            'format' => 'detailed',
        ]));

        $detailedRes->assertOk()
            ->assertSee('Examination Admit Card / Hall Ticket')
            ->assertSee('Kailash Panda')
            ->assertSee('Ananya Mohanty')
            ->assertSee('Mathematics')
            ->assertDontSee('Rohan Verma');
    }

    public function test_scoped_teacher_sees_only_assigned_class_on_admit_cards_and_is_blocked_from_unassigned(): void
    {
        $teacherUser = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => 'TEACHER',
            'email' => 'class5teacher@idps.test',
        ]);

        $staff = Staff::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'employee_id' => 'EMP-901',
            'first_name' => 'Seema',
            'last_name' => 'Patel',
            'email' => 'class5teacher@idps.test',
            'designation' => 'Teacher',
            'department' => 'Academics',
            'status' => 'active',
        ]);

        // Assign as class teacher of Class V Section A only
        $this->sectionA->update(['in_charge_teacher_id' => $staff->id]);

        $this->actingAs($teacherUser);

        // Allowed for Class V
        $this->get(route('exams.admit-cards', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
        ]))->assertOk()->assertSee('Kailash Panda')->assertDontSee('Rohan Verma');

        $this->get(route('exams.admit-cards.print', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->exam->id,
        ]))->assertOk()->assertSee('Kailash Panda');

        $this->get(route('exams.admit-cards.print-all', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classV->id,
        ]))->assertOk()->assertSee('Kailash Panda')->assertSee('Ananya Mohanty');

        // Blocked for Class VI student / batch print
        $this->get(route('exams.admit-cards.print', [
            'student_id' => $this->otherClassStudent->id,
            'exam_id' => $this->exam->id,
        ]))->assertForbidden();

        $this->get(route('exams.admit-cards.print-all', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->classVI->id,
        ]))->assertForbidden();
    }
}
