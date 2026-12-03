<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\CocurricularGrade;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentExamRemark;
use App\Models\Subject;
use App\Models\UploadedMarksheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Deleting records in the Offline Examinations module.
 *
 * An exam's data sits in six tables and the schema declares only two of the relationships
 * (exam_schedules -> exams, exam_marks -> exam_schedules). cocurricular_grades,
 * student_exam_remarks, uploaded_marksheets and osm_sessions all carry an exam_id with no
 * foreign key behind it, so nothing in the database stopped a delete from stranding them.
 * The module's Delete button deleted the schedules and the exam row and left the rest
 * pointing at an id that no longer existed.
 *
 * These tests pin what each delete now does: what goes, what is kept and detached, and
 * what is refused outright.
 */
class ExamRecordDeleteTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;

    private SchoolClass $class;

    private Section $section;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 7']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);
        $this->subject = Subject::create([
            'school_id' => 1, 'name' => 'Physics', 'code' => 'PHY-' . Str::random(4),
        ]);
    }

    private function student(): Student
    {
        return Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Real',
            'last_name' => 'Child',
            'status' => 'active',
        ]);
    }

    private function exam(): Exam
    {
        return Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id,
            'name' => 'Mid-Term Examinations', 'type' => 'Term Exam',
            'start_date' => '2026-09-15', 'end_date' => '2026-09-28',
            'class_ids' => [$this->class->id], 'status' => 'Active', 'is_published' => true,
        ]);
    }

    /** An exam with one subject slot, one mark, one cocurricular grade and one remark. */
    private function examWithEverything(): array
    {
        $exam = $this->exam();
        $student = $this->student();

        $schedule = ExamSchedule::create([
            'exam_id' => $exam->id, 'class_id' => $this->class->id,
            'subject_id' => $this->subject->id, 'exam_date' => '2026-09-15',
            'start_time' => '09:00:00', 'end_time' => '12:00:00',
            'max_marks' => 100, 'pass_marks' => 33,
        ]);

        ExamMark::create([
            'exam_schedule_id' => $schedule->id, 'student_id' => $student->id,
            'marks_obtained' => 72, 'grade' => 'B1', 'is_absent' => false,
        ]);

        CocurricularGrade::create([
            'school_id' => 1, 'exam_id' => $exam->id, 'student_id' => $student->id,
            'area_name' => 'Art Education', 'grade' => 'A',
        ]);

        StudentExamRemark::create([
            'school_id' => 1, 'exam_id' => $exam->id, 'student_id' => $student->id,
            'class_teacher_remarks' => 'Works steadily.', 'conduct' => 'Good',
        ]);

        return [$exam, $student, $schedule];
    }

    // ------------------------------------------------- deleting an exam

    public function test_deleting_an_exam_leaves_nothing_pointing_at_it(): void
    {
        $this->actingAsAdmin();
        [$exam] = $this->examWithEverything();

        $this->post("/school/exams/{$exam->id}/delete")->assertRedirect();

        $this->assertSame(0, Exam::count());

        foreach (['exam_schedules', 'exam_marks', 'cocurricular_grades', 'student_exam_remarks'] as $table) {
            $this->assertSame(
                0,
                DB::table($table)->count(),
                "{$table} still holds rows filed under an exam that no longer exists"
            );
        }
    }

    public function test_deleting_an_exam_says_what_else_it_removed(): void
    {
        $this->actingAsAdmin();
        [$exam] = $this->examWithEverything();

        $this->post("/school/exams/{$exam->id}/delete");

        $message = session('success');
        $this->assertStringContainsString('1 subject slot(s)', $message);
        $this->assertStringContainsString('1 mark entr(ies)', $message);
        $this->assertStringContainsString('1 cocurricular grade(s)', $message);
        $this->assertStringContainsString('1 report-card remark(s)', $message);
    }

    /**
     * An uploaded marksheet is a document about one child that the school uploaded itself;
     * exam_id is only the label it was filed under. Deleting the exam must not delete the
     * document, so the label is cleared and the row stays.
     */
    public function test_deleting_an_exam_keeps_the_uploaded_marksheets_and_only_unfiles_them(): void
    {
        $this->actingAsAdmin();
        $exam = $this->exam();
        $student = $this->student();

        $upload = UploadedMarksheet::create([
            'school_id' => 1, 'student_id' => $student->id, 'exam_id' => $exam->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'title' => 'CBSE Board Marksheet', 'file_path' => 'marksheets/board.pdf',
            'is_published' => true,
        ]);

        $this->post("/school/exams/{$exam->id}/delete")->assertRedirect();

        $upload->refresh();
        $this->assertNull($upload->exam_id, 'the filing label goes');
        $this->assertSame('marksheets/board.pdf', $upload->file_path, 'the document itself stays');
        $this->assertStringContainsString('uploaded marksheet(s) were kept', session('success'));
    }

    /**
     * osm_sessions.exam_id has no foreign key, and an OMR session owns the scanned answer
     * sheets, the per-question scores and the moderation decisions. Deleting the exam would
     * leave all of that attached to nothing, so the delete is refused instead.
     */
    public function test_an_exam_with_an_omr_evaluation_session_is_not_deleted(): void
    {
        $this->actingAsAdmin();
        $exam = $this->exam();
        $student = $this->student();

        $sessionId = DB::table('osm_sessions')->insertGetId([
            'school_id' => 1, 'title' => 'Physics Mid-Term OMR',
            'school_class_id' => $this->class->id, 'subject_id' => $this->subject->id,
            'exam_id' => $exam->id, 'total_marks' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('osm_papers')->insert([
            'school_id' => 1, 'osm_session_id' => $sessionId, 'student_id' => $student->id,
            'anonymous_code' => 'OSM-PHY-2001', 'page_count' => 12,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post("/school/exams/{$exam->id}/delete")->assertRedirect();

        $this->assertSame(1, Exam::count(), 'the exam must survive');
        $this->assertSame(1, DB::table('osm_papers')->count(), 'the scanned sheet must survive');

        $error = session('error');
        $this->assertStringContainsString('cannot be deleted', $error);
        $this->assertStringContainsString('1 OMR evaluation session(s)', $error);
        $this->assertStringContainsString('1 scanned answer sheet(s)', $error);
    }

    // ------------------------------------------------- deleting a subject slot

    public function test_deleting_a_subject_slot_deletes_the_marks_entered_against_it(): void
    {
        $this->actingAsAdmin();
        [$exam, , $schedule] = $this->examWithEverything();

        $this->post("/school/exam-schedule/{$schedule->id}/delete")->assertRedirect();

        $this->assertSame(0, ExamSchedule::count());
        $this->assertSame(0, ExamMark::count());
        $this->assertSame(1, Exam::count(), 'the exam itself is untouched');
        $this->assertStringContainsString('1 mark entr(ies)', session('success'));
    }

    // ------------------------------------------------- deleting an uploaded marksheet

    /**
     * The upload is served from a public URL (/storage/marksheets/…). Deleting the row and
     * leaving the file behind kept a child's marksheet downloadable by anyone who had the
     * link, with nothing left in the database to find it by.
     */
    public function test_deleting_an_uploaded_marksheet_removes_the_file_too(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $student = $this->student();

        $this->post('/school/marksheet/upload', [
            'student_id' => $student->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'title' => 'Term 1 Report',
            'marksheet_file' => UploadedFile::fake()->create('report.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $upload = UploadedMarksheet::firstOrFail();
        Storage::disk('public')->assertExists($upload->file_path);
        $path = $upload->file_path;

        $this->post("/school/marksheet/upload/{$upload->id}/delete")->assertRedirect();

        $this->assertSame(0, UploadedMarksheet::count());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_deleting_a_marksheet_with_no_stored_file_still_succeeds(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $upload = UploadedMarksheet::create([
            'school_id' => 1, 'student_id' => $this->student()->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'title' => 'External Report',
            'file_path' => 'marksheets/external_report_1764000000.pdf',
            'is_published' => true,
        ]);

        $this->post("/school/marksheet/upload/{$upload->id}/delete")->assertRedirect();

        $this->assertSame(0, UploadedMarksheet::count());
    }

    // ------------------------------------------------- deleting an exam type

    /**
     * `exams.type` is a free-text label from a fixed dropdown, not a reference to
     * exam_types, so an exam does not hold a type back. osm_sessions.exam_type_id does.
     */
    public function test_an_exam_type_in_use_by_an_omr_session_is_not_removed(): void
    {
        $this->actingAsAdmin();

        $type = ExamType::create([
            'school_id' => 1, 'name' => 'Theory Examination', 'abbreviation' => 'TH',
            'weightage' => '80%', 'sort_order' => 1, 'is_active' => true,
        ]);
        DB::table('osm_sessions')->insert([
            'school_id' => 1, 'title' => 'Physics OMR', 'exam_type_id' => $type->id,
            'total_marks' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post("/school/exam-types/{$type->id}/delete")->assertRedirect();

        $this->assertSame(1, ExamType::count());
        $this->assertStringContainsString('1 OMR evaluation session(s)', session('error'));
    }

    public function test_an_unused_exam_type_is_removed(): void
    {
        $this->actingAsAdmin();

        $type = ExamType::create([
            'school_id' => 1, 'name' => 'Oral / Viva Voce', 'abbreviation' => 'OR',
            'weightage' => '10%', 'sort_order' => 3, 'is_active' => true,
        ]);

        $this->post("/school/exam-types/{$type->id}/delete")->assertRedirect();

        $this->assertSame(0, ExamType::count());
        $this->assertStringContainsString('removed', session('success'));
    }

    // ------------------------------------------------- what the purge then cleans up

    /**
     * uploaded_marksheets is emptied by data:purge-demo, but its files live on the `public`
     * disk rather than under public/uploads, so cleanUploadedFiles() was walking past them
     * and leaving demo marksheets on a public URL with no row naming them.
     */
    public function test_the_purge_cleans_the_marksheet_upload_directory(): void
    {
        $directories = app(\App\Services\DemoDataPurger::class)->uploadDirectories();

        $this->assertContains(
            storage_path('app/public/marksheets'),
            $directories,
            'the demo marksheet PDFs are on the public disk, not under public/uploads'
        );
    }
}
