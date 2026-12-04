<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\UploadedMarksheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AnnualProgressReportEnhancementsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private School $school;
    private AcademicSession $session;
    private SchoolClass $class;
    private Section $section;
    private Student $s1;
    private Student $s2;
    private Subject $math;
    private Exam $term1;
    private Exam $term2;
    private Exam $unpublishedExam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = $this->makeSchool();
        $this->school->update([
            'name' => 'IDPS Bachhol',
            'code' => 'IDPS',
        ]);

        $this->session = AcademicSession::create([
            'school_id' => $this->school->id,
            'name' => '2026-27',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'STD-IV']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);

        $this->s1 = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-401',
            'roll_no' => '1',
            'first_name' => 'Kiran',
            'last_name' => 'Sahoo',
            'status' => 'active',
        ]);
        Guardian::create([
            'student_id' => $this->s1->id,
            'father_name' => 'Mohan Sahoo',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->s1->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'enrolled_at' => now(),
        ]);

        $this->s2 = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-402',
            'roll_no' => '2',
            'first_name' => 'Priya',
            'last_name' => 'Nair',
            'status' => 'active',
        ]);
        Guardian::create([
            'student_id' => $this->s2->id,
            'father_name' => 'Suresh Nair',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->s2->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'enrolled_at' => now(),
        ]);

        Grade::create(['school_id' => $this->school->id, 'name' => 'A1', 'min_percentage' => 91, 'max_percentage' => 100, 'grade_point' => 10]);
        Grade::create(['school_id' => $this->school->id, 'name' => 'A2', 'min_percentage' => 81, 'max_percentage' => 90.99, 'grade_point' => 9]);
        Grade::create(['school_id' => $this->school->id, 'name' => 'B1', 'min_percentage' => 71, 'max_percentage' => 80.99, 'grade_point' => 8]);

        $this->math = Subject::create(['school_id' => $this->school->id, 'name' => 'Mathematics', 'code' => 'MATH']);

        $this->term1 = Exam::create([
            'school_id' => $this->school->id,
            'session_id' => $this->session->id,
            'name' => 'Half Yearly 2026',
            'type' => 'Term Exam',
            'term' => 'Term 1',
            'status' => 'Completed',
            'is_published' => true,
        ]);

        $this->term2 = Exam::create([
            'school_id' => $this->school->id,
            'session_id' => $this->session->id,
            'name' => 'Annual Exam 2027',
            'type' => 'Term Exam',
            'term' => 'Term 2',
            'status' => 'Completed',
            'is_published' => true,
        ]);

        $this->unpublishedExam = Exam::create([
            'school_id' => $this->school->id,
            'session_id' => $this->session->id,
            'name' => 'Draft Unit Test',
            'type' => 'Periodic Test',
            'status' => 'Active',
            'is_published' => false,
        ]);

        $t1Sched = ExamSchedule::create([
            'exam_id' => $this->term1->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
            'exam_date' => '2026-09-15',
            'periodic_max' => 10,
            'notebook_max' => 5,
            'sea_max' => 5,
            'written_max' => 80,
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);

        $t2Sched = ExamSchedule::create([
            'exam_id' => $this->term2->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
            'exam_date' => '2027-03-10',
            'periodic_max' => 10,
            'notebook_max' => 5,
            'sea_max' => 5,
            'written_max' => 80,
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);

        // s1: Term 1 = 80, Term 2 = 90 (at 30%/70% => 80*0.3 + 90*0.7 = 87)
        ExamMark::create([
            'exam_schedule_id' => $t1Sched->id,
            'student_id' => $this->s1->id,
            'periodic_marks' => 8,
            'notebook_marks' => 4,
            'sea_marks' => 4,
            'written_marks' => 64,
            'marks_obtained' => 80,
            'is_absent' => false,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $t2Sched->id,
            'student_id' => $this->s1->id,
            'periodic_marks' => 9,
            'notebook_marks' => 5,
            'sea_marks' => 5,
            'written_marks' => 71,
            'marks_obtained' => 90,
            'is_absent' => false,
        ]);

        // s2: Term 1 = 70, Term 2 = 80
        ExamMark::create([
            'exam_schedule_id' => $t1Sched->id,
            'student_id' => $this->s2->id,
            'marks_obtained' => 70,
            'is_absent' => false,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $t2Sched->id,
            'student_id' => $this->s2->id,
            'marks_obtained' => 80,
            'is_absent' => false,
        ]);
    }

    public function test_admin_can_configure_term_weightages_and_combined_report_applies_them(): void
    {
        $this->actingAsAdmin();

        // Sum != 100 must fail
        $this->post(route('exams.settings.save'), [
            'report_term1_weightage' => 30,
            'report_term2_weightage' => 60,
        ])->assertSessionHasErrors('report_term1_weightage');

        // Valid 30% + 70%
        $this->post(route('exams.settings.save'), [
            'report_term1_weightage' => 30,
            'report_term2_weightage' => 70,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(30.0, (float) $this->school->fresh()->report_term1_weightage);
        $this->assertEquals(70.0, (float) $this->school->fresh()->report_term2_weightage);

        // 80 * 0.30 + 90 * 0.70 = 24 + 63 = 87
        $this->get(route('exams.marksheet.show', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'term1_exam_id' => $this->term1->id,
            'term2_exam_id' => $this->term2->id,
        ]))
            ->assertOk()
            ->assertSee('30% T1 + 70% T2')
            ->assertSee('87/100')
            ->assertSee('A2')
            ->assertSee('Download PDF');
    }

    public function test_direct_pdf_download_generates_valid_single_and_batch_pdfs(): void
    {
        $this->actingAsAdmin();

        $singleRes = $this->get(route('exams.marksheet.pdf', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'term1_exam_id' => $this->term1->id,
            'term2_exam_id' => $this->term2->id,
        ]));

        $singleRes->assertOk();
        $this->assertSame('application/pdf', $singleRes->headers->get('Content-Type'));
        $singleBody = $singleRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $singleBody);
        $this->assertStringContainsString('%%EOF', $singleBody);
        $this->assertStringContainsString('KIRAN SAHOO', $singleBody);
        $this->assertStringContainsString('/Count 1', $singleBody);

        $batchRes = $this->get(route('exams.marksheet.pdf-all', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'term1_exam_id' => $this->term1->id,
            'term2_exam_id' => $this->term2->id,
        ]));

        $batchRes->assertOk();
        $this->assertSame('application/pdf', $batchRes->headers->get('Content-Type'));
        $batchBody = $batchRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $batchBody);
        $this->assertStringContainsString('/Count 2', $batchBody);
        $this->assertStringContainsString('KIRAN SAHOO', $batchBody);
        $this->assertStringContainsString('PRIYA NAIR', $batchBody);
    }

    public function test_student_portal_restricts_to_own_published_reports_and_blocks_staff_modules(): void
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => 'STUDENT',
            'email' => 'kiran.student@school.test',
        ]);
        $this->s1->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser);

        // Portal Dashboard & Index work cleanly and show ONLY published exams
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kiran Sahoo')
            ->assertSee('Annual Progress Reports');

        $this->get(route('portal.progress-reports.index'))
            ->assertOk()
            ->assertSee('Annual Exam 2027')
            ->assertSee('Half Yearly 2026')
            ->assertDontSee('Draft Unit Test');

        // Own published report card + PDF download succeed
        $this->get(route('portal.progress-reports.show', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'term1_exam_id' => $this->term1->id,
            'term2_exam_id' => $this->term2->id,
        ]))->assertOk()->assertSee('Kiran Sahoo');

        $pdfRes = $this->get(route('portal.progress-reports.pdf', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'term1_exam_id' => $this->term1->id,
            'term2_exam_id' => $this->term2->id,
        ]));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // Unpublished exam is blocked (403)
        $this->get(route('portal.progress-reports.show', [
            'student_id' => $this->s1->id,
            'exam_id' => $this->unpublishedExam->id,
        ]))->assertForbidden();

        // Another student's report & PDF are blocked (403)
        $this->get(route('portal.progress-reports.show', [
            'student_id' => $this->s2->id,
            'exam_id' => $this->term2->id,
        ]))->assertForbidden();

        $this->get(route('portal.progress-reports.pdf', [
            'student_id' => $this->s2->id,
            'exam_id' => $this->term2->id,
        ]))->assertForbidden();

        // Staff / Admin / Finance modules are blocked (403)
        $this->get(route('students.index'))->assertForbidden();
        $this->get(route('exams.create'))->assertForbidden();
        $this->get(route('fees.collect'))->assertForbidden();
    }

    public function test_parent_portal_shows_linked_children_and_published_uploaded_marksheets_only(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->create('annual_report.pdf', 20, 'application/pdf')->store('marksheets', 'public');

        $pubUpload = UploadedMarksheet::create([
            'school_id' => $this->school->id,
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'title' => 'Official Signed Annual Card',
            'file_path' => $path,
            'is_published' => true,
        ]);

        $draftUpload = UploadedMarksheet::create([
            'school_id' => $this->school->id,
            'student_id' => $this->s1->id,
            'exam_id' => $this->term2->id,
            'title' => 'Draft Unreleased Scan',
            'file_path' => $path,
            'is_published' => false,
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => 'PARENT',
            'email' => 'mohan.parent@school.test',
        ]);
        $this->s1->guardian->update(['parent_account_id' => $parentUser->id]);

        $this->actingAs($parentUser);

        $this->get(route('portal.progress-reports.index'))
            ->assertOk()
            ->assertSee('Kiran Sahoo')
            ->assertSee('Official Signed Annual Card')
            ->assertDontSee('Draft Unreleased Scan');

        $this->get(route('portal.progress-reports.upload-download', $pubUpload->id))->assertOk();
        $this->get(route('portal.progress-reports.upload-download', $draftUpload->id))->assertForbidden();

        // Unlinked child is forbidden
        $this->get(route('portal.progress-reports.show', [
            'student_id' => $this->s2->id,
            'exam_id' => $this->term2->id,
        ]))->assertForbidden();
    }
}
