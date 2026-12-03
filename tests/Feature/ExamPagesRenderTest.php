<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Every page of the Offline Examinations module opens.
 *
 * ModuleDashboardsRenderTest only ever asked for exams.dashboard, so the ten screens
 * behind it were never requested by a test.
 */
class ExamPagesRenderTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $session->makeCurrent();

        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 7']);
        $section = Section::create(['class_id' => $class->id, 'name' => 'A']);
        Subject::create(['school_id' => 1, 'name' => 'Physics', 'code' => 'PHY-' . Str::random(4)]);

        $student = Student::create([
            'school_id' => 1, 'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Real', 'last_name' => 'Child', 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'session_id' => $session->id,
            'class_id' => $class->id, 'section_id' => $section->id, 'enrolled_at' => now(),
        ]);
    }

    public static function pages(): array
    {
        return [
            'dashboard' => ['/school/exams-dashboard'],
            'manage exams' => ['/school/exams'],
            'create exam' => ['/school/exams/create'],
            'exam types' => ['/school/exam-types'],
            'exam schedule' => ['/school/exam-schedule'],
            'enter marks' => ['/school/exam-marks/entry'],
            'cocurricular grades' => ['/school/cocurricular-grades'],
            'grades' => ['/school/grades'],
            'marksheet directory' => ['/school/marksheet'],
            'upload marksheet' => ['/school/marksheet/upload'],
            'uploaded marksheet list' => ['/school/marksheet/upload-list'],
            'marksheet remarks' => ['/school/marksheet-remarks'],
            'admit cards' => ['/school/admit-cards'],
        ];
    }

    /** @dataProvider pages */
    public function test_the_page_opens(string $url): void
    {
        $this->actingAsAdmin();

        $this->get($url)->assertOk();
    }
}
