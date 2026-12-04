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
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentHouse;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class CbseMarksheetUpgradeTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;
    private SchoolClass $class;
    private Section $section;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();
        $school->forceFill([
            'name' => 'INTERNATIONAL DELHI PUBLIC SCHOOL',
            'address' => 'BACHHOL, COLLEGE ROAD, SINGHPUR -755012',
            'phone' => '8093356383',
            'email' => 'idpsbachhol@gmail.com',
            'website' => 'www.idpsbachhol.in',
        ])->save();

        $this->session = AcademicSession::create([
            'school_id' => $school->id,
            'name' => '2025-26',
            'start_date' => '2025-04-01',
            'end_date' => '2026-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => 1, 'name' => 'STD-II']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);

        $house = StudentHouse::create(['school_id' => 1, 'name' => 'Nalanda']);
        $this->student = Student::create([
            'school_id' => 1,
            'admission_no' => '2023001',
            'roll_no' => '1',
            'first_name' => 'DIBYAJEET',
            'last_name' => 'SAHOO',
            'dob' => '2017-11-02',
            'house_id' => $house->id,
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'enrolled_at' => now(),
        ]);

        foreach ([
            ['A1', 91, 100],
            ['A2', 81, 90.99],
            ['B1', 71, 80.99],
            ['B2', 61, 70.99],
            ['C1', 51, 60.99],
            ['C2', 41, 50.99],
            ['D', 33, 40.99],
            ['E', 0, 32.99],
        ] as [$name, $min, $max]) {
            Grade::create([
                'school_id' => 1,
                'name' => $name,
                'min_percentage' => $min,
                'max_percentage' => $max,
                'grade_point' => 10,
            ]);
        }
    }

    public function test_combined_term1_and_term2_component_marks_calculate_exact_cbse_grand_total_and_percentage(): void
    {
        $this->actingAsAdmin();

        $this->post('/school/exams', [
            'name' => 'Half Yearly Examination',
            'academic_session_id' => $this->session->id,
            'type' => 'Term Exam',
            'term' => 'Term 1',
            'start_date' => '2025-09-15',
            'end_date' => '2025-09-25',
        ])->assertRedirect();

        $this->post('/school/exams', [
            'name' => 'Annual Examination',
            'academic_session_id' => $this->session->id,
            'type' => 'Final Exam',
            'term' => 'Term 2',
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-24',
        ])->assertRedirect();

        $term1 = Exam::where('term', 'Term 1')->firstOrFail();
        $term2 = Exam::where('term', 'Term 2')->firstOrFail();

        $subjectsData = [
            ['1st LANG. ENGLISH', [10, 5, 5, 79], [9.9, 5, 5, 74]],
            ['2ND LANG. HINDI', [10, 5, 5, 80], [10, 5, 5, 79]],
            ['3RD LANG. ODIA', [9.6, 5, 5, 80], [7, 5, 5, 80]],
            ['MATHEMATICS', [9.4, 5, 5, 79.5], [10, 5, 5, 80]],
            ['SCIENCE', [9.9, 5, 5, 79], [10, 5, 5, 77]],
            ['SOCIAL STUDIES', [8, 5, 5, 78], [10, 5, 5, 80]],
            ['COMPUTER', [9.8, 5, 5, 80], [10, 5, 5, 80]],
            ['GENERAL KNOWLEDGE', [9, 5, 5, 78], [9.8, 5, 5, 79]],
            ['MORAL SCIENCE', [9.6, 5, 5, 78], [10, 5, 5, 80]],
        ];

        foreach ($subjectsData as $idx => [$subName, $t1, $t2]) {
            $subject = Subject::create([
                'school_id' => 1,
                'name' => $subName,
                'code' => 'SUB-' . $idx . '-' . Str::random(3),
            ]);

            $this->post('/school/exam-schedule', [
                'exam_id' => $term1->id,
                'class_id' => $this->class->id,
                'subject_id' => $subject->id,
                'exam_date' => '2025-09-16',
                'use_components' => 1,
                'periodic_max' => 10,
                'notebook_max' => 5,
                'sea_max' => 5,
                'written_max' => 80,
                'max_marks' => 100,
                'pass_marks' => 33,
            ])->assertRedirect();

            $this->post('/school/exam-schedule', [
                'exam_id' => $term2->id,
                'class_id' => $this->class->id,
                'subject_id' => $subject->id,
                'exam_date' => '2026-03-16',
                'use_components' => 1,
                'periodic_max' => 10,
                'notebook_max' => 5,
                'sea_max' => 5,
                'written_max' => 80,
                'max_marks' => 100,
                'pass_marks' => 33,
            ])->assertRedirect();

            $s1 = ExamSchedule::where('exam_id', $term1->id)->where('subject_id', $subject->id)->firstOrFail();
            $s2 = ExamSchedule::where('exam_id', $term2->id)->where('subject_id', $subject->id)->firstOrFail();

            $this->post('/school/exam-marks/save', [
                'exam_schedule_id' => $s1->id,
                'periodic' => [$this->student->id => $t1[0]],
                'notebook' => [$this->student->id => $t1[1]],
                'sea' => [$this->student->id => $t1[2]],
                'written' => [$this->student->id => $t1[3]],
            ])->assertRedirect();

            $this->post('/school/exam-marks/save', [
                'exam_schedule_id' => $s2->id,
                'periodic' => [$this->student->id => $t2[0]],
                'notebook' => [$this->student->id => $t2[1]],
                'sea' => [$this->student->id => $t2[2]],
                'written' => [$this->student->id => $t2[3]],
            ])->assertRedirect();
        }

        // Load CBSE 10+10 Co-Scholastic & Discipline areas and grade T1 + T2
        $this->post('/school/cocurricular-areas/load-cbse')->assertRedirect();
        $this->assertSame(10, CocurricularArea::coScholastic()->count());
        $this->assertSame(10, CocurricularArea::discipline()->count());

        $this->post('/school/cocurricular-grades/save', [
            'exam_id' => $term1->id,
            'grades' => [$this->student->id => ['DRAWING' => 'A', 'REGULARITY' => 'A']],
        ])->assertRedirect();
        $this->post('/school/cocurricular-grades/save', [
            'exam_id' => $term2->id,
            'grades' => [$this->student->id => ['DRAWING' => 'A', 'REGULARITY' => 'A']],
        ])->assertRedirect();

        // Save Attendance (245/252), Rank (6), Promotion status & Date
        $this->post('/school/marksheet-remarks/save', [
            'exam_id' => $term2->id,
            'days_present' => [$this->student->id => 245],
            'total_working_days' => [$this->student->id => 252],
            'rank' => [$this->student->id => 6],
            'result_status' => [$this->student->id => 'Promoted'],
            'result_date' => '2026-03-24',
            'remarks' => [$this->student->id => 'Promoted'],
        ])->assertRedirect();

        $html = $this->get("/school/marksheet/{$this->student->id}/{$term2->id}")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('www.idpsbachhol.in', $html);
        $this->assertStringContainsString('Nalanda', $html);
        $this->assertStringContainsString('96.45', $html);
        $this->assertStringContainsString('99.45', $html);
        $this->assertStringContainsString('886.25/900', $html);
        $this->assertStringContainsString('98.47%', $html);
        $this->assertStringContainsString('245/252', $html);
        $this->assertStringContainsString('Promoted', $html);
        $this->assertStringContainsString('24/03/2026', $html);
        $this->assertStringContainsString('CO-SCHOLASTIC AREA', $html);
        $this->assertStringContainsString('DISCIPLINE', $html);

        // Batch print route also works
        $this->get('/school/marksheet/print-all?' . http_build_query([
            'class_id' => $this->class->id,
            'term1_exam_id' => $term1->id,
            'term2_exam_id' => $term2->id,
        ]))->assertOk()->assertSee('886.25/900');
    }

    public function test_component_marks_validation_rejects_scores_above_component_max(): void
    {
        $this->actingAsAdmin();

        $exam = Exam::create([
            'school_id' => 1,
            'session_id' => $this->session->id,
            'name' => 'Half Yearly',
            'type' => 'Term Exam',
            'term' => 'Term 1',
            'status' => 'Active',
        ]);
        $subject = Subject::create(['school_id' => 1, 'name' => 'Maths', 'code' => 'MTH-1']);
        $schedule = ExamSchedule::create([
            'exam_id' => $exam->id,
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
            'exam_date' => '2025-09-16',
            'periodic_max' => 10,
            'notebook_max' => 5,
            'sea_max' => 5,
            'written_max' => 80,
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);

        $this->from('/school/exam-marks/entry')
            ->post('/school/exam-marks/save', [
                'exam_schedule_id' => $schedule->id,
                'periodic' => [$this->student->id => 12],
                'notebook' => [$this->student->id => 5],
                'sea' => [$this->student->id => 5],
                'written' => [$this->student->id => 70],
            ])
            ->assertSessionHasErrors('periodic.' . $this->student->id);

        $this->assertSame(0, ExamMark::count());
    }
}
