<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentElective;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The two academics write paths that reported success without doing the work.
 *
 *  - storeAssignElectives() read the ticked students, loaded the subject only to name it
 *    in the flash message, and returned "Assigned 'French' to 12 students successfully"
 *    without a single database write. There was no table behind the screen at all, so no
 *    report could say which students took which elective.
 *  - storeAssignSubjects() deleted every class_subjects row for the class and re-inserted
 *    them with no teacher_id, so re-saving a class's subject list silently discarded every
 *    subject-teacher mapping — including the ones the Academics dashboard counts.
 */
class AcademicsAssignmentsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;

    private SchoolClass $class;

    private Section $sectionA;

    private Section $sectionB;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => $school->id, 'name' => 'Class 9']);
        $this->sectionA = Section::create(['class_id' => $this->class->id, 'name' => 'A']);
        $this->sectionB = Section::create(['class_id' => $this->class->id, 'name' => 'B']);

        $this->actingAsAdmin();
    }

    private function enrolledStudent(?Section $section = null): Student
    {
        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => ($section ?? $this->sectionA)->id,
            'enrolled_at' => now(),
        ]);

        return $student;
    }

    private function postElectives(Subject $subject, array $studentIds, ?Section $section = null)
    {
        return $this->post(route('academics.assign-electives.store'), [
            'class_id' => $this->class->id,
            'section_id' => ($section ?? $this->sectionA)->id,
            'subject_id' => $subject->id,
            'student_ids' => $studentIds,
        ]);
    }

    // ------------------------------------------------------- electives are persisted

    public function test_an_elective_choice_is_written_to_the_database(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $one = $this->enrolledStudent();
        $two = $this->enrolledStudent();

        $this->postElectives($french, [$one->id, $two->id])->assertRedirect();

        $this->assertDatabaseCount('student_electives', 2);
        $this->assertDatabaseHas('student_electives', [
            'student_id' => $one->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => $this->sectionA->id,
            'subject_id' => $french->id,
        ]);
    }

    public function test_unticking_a_student_removes_their_choice(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $stays = $this->enrolledStudent();
        $drops = $this->enrolledStudent();

        $this->postElectives($french, [$stays->id, $drops->id]);
        $this->assertDatabaseCount('student_electives', 2);

        $this->postElectives($french, [$stays->id]);

        $this->assertDatabaseCount('student_electives', 1);
        $this->assertDatabaseMissing('student_electives', [
            'student_id' => $drops->id, 'subject_id' => $french->id,
        ]);
    }

    public function test_saving_the_same_roster_twice_does_not_duplicate_it(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $student = $this->enrolledStudent();

        $this->postElectives($french, [$student->id]);
        $this->postElectives($french, [$student->id]);

        $this->assertDatabaseCount('student_electives', 1);
    }

    public function test_one_electives_roster_does_not_disturb_another_subject(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $sanskrit = Subject::create(['school_id' => 1, 'name' => 'Sanskrit', 'is_elective' => 1]);
        $student = $this->enrolledStudent();

        $this->postElectives($french, [$student->id]);
        $this->postElectives($sanskrit, [$student->id]);

        $this->assertDatabaseCount('student_electives', 2);
        $this->assertDatabaseHas('student_electives', ['student_id' => $student->id, 'subject_id' => $french->id]);
    }

    public function test_another_sections_roster_is_left_alone(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $inA = $this->enrolledStudent($this->sectionA);
        $inB = $this->enrolledStudent($this->sectionB);

        $this->postElectives($french, [$inA->id], $this->sectionA);
        $this->postElectives($french, [$inB->id], $this->sectionB);

        $this->assertDatabaseCount('student_electives', 2);
        $this->assertDatabaseHas('student_electives', ['student_id' => $inA->id, 'section_id' => $this->sectionA->id]);
    }

    public function test_a_student_from_another_section_is_not_recorded(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $outsider = $this->enrolledStudent($this->sectionB);

        // Ticked against section A, where this student is not enrolled.
        $this->postElectives($french, [$outsider->id], $this->sectionA);

        $this->assertDatabaseCount('student_electives', 0);
    }

    public function test_the_electives_page_shows_saved_choices_back(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);
        $taking = $this->enrolledStudent();

        $this->postElectives($french, [$taking->id]);

        $response = $this->get(route('academics.assign-electives', [
            'class_id' => $this->class->id,
            'section_id' => $this->sectionA->id,
            'subject_id' => $french->id,
        ]));

        $response->assertOk();
        $response->assertSee('value="' . $taking->id . '" class="student-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" checked', false);
    }

    public function test_an_unknown_subject_is_rejected_rather_than_reported_as_saved(): void
    {
        $student = $this->enrolledStudent();

        $this->post(route('academics.assign-electives.store'), [
            'class_id' => $this->class->id,
            'section_id' => $this->sectionA->id,
            'subject_id' => 99999,
            'student_ids' => [$student->id],
        ])->assertSessionHasErrors('subject_id');

        $this->assertDatabaseCount('student_electives', 0);
    }

    // ------------------------------------------------- subject teachers are preserved

    private function teacher(): Staff
    {
        return Staff::create([
            'school_id' => 1,
            'employee_id' => 'EMP-' . Str::random(6),
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'designation' => 'Teacher',
            'status' => 'active',
        ]);
    }

    private function postSubjects(array $subjectIds)
    {
        return $this->post(route('academics.assign-subjects.store'), [
            'class_id' => $this->class->id,
            'subject_ids' => $subjectIds,
        ]);
    }

    public function test_resaving_the_subject_list_keeps_existing_subject_teachers(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $science = Subject::create(['school_id' => 1, 'name' => 'Science']);
        $teacher = $this->teacher();

        $this->postSubjects([$maths->id]);

        // A teacher is mapped on the Assign Subject Teacher screen.
        ClassSubject::where('class_id', $this->class->id)
            ->where('subject_id', $maths->id)
            ->update(['teacher_id' => $teacher->id]);

        // Science is added later; Maths must keep its teacher.
        $this->postSubjects([$maths->id, $science->id])->assertRedirect();

        $this->assertDatabaseHas('class_subjects', [
            'class_id' => $this->class->id,
            'subject_id' => $maths->id,
            'section_id' => $this->sectionA->id,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_a_subject_removed_from_the_list_is_deleted(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);
        $science = Subject::create(['school_id' => 1, 'name' => 'Science']);

        $this->postSubjects([$maths->id, $science->id]);
        $this->assertDatabaseCount('class_subjects', 4);   // 2 subjects x 2 sections

        $this->postSubjects([$maths->id]);

        $this->assertDatabaseCount('class_subjects', 2);
        $this->assertDatabaseMissing('class_subjects', ['subject_id' => $science->id]);
    }

    public function test_every_section_of_the_class_gets_the_subject(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        $this->postSubjects([$maths->id]);

        foreach ([$this->sectionA, $this->sectionB] as $section) {
            $this->assertDatabaseHas('class_subjects', [
                'class_id' => $this->class->id,
                'section_id' => $section->id,
                'subject_id' => $maths->id,
            ]);
        }
    }

    public function test_saving_the_same_subject_list_twice_does_not_duplicate_rows(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        $this->postSubjects([$maths->id]);
        $this->postSubjects([$maths->id]);

        $this->assertDatabaseCount('class_subjects', 2);
    }

    public function test_clearing_the_subject_list_removes_every_mapping(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        $this->postSubjects([$maths->id]);
        $this->postSubjects([]);

        $this->assertDatabaseCount('class_subjects', 0);
    }

    /**
     * A class with no sections maps the subject once, with a null section_id. Worth
     * pinning because SQLite treats NULLs as distinct in a unique index, so a careless
     * re-save here would add a second row rather than match the first.
     */
    public function test_a_class_with_no_sections_maps_the_subject_once(): void
    {
        $bare = SchoolClass::create(['school_id' => 1, 'name' => 'Class 12']);
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths']);

        foreach ([1, 2] as $ignored) {
            $this->post(route('academics.assign-subjects.store'), [
                'class_id' => $bare->id,
                'subject_ids' => [$maths->id],
            ])->assertRedirect();
        }

        $this->assertSame(1, ClassSubject::where('class_id', $bare->id)->count());
        $this->assertDatabaseHas('class_subjects', [
            'class_id' => $bare->id, 'subject_id' => $maths->id, 'section_id' => null,
        ]);
    }

    public function test_an_elective_subject_is_flagged_as_one_on_the_mapping(): void
    {
        $french = Subject::create(['school_id' => 1, 'name' => 'French', 'is_elective' => 1]);

        $this->postSubjects([$french->id]);

        $this->assertDatabaseHas('class_subjects', [
            'subject_id' => $french->id,
            'is_elective' => 1,
        ]);
    }

    public function test_assign_subjects_page_renders_and_enforces_school_scoping(): void
    {
        $maths = Subject::create(['school_id' => 1, 'name' => 'Maths', 'code' => 'MTH']);
        $this->postSubjects([$maths->id]);

        $this->get(route('academics.assign-subjects'))
            ->assertOk()
            ->assertSee('Curriculum Configuration')
            ->assertSee('curriculum-banner-waves.svg')
            ->assertSee('curriculum-icon.svg')
            ->assertSee('Maths');

        $otherSchool = \App\Models\School::create(['name' => 'Other School', 'code' => 'OTH-2']);
        $otherSubject = Subject::create(['school_id' => $otherSchool->id, 'name' => 'Other Bio']);

        $this->postSubjects([$otherSubject->id])
            ->assertSessionHasErrors(['subject_ids.0']);
    }
}
