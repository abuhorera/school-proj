<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\CocurricularArea;
use App\Models\CocurricularGrade;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\SchoolComplianceProfile;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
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
 * What the Offline Examinations module reads from the database and what it prints.
 *
 * Every screen in this module was reading the student record through attribute names that
 * were not columns and had no accessors — `admission_number`, `roll_number`,
 * `date_of_birth` against `admission_no`, `roll_no`, `dob`. Eloquent returns null for an
 * attribute it does not know, silently, so each read fell through to the view's fallback:
 * a blank admission number, the row position printed as a roll number, a literal '12' on
 * the admit card, and a hardcoded 14-08-2011 as the date of birth on the report card.
 *
 * The printed header was the demo school throughout — its address, phone, email, CBSE
 * affiliation number and school code as literal text next to the real school's name — and
 * the Overall Result was the word PASSED whatever the marks said.
 */
class ExamModuleIntegrityTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;

    private SchoolClass $class;

    private Section $section;

    private Subject $subject;

    private Student $student;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();
        $school->forceFill([
            'code' => 'REAL-01',
            'address' => '12 Real Road, Actual City',
            'phone' => '+91 90000 00001',
            'email' => 'office@realschool.test',
        ])->save();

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

        $this->student = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-9001', 'roll_no' => '37',
            'first_name' => 'Real', 'last_name' => 'Child', 'dob' => '2012-03-04',
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->student->id, 'session_id' => $this->session->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'enrolled_at' => now(),
        ]);

        $this->exam = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id,
            'name' => 'Mid-Term Examinations', 'type' => 'Term Exam',
            'start_date' => '2026-09-15', 'end_date' => '2026-09-28',
            'class_ids' => [$this->class->id], 'status' => 'Active', 'is_published' => true,
        ]);
    }

    private function schedule(int $max = 100, int $pass = 33): ExamSchedule
    {
        return ExamSchedule::create([
            'exam_id' => $this->exam->id, 'class_id' => $this->class->id,
            'subject_id' => $this->subject->id, 'exam_date' => '2026-09-15',
            'start_time' => '09:00:00', 'end_time' => '12:00:00',
            'max_marks' => $max, 'pass_marks' => $pass,
        ]);
    }

    private function reportCard(): string
    {
        return $this->get("/school/marksheet/{$this->student->id}/{$this->exam->id}")
            ->assertOk()
            ->getContent();
    }

    // ------------------------------------------------- the record is what is read

    public function test_the_student_record_is_what_the_report_card_prints(): void
    {
        $this->actingAsAdmin();

        $html = $this->reportCard();

        $this->assertStringContainsString('ADM-9001', $html, 'the recorded admission number');
        $this->assertStringContainsString('04-03-2012', $html, 'the recorded date of birth');
        $this->assertStringContainsString('>37<', $html, 'the recorded roll number');
        $this->assertStringNotContainsString('14-08-2011', $html, 'the invented date of birth is gone');
    }

    public function test_the_admit_card_prints_the_recorded_roll_number(): void
    {
        $this->actingAsAdmin();

        $html = $this->get("/school/admit-cards/print/{$this->student->id}/{$this->exam->id}")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('ADM-9001', $html);
        $this->assertStringContainsString('>37<', $html);
    }

    public function test_the_student_accessors_read_the_real_columns(): void
    {
        $student = $this->student->fresh();

        $this->assertSame('ADM-9001', $student->admission_number);
        $this->assertSame('37', $student->roll_number);
        // `dob` is cast to a date, so the accessor hands back the same Carbon instance.
        $this->assertSame('2012-03-04', $student->date_of_birth->toDateString());
    }

    public function test_a_student_with_nothing_recorded_prints_no_invented_values(): void
    {
        $this->actingAsAdmin();
        $this->student->forceFill(['dob' => null, 'roll_no' => null])->save();

        $html = $this->reportCard();

        $this->assertStringNotContainsString('14-08-2011', $html);
        $this->assertStringNotContainsString('>12<', $html, 'nor the admit card literal');
    }

    // ------------------------------------------------- the school identity

    public function test_the_printed_header_is_this_school_not_the_demo_one(): void
    {
        $this->actingAsAdmin();
        SchoolComplianceProfile::create([
            'school_id' => 1, 'board' => 'CISCE', 'affiliation_no' => 'AF-55555',
        ]);

        foreach ([
            $this->reportCard(),
            $this->get("/school/admit-cards/print/{$this->student->id}/{$this->exam->id}")->assertOk()->getContent(),
        ] as $html) {
            $this->assertStringNotContainsString('2130842', $html, 'the invented affiliation number');
            $this->assertStringNotContainsString('yugschool.com', $html, 'the demo email');
            $this->assertStringNotContainsString('98111 22334', $html, 'the demo phone');
            $this->assertStringNotContainsString('Knowledge Park', $html, 'the demo address');
            $this->assertStringContainsString('AF-55555', $html, 'the recorded affiliation number');
            $this->assertStringContainsString('CISCE', $html, 'the recorded board');
            $this->assertStringContainsString('12 Real Road, Actual City', $html);
        }
    }

    public function test_the_report_card_omits_accreditation_the_school_has_not_entered(): void
    {
        $this->actingAsAdmin();

        $html = $this->reportCard();

        $this->assertStringNotContainsString('Affiliation No:', $html, 'no profile, so no affiliation line');
        $this->assertStringContainsString('REAL-01', $html, 'the school code is on record, so it shows');
    }

    public function test_the_session_on_the_card_comes_from_the_exam(): void
    {
        $this->actingAsAdmin();

        $html = $this->reportCard();

        $this->assertStringContainsString('Session 2026-27', $html);
        $this->assertStringNotContainsString('Session 2026-2027', $html, 'not the hardcoded label');
    }

    // ------------------------------------------------- the result is computed

    public function test_the_result_is_blank_until_there_are_marks(): void
    {
        $this->actingAsAdmin();

        $html = $this->reportCard();

        $this->assertStringContainsString('Not assessed', $html);
        $this->assertStringNotContainsString('PASSED', $html, 'nothing was marked, so nothing passed');
    }

    public function test_a_student_below_the_pass_mark_is_not_printed_as_passed(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule(max: 100, pass: 33);
        ExamMark::create([
            'exam_schedule_id' => $schedule->id, 'student_id' => $this->student->id,
            'marks_obtained' => 18, 'grade' => 'E', 'is_absent' => false,
        ]);

        $html = $this->reportCard();

        $this->assertStringContainsString('NOT PASSED', $html);
    }

    public function test_a_student_above_the_pass_mark_is_printed_as_passed(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule(max: 100, pass: 33);
        ExamMark::create([
            'exam_schedule_id' => $schedule->id, 'student_id' => $this->student->id,
            'marks_obtained' => 72, 'grade' => 'B1', 'is_absent' => false,
        ]);

        $html = $this->reportCard();

        $this->assertStringContainsString('PASSED', $html);
        $this->assertStringNotContainsString('NOT PASSED', $html);
    }

    public function test_the_overall_grade_is_blank_when_no_tier_covers_it(): void
    {
        $this->actingAsAdmin();
        // A scale with a hole in it: 60 falls in no tier.
        Grade::create(['school_id' => 1, 'name' => 'A1', 'min_percentage' => 91, 'max_percentage' => 100, 'grade_point' => 10]);

        $schedule = $this->schedule();
        ExamMark::create([
            'exam_schedule_id' => $schedule->id, 'student_id' => $this->student->id,
            'marks_obtained' => 60, 'grade' => null, 'is_absent' => false,
        ]);

        $html = $this->reportCard();

        $this->assertStringNotContainsString('>D</td>', $html, "'D' was the invented default");
    }

    // ------------------------------------------------- the card reads its own exam

    /**
     * Both of these used to fall back to `exam_id = 1`, which printed another exam's
     * cocurricular grades and another teacher's remark onto the card.
     */
    public function test_the_card_never_borrows_another_exams_grades_and_remarks(): void
    {
        $this->actingAsAdmin();

        $other = Exam::create([
            'school_id' => 1, 'session_id' => $this->session->id,
            'name' => 'Some Other Exam', 'type' => 'Periodic Test',
            'start_date' => '2026-07-10', 'end_date' => '2026-07-18',
            'class_ids' => [$this->class->id], 'status' => 'Completed', 'is_published' => true,
        ]);

        CocurricularGrade::create([
            'school_id' => 1, 'exam_id' => $other->id, 'student_id' => $this->student->id,
            'area_name' => 'Art Education (Drawing & Sketching)', 'grade' => 'A',
            'remarks' => 'BORROWED-COCURRICULAR',
        ]);
        StudentExamRemark::create([
            'school_id' => 1, 'exam_id' => $other->id, 'student_id' => $this->student->id,
            'class_teacher_remarks' => 'BORROWED-REMARK',
        ]);

        $html = $this->reportCard();

        $this->assertStringNotContainsString('BORROWED-COCURRICULAR', $html);
        $this->assertStringNotContainsString('BORROWED-REMARK', $html);
    }

    public function test_the_principal_remark_is_saved_and_printed(): void
    {
        $this->actingAsAdmin();

        $this->post('/school/marksheet-remarks/save', [
            'exam_id' => $this->exam->id,
            'remarks' => [$this->student->id => 'Works steadily.'],
            'principal_remarks' => [$this->student->id => 'Commended by the school.'],
        ])->assertRedirect();

        $this->assertSame(
            'Commended by the school.',
            StudentExamRemark::where('student_id', $this->student->id)->value('principal_remarks')
        );

        $this->assertStringContainsString('Commended by the school.', $this->reportCard());
    }

    // ------------------------------------------------- the section filters work

    public function test_the_section_filter_is_not_empty(): void
    {
        $this->actingAsAdmin();

        $this->get('/school/exam-marks/entry')
            ->assertOk()
            ->assertViewHas('sections', fn ($sections) => $sections->count() === 1);
    }

    public function test_the_section_list_narrows_to_the_chosen_class(): void
    {
        $this->actingAsAdmin();
        $other = SchoolClass::create(['school_id' => 1, 'name' => 'Class 8']);
        Section::create(['class_id' => $other->id, 'name' => 'A']);

        $this->get('/school/exam-marks/entry')
            ->assertViewHas('sections', fn ($s) => $s->count() === 2);

        $this->get('/school/exam-marks/entry?class_id=' . $this->class->id)
            ->assertViewHas('sections', fn ($s) => $s->count() === 1 && (int) $s->first()->class_id === $this->class->id);
    }

    public function test_the_section_scope_reaches_sections_through_their_class(): void
    {
        $this->assertSame(1, Section::forSchool(1)->count());
    }

    // ------------------------------------------------- marks are validated

    public function test_a_mark_above_the_papers_maximum_is_refused(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule(max: 50);

        $this->from('/school/exam-marks/entry')
            ->post('/school/exam-marks/save', [
                'exam_schedule_id' => $schedule->id,
                'marks' => [$this->student->id => 120],
            ])
            ->assertSessionHasErrors('marks.' . $this->student->id);

        $this->assertSame(0, ExamMark::count(), 'nothing is stored');
    }

    public function test_a_negative_mark_is_refused(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule();

        $this->from('/school/exam-marks/entry')
            ->post('/school/exam-marks/save', [
                'exam_schedule_id' => $schedule->id,
                'marks' => [$this->student->id => -5],
            ])
            ->assertSessionHasErrors('marks.' . $this->student->id);
    }

    public function test_a_blank_mark_is_not_stored_as_zero(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule();

        $this->post('/school/exam-marks/save', [
            'exam_schedule_id' => $schedule->id,
            'marks' => [$this->student->id => ''],
        ])->assertRedirect();

        $this->assertSame(0, ExamMark::count(), 'an untouched row records nothing');
    }

    public function test_marks_are_not_stored_for_a_student_outside_the_class(): void
    {
        $this->actingAsAdmin();
        $schedule = $this->schedule();

        $outsider = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-7777',
            'first_name' => 'Other', 'last_name' => 'Child', 'status' => 'active',
        ]);

        $this->post('/school/exam-marks/save', [
            'exam_schedule_id' => $schedule->id,
            'marks' => [$this->student->id => 55, $outsider->id => 99],
        ])->assertRedirect();

        $this->assertSame(1, ExamMark::count());
        $this->assertEquals($this->student->id, ExamMark::first()->student_id);
    }

    // ------------------------------------------------- the exam type filter

    public function test_the_type_filter_matches_the_values_exams_actually_hold(): void
    {
        $this->actingAsAdmin();

        $this->get('/school/exams?type=Term Exam')
            ->assertOk()
            ->assertSee('Mid-Term Examinations');
    }

    public function test_an_exam_type_outside_the_list_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->from('/school/exams/create')
            ->post('/school/exams', [
                'name' => 'Invented Type Exam',
                'session_id' => $this->session->id,
                'type' => 'Theory Examination',
            ])
            ->assertSessionHasErrors('type');
    }

    // ------------------------------------------------- uploaded marksheets

    public function test_an_upload_with_no_file_records_no_file_path(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $this->post('/school/marksheet/upload', [
            'student_id' => $this->student->id,
            'title' => 'External Report',
        ])->assertRedirect();

        $upload = UploadedMarksheet::firstOrFail();
        $this->assertNull($upload->file_path, 'no invented path to a file that was never uploaded');
        $this->assertNull($upload->class_id, 'and no defaulting to class 1');
        $this->assertNull($upload->section_id);
    }

    public function test_an_upload_against_a_student_who_does_not_exist_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->from('/school/marksheet/upload')
            ->post('/school/marksheet/upload', [
                'student_id' => 999999,
                'title' => 'Ghost Report',
            ])
            ->assertSessionHasErrors('student_id');

        $this->assertSame(0, UploadedMarksheet::count());
    }

    public function test_a_stored_marksheet_can_be_downloaded(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $this->post('/school/marksheet/upload', [
            'student_id' => $this->student->id,
            'title' => 'Term 1 Report',
            'marksheet_file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'),
        ])->assertRedirect();

        $upload = UploadedMarksheet::firstOrFail();

        $this->get("/school/marksheet/upload/{$upload->id}/download")
            ->assertOk()
            ->assertDownload('Term 1 Report.pdf');
    }

    public function test_downloading_a_marksheet_with_no_file_says_so(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $upload = UploadedMarksheet::create([
            'school_id' => 1, 'student_id' => $this->student->id,
            'title' => 'External Report', 'file_path' => null, 'is_published' => true,
        ]);

        $this->get("/school/marksheet/upload/{$upload->id}/download")->assertRedirect();
        $this->assertStringContainsString('No file is stored', session('error'));
    }

    public function test_the_upload_list_invents_no_class_or_exam(): void
    {
        $this->actingAsAdmin();

        UploadedMarksheet::create([
            'school_id' => 1, 'student_id' => $this->student->id,
            'title' => 'Unfiled Report', 'is_published' => true,
        ]);

        $html = $this->get('/school/marksheet/upload-list')->assertOk()->getContent();

        $this->assertStringNotContainsString('Nursery', $html, 'a class the child was never in');
        $this->assertStringNotContainsString('General Assessment', $html, 'an exam that does not exist');
        $this->assertStringContainsString('No file', $html, 'the chip reflects what is stored');
    }

    // ------------------------------------------------- cocurricular areas

    public function test_the_areas_come_from_the_database(): void
    {
        $this->actingAsAdmin();

        $this->get('/school/cocurricular-grades')->assertOk();

        $this->assertSame(
            count(CocurricularArea::DEFAULTS),
            CocurricularArea::count(),
            'a school with no list set up starts from the defaults'
        );

        CocurricularArea::create(['school_id' => 1, 'name' => 'Music & Rhythm', 'sort_order' => 9]);

        $this->get('/school/cocurricular-grades')
            ->assertOk()
            ->assertSee('Music & Rhythm')
            ->assertViewHas('areas', fn ($areas) => in_array('Music & Rhythm', $areas, true));
    }

    public function test_an_area_can_be_added(): void
    {
        $this->actingAsAdmin();

        $this->post('/school/cocurricular-areas', ['name' => 'Debating'])->assertRedirect();

        $this->assertTrue(CocurricularArea::where('name', 'Debating')->exists());
    }

    public function test_an_area_with_grades_recorded_is_retired_not_deleted(): void
    {
        $this->actingAsAdmin();
        $area = CocurricularArea::create(['school_id' => 1, 'name' => 'Debating', 'sort_order' => 9]);
        CocurricularGrade::create([
            'school_id' => 1, 'exam_id' => $this->exam->id, 'student_id' => $this->student->id,
            'area_name' => 'Debating', 'grade' => 'A',
        ]);

        $this->post("/school/cocurricular-areas/{$area->id}/delete")->assertRedirect();

        $area->refresh();
        $this->assertFalse($area->is_active, 'the row stays so its grades still mean something');
        $this->assertSame(1, CocurricularGrade::where('area_name', 'Debating')->count());
    }

    public function test_an_unused_area_is_deleted_outright(): void
    {
        $this->actingAsAdmin();
        $area = CocurricularArea::create(['school_id' => 1, 'name' => 'Debating', 'sort_order' => 9]);

        $this->post("/school/cocurricular-areas/{$area->id}/delete")->assertRedirect();

        $this->assertNull(CocurricularArea::find($area->id));
    }

    public function test_a_grade_for_an_area_the_school_does_not_list_is_ignored(): void
    {
        $this->actingAsAdmin();
        CocurricularArea::seedDefaults(1);

        $this->post('/school/cocurricular-grades/save', [
            'exam_id' => $this->exam->id,
            'grades' => [
                $this->student->id => [
                    'Discipline & Moral Ethics' => 'A',
                    'Not An Area The School Grades' => 'A',
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(1, CocurricularGrade::count());
        $this->assertSame('Discipline & Moral Ethics', CocurricularGrade::first()->area_name);
    }

    public function test_the_areas_survive_the_demo_purge(): void
    {
        CocurricularArea::seedDefaults(1);

        app(\App\Services\DemoDataPurger::class)->run();

        $this->assertSame(
            count(CocurricularArea::DEFAULTS),
            CocurricularArea::count(),
            'the list of areas is setup, not demo content'
        );
        $this->assertSame(0, DB::table('cocurricular_grades')->count(), 'the grades under them are records');
    }
}
