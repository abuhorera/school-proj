<?php

namespace Tests\Feature;

use App\Models\CbcAssessment;
use App\Models\CbcCompetency;
use App\Models\CbcCompetencyObservation;
use App\Models\CbcOutcome;
use App\Models\CbcPathway;
use App\Models\CbcReportSummary;
use App\Models\CbcStrand;
use App\Models\CbcStudentEvaluation;
use App\Models\CbcTrack;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The Competency-Based Curriculum module.
 *
 * Two kinds of defect are guarded here, because both of them wrote invented academic
 * records about named children and neither was visible from the screens:
 *
 *  - fabrication: a rubric level, a competency rating, a teacher's remark, a class
 *    and a school identity that the code supplied where no one had entered anything;
 *  - scope: `$schoolId = 1` throughout, bare `findOrFail($id)` in every delete, and
 *    evaluation payloads whose student and outcome ids were never checked.
 */
class CbcAcademicsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private School $school;
    private SchoolClass $class;
    private Section $section;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = $this->makeSchool();
        $this->makeSession($this->school);
        [$this->class, $this->section] = $this->makeClassWithSection();
        $this->subject = Subject::create(['school_id' => $this->school->id, 'name' => 'Mathematics']);

        $this->actingAsAdmin();
    }

    // ── 1. Every screen opens, and an empty module reports nothing ───────────

    /** @test */
    public function every_cbc_screen_opens_on_a_school_with_no_cbc_data(): void
    {
        foreach (['cbc.dashboard', 'cbc.strands', 'cbc.assessments', 'cbc.competencies', 'cbc.pathways', 'cbc.reports', 'management.hpc-cbc'] as $name) {
            $this->get(route($name))->assertOk();
        }

        $student = $this->makeStudent([], $this->class, $this->section);
        $this->get(route('cbc.reports.profile', $student->id))->assertOk();
        $this->get(route('cbc.reports.student', $student->id))->assertOk();
    }

    /**
     * @test
     *
     * The management hub read the table with DB::table(), so `indicators` arrived as
     * the undecoded JSON string and was printed into a badge — under the heading
     * "Target Grades", which is not what the column holds.
     */
    public function the_management_hub_does_not_print_raw_json_for_a_competencys_indicators(): void
    {
        CbcCompetency::create([
            'school_id' => $this->school->id,
            'name' => 'Collaboration',
            'indicators' => ['Shares work readily', 'Listens before replying'],
        ]);

        $response = $this->get(route('management.hpc-cbc'));

        $response->assertOk();
        $response->assertDontSee('["Shares work readily"', false);
        $response->assertDontSee('Target Grades');
        $response->assertSee('2 indicator(s)');
    }

    /** @test */
    public function the_management_hub_shows_only_this_schools_competencies(): void
    {
        $other = School::create(['name' => 'Other School', 'code' => 'OTH-4']);
        CbcCompetency::create(['school_id' => $other->id, 'name' => 'Their Competency']);
        CbcCompetency::create(['school_id' => $this->school->id, 'name' => 'Our Competency']);

        $this->get(route('management.hpc-cbc'))
            ->assertOk()
            ->assertSee('Our Competency')
            ->assertDontSee('Their Competency');
    }

    /**
     * @test
     *
     * The class table printed a green "Ready" badge on every row and a mastery bar at
     * the literal 85% when no evaluation existed.
     */
    public function the_reports_screen_invents_no_mastery_figure_when_nothing_is_assessed(): void
    {
        $this->makeStudent([], $this->class, $this->section);

        $response = $this->get(route('cbc.reports'));

        $response->assertOk();
        $response->assertDontSee('85%');
        $response->assertDontSee('> Ready', false);
        $response->assertSee('Not started');
        $this->assertNull($response->viewData('masteryRate'));
    }

    /** @test */
    public function the_dashboard_no_longer_offers_to_seed_demo_frameworks(): void
    {
        $this->assertNull(
            Route::getRoutes()->getByName('cbc.competencies.seed'),
            'The seed-defaults route is back; it ran CbcAcademicsSeeder, which invented student evaluations.'
        );

        $this->assertFileDoesNotExist(
            database_path('seeders/CbcAcademicsSeeder.php'),
            'CbcAcademicsSeeder is back. It wrote random rubric levels for real students.'
        );

        $this->get(route('cbc.dashboard'))->assertOk()->assertDontSee('Seed Default Frameworks');
        $this->get(route('cbc.competencies'))->assertOk()->assertDontSee('Reload 7 Defaults');
    }

    // ── 2. The ME fabrication ────────────────────────────────────────────────

    /**
     * @test
     *
     * The scoring form pre-checked ME ("Meeting Expectations") for every outcome
     * nobody had assessed, and the form posts every radio on the page. Saving one
     * student's marks therefore recorded "meeting expectations" for the whole class
     * against every outcome. A blank level must record nothing.
     */
    public function a_blank_rubric_level_records_no_evaluation(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => '']],
        ])->assertRedirect();

        $this->assertSame(0, CbcStudentEvaluation::count());
    }

    /** @test */
    public function the_scoring_form_pre_selects_no_rubric_level(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $response = $this->get(route('cbc.assessments', ['assessment_id' => $assessment->id]));

        $response->assertOk();
        $name = 'evaluations[' . $student->id . '][' . $outcome->id . ']';

        // The only checked radio for this outcome is the empty "not assessed" one.
        $this->assertStringContainsString(
            'value=""' . "\n" . '                                                   checked',
            $this->checkedRadioFor($response->getContent(), $name),
            'An unassessed outcome must start on "not assessed", not on a grade.'
        );
    }

    /** @test */
    public function a_chosen_rubric_level_is_recorded_and_can_be_cleared_again(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => 'EE']],
            'feedback' => [$student->id => 'Explained the method unprompted.'],
        ])->assertRedirect();

        $evaluation = CbcStudentEvaluation::sole();
        $this->assertSame('EE', $evaluation->rubric_level);
        $this->assertSame('Explained the method unprompted.', $evaluation->teacher_feedback);
        $this->assertEquals($this->school->id, $evaluation->school_id);

        // Clearing it removes the row rather than leaving the old level standing.
        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => '']],
        ])->assertRedirect();

        $this->assertSame(0, CbcStudentEvaluation::count());
    }

    /** @test */
    public function saving_the_same_assessment_twice_does_not_duplicate_an_evaluation(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $score = fn (string $level) => [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => $level]],
        ];

        $this->post(route('cbc.assessments.evaluate'), $score('ME'))->assertRedirect();
        $this->post(route('cbc.assessments.evaluate'), $score('AE'))->assertRedirect();

        $this->assertSame(1, CbcStudentEvaluation::count());
        $this->assertSame('AE', CbcStudentEvaluation::sole()->rubric_level);
    }

    // ── 3. Validation of the evaluations payload ─────────────────────────────

    /** @test */
    public function a_rubric_level_outside_the_four_is_rejected(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => 'A+']],
        ])->assertSessionHasErrors('evaluations.' . $student->id . '.' . $outcome->id);

        $this->assertSame(0, CbcStudentEvaluation::count());
    }

    /**
     * @test
     *
     * The student and outcome ids were the POST array's own keys, used unvalidated.
     */
    public function a_student_outside_the_assessments_class_cannot_be_scored(): void
    {
        [$assessment, $outcome] = $this->makeScorableAssessment();
        [$otherClass, $otherSection] = $this->makeClassWithSection('Class 9', 'B');
        $outsider = $this->makeStudent(['first_name' => 'Outside'], $otherClass, $otherSection);

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$outsider->id => [$outcome->id => 'EE']],
        ])->assertRedirect();

        $this->assertSame(0, CbcStudentEvaluation::count());
    }

    /** @test */
    public function an_outcome_from_another_subject_cannot_be_scored_on_this_assessment(): void
    {
        [$assessment, , $student] = $this->makeScorableAssessment();

        $otherSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'History']);
        $otherStrand = CbcStrand::create([
            'school_id' => $this->school->id,
            'subject_id' => $otherSubject->id,
            'name' => 'Sources',
        ]);
        $otherOutcome = CbcOutcome::create([
            'school_id' => $this->school->id,
            'cbc_strand_id' => $otherStrand->id,
            'name' => 'Reads a primary source',
        ]);

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$otherOutcome->id => 'EE']],
        ])->assertRedirect();

        $this->assertSame(0, CbcStudentEvaluation::count());
    }

    /**
     * @test
     *
     * The scoring sheet fell back to `CbcOutcome::all()` when the subject had none:
     * every outcome in the database, from every subject and every school.
     */
    public function the_scoring_sheet_offers_only_outcomes_of_the_assessments_own_subject(): void
    {
        $otherSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'History']);
        $otherStrand = CbcStrand::create([
            'school_id' => $this->school->id,
            'subject_id' => $otherSubject->id,
            'name' => 'Sources',
        ]);
        CbcOutcome::create([
            'school_id' => $this->school->id,
            'cbc_strand_id' => $otherStrand->id,
            'name' => 'Reads a primary source',
        ]);

        // An assessment on Mathematics, which has no outcomes at all.
        $assessment = CbcAssessment::create([
            'school_id' => $this->school->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'title' => 'Mental maths',
            'assessment_date' => now()->toDateString(),
            'type' => 'Formative',
        ]);
        $this->makeStudent([], $this->class, $this->section);

        $response = $this->get(route('cbc.assessments', ['assessment_id' => $assessment->id]));

        $response->assertOk();
        $this->assertCount(0, $response->viewData('outcomes'));
        $response->assertDontSee('Reads a primary source');
    }

    // ── 4. The section fallback ──────────────────────────────────────────────

    /**
     * @test
     *
     * `$validated['section_id'] ?? 1` filed an assessment with no section chosen
     * against section id 1, whatever class that section belonged to.
     */
    public function an_assessment_with_no_section_is_not_filed_against_section_one(): void
    {
        $this->post(route('cbc.assessments.store'), [
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'title' => 'Whole-class task',
        ])->assertRedirect();

        $this->assertNull(CbcAssessment::sole()->section_id);
    }

    /** @test */
    public function a_section_belonging_to_another_class_is_rejected(): void
    {
        [, $otherSection] = $this->makeClassWithSection('Class 9', 'B');

        $this->post(route('cbc.assessments.store'), [
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'section_id' => $otherSection->id,
            'title' => 'Mismatched',
        ])->assertSessionHasErrors('section_id');

        $this->assertSame(0, CbcAssessment::count());
    }

    // ── 5. Cross-school scope ────────────────────────────────────────────────

    /** @test */
    public function another_schools_records_cannot_be_deleted_through_these_screens(): void
    {
        $other = School::create(['name' => 'Other School', 'code' => 'OTH-1']);
        $otherSubject = Subject::create(['school_id' => $other->id, 'name' => 'Science']);

        $strand = CbcStrand::create(['school_id' => $other->id, 'subject_id' => $otherSubject->id, 'name' => 'Matter']);
        $outcome = CbcOutcome::create(['school_id' => $other->id, 'cbc_strand_id' => $strand->id, 'name' => 'Sorts materials']);
        $competency = CbcCompetency::create(['school_id' => $other->id, 'name' => 'Curiosity']);
        $pathway = CbcPathway::create(['school_id' => $other->id, 'name' => 'STEM']);
        $track = CbcTrack::create(['school_id' => $other->id, 'cbc_pathway_id' => $pathway->id, 'name' => 'Biomedical']);
        $assessment = CbcAssessment::create([
            'school_id' => $other->id,
            'class_id' => $this->class->id,
            'subject_id' => $otherSubject->id,
            'title' => 'Their task',
        ]);

        $this->delete(route('cbc.strands.destroy', $strand->id))->assertNotFound();
        $this->delete(route('cbc.outcomes.destroy', $outcome->id))->assertNotFound();
        $this->delete(route('cbc.competencies.destroy', $competency->id))->assertNotFound();
        $this->delete(route('cbc.pathways.destroy', $pathway->id))->assertNotFound();
        $this->delete(route('cbc.tracks.destroy', $track->id))->assertNotFound();
        $this->delete(route('cbc.assessments.destroy', $assessment->id))->assertNotFound();

        $this->assertDatabaseHas('cbc_strands', ['id' => $strand->id]);
        $this->assertDatabaseHas('cbc_outcomes', ['id' => $outcome->id]);
        $this->assertDatabaseHas('cbc_competencies', ['id' => $competency->id]);
        $this->assertDatabaseHas('cbc_pathways', ['id' => $pathway->id]);
        $this->assertDatabaseHas('cbc_tracks', ['id' => $track->id]);
        $this->assertDatabaseHas('cbc_assessments', ['id' => $assessment->id]);
    }

    /** @test */
    public function another_schools_student_report_cannot_be_printed(): void
    {
        $other = School::create(['name' => 'Other School', 'code' => 'OTH-2']);
        $outsider = Student::create([
            'school_id' => $other->id,
            'first_name' => 'Their',
            'last_name' => 'Pupil',
            'admission_no' => 'OTH-0001',
            'status' => 'active',
        ]);

        $this->get(route('cbc.reports.student', $outsider->id))->assertNotFound();
        $this->get(route('cbc.reports.profile', $outsider->id))->assertNotFound();
    }

    /** @test */
    public function a_strand_cannot_be_attached_to_another_schools_subject(): void
    {
        $other = School::create(['name' => 'Other School', 'code' => 'OTH-3']);
        $otherSubject = Subject::create(['school_id' => $other->id, 'name' => 'Science']);

        $this->post(route('cbc.strands.store'), [
            'subject_id' => $otherSubject->id,
            'name' => 'Borrowed strand',
        ])->assertSessionHasErrors('subject_id');

        $this->assertSame(0, CbcStrand::count());
    }

    // ── 6. The printable progress card ───────────────────────────────────────

    /** @test */
    public function the_progress_card_names_no_school_or_year_it_was_not_given(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);

        $response = $this->get(route('cbc.reports.student', $student->id));

        $response->assertOk();
        // The demo school's identity, printed as the issuing school.
        $response->assertDontSee('MultiSchool International Academy');
        $response->assertDontSee('Central Campus, Sector 4');
        $response->assertDontSee('+91 98765 43210');
        // A hardcoded academic year.
        $response->assertDontSee('2025–2026', false);
        $response->assertSee('Test School');
        $response->assertSee('2026-27');
    }

    /**
     * @test
     *
     * Part II printed the badge "Proficient" against all seven competencies for every
     * student, and the summary box held a fixed paragraph about "commendable
     * diligence". Neither had anything in the schema behind it.
     */
    public function the_progress_card_asserts_no_competency_rating_or_summary_that_was_not_recorded(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);
        CbcCompetency::create([
            'school_id' => $this->school->id,
            'name' => 'Critical Thinking',
            'is_active' => true,
        ]);

        $response = $this->get(route('cbc.reports.student', $student->id));

        $response->assertOk();
        $response->assertSee('Critical Thinking');
        $response->assertSee('Not yet observed');
        $response->assertDontSee('commendable diligence');
        $response->assertDontSee('Consistent positive attitude');
        // "Proficient" survives only in the rubric legend's description of ME.
        $response->assertDontSee('>Proficient<', false);
    }

    /** @test */
    public function the_progress_card_invents_no_class_admission_number_or_teacher_remark(): void
    {
        // A student with no enrollment record: admission_no is NOT NULL on students, so
        // a real one always has that, but the class and section can genuinely be absent.
        $student = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-UNENROLLED',
            'first_name' => 'Unenrolled',
            'last_name' => 'Pupil',
            'status' => 'active',
        ]);

        $response = $this->get(route('cbc.reports.student', $student->id));

        $response->assertOk();
        // Fell back to "Class 10 - A" and "ST-{id}".
        $response->assertDontSee('Class 10 - A');
        $response->assertDontSee('ST-' . $student->id);
        $response->assertSee('Not enrolled');
        $response->assertSee('ADM-UNENROLLED');
        // The invented teacher remark on every scored row.
        $response->assertDontSee('Demonstrates solid conceptual understanding');
    }

    /** @test */
    public function a_recorded_observation_and_summary_appear_on_the_progress_card(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);
        $competency = CbcCompetency::create([
            'school_id' => $this->school->id,
            'name' => 'Collaboration',
            'is_active' => true,
        ]);

        $this->post(route('cbc.reports.observations', $student->id), [
            'levels' => [$competency->id => 'AE'],
            'remarks' => [$competency->id => 'Shares work readily, still learning to listen.'],
        ])->assertRedirect(route('cbc.reports.profile', $student->id));

        $this->post(route('cbc.reports.summary', $student->id), [
            'summary' => 'Steady progress across the year.',
            'recommendations' => 'More group reading.',
        ])->assertRedirect(route('cbc.reports.profile', $student->id));

        $observation = CbcCompetencyObservation::sole();
        $this->assertSame('AE', $observation->rubric_level);
        $this->assertEquals($this->school->id, $observation->school_id);
        $this->assertNotNull($observation->observed_by);

        $response = $this->get(route('cbc.reports.student', $student->id));
        $response->assertOk();
        $response->assertSee('AE');
        $response->assertSee('Approaching Expectations');
        $response->assertSee('Shares work readily, still learning to listen.');
        $response->assertSee('Steady progress across the year.');
        $response->assertSee('More group reading.');
        $response->assertDontSee('Not yet observed');
    }

    /** @test */
    public function clearing_an_observation_and_a_summary_removes_them(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);
        $competency = CbcCompetency::create([
            'school_id' => $this->school->id,
            'name' => 'Collaboration',
            'is_active' => true,
        ]);

        $this->post(route('cbc.reports.observations', $student->id), [
            'levels' => [$competency->id => 'EE'],
        ]);
        $this->post(route('cbc.reports.summary', $student->id), ['summary' => 'Something.']);

        $this->assertSame(1, CbcCompetencyObservation::count());
        $this->assertSame(1, CbcReportSummary::count());

        $this->post(route('cbc.reports.observations', $student->id), [
            'levels' => [$competency->id => ''],
            'remarks' => [$competency->id => ''],
        ])->assertRedirect();
        $this->post(route('cbc.reports.summary', $student->id), ['summary' => '', 'recommendations' => ''])
            ->assertRedirect();

        $this->assertSame(0, CbcCompetencyObservation::count());
        $this->assertSame(0, CbcReportSummary::count());
    }

    /** @test */
    public function an_observation_level_outside_the_four_is_rejected(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);
        $competency = CbcCompetency::create(['school_id' => $this->school->id, 'name' => 'Curiosity']);

        $this->post(route('cbc.reports.observations', $student->id), [
            'levels' => [$competency->id => 'Proficient'],
        ])->assertSessionHasErrors('levels.' . $competency->id);

        $this->assertSame(0, CbcCompetencyObservation::count());
    }

    // ── 7. Real per-class figures ────────────────────────────────────────────

    /**
     * @test
     *
     * The mastery column showed the school-wide rate on every class row. With two
     * classes scored differently, each must show its own.
     */
    public function each_class_shows_its_own_mastery_rate(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        // Class 5: one EE out of one -> 100%.
        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => 'EE']],
        ]);

        // Class 9: one BE out of one -> 0%.
        [$class9, $section9] = $this->makeClassWithSection('Class 9', 'B');
        $student9 = $this->makeStudent(['first_name' => 'Niner'], $class9, $section9);
        $assessment9 = CbcAssessment::create([
            'school_id' => $this->school->id,
            'class_id' => $class9->id,
            'section_id' => $section9->id,
            'subject_id' => $this->subject->id,
            'title' => 'Class 9 task',
            'assessment_date' => now()->toDateString(),
            'type' => 'Formative',
        ]);
        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment9->id,
            'evaluations' => [$student9->id => [$outcome->id => 'BE']],
        ]);

        $stats = $this->get(route('cbc.reports'))->assertOk()->viewData('classStats');

        $this->assertSame(100.0, $stats[$this->class->id]['mastery']);
        $this->assertSame(0.0, $stats[$class9->id]['mastery']);
        // And the school-wide figure is the average of the two, not either one.
        $this->assertSame(50.0, $this->get(route('cbc.reports'))->viewData('masteryRate'));
    }

    // ── 8. Who may do any of this ────────────────────────────────────────────

    /**
     * @test
     *
     * No rule in config/permissions.php covered CbcAcademicsController, and an
     * uncovered action passes EnsureActionAllowed. EnsureModuleAllowed only gates
     * teachers, so finance roles had unrestricted write access to the curriculum and
     * to children's assessment records.
     */
    public function finance_roles_cannot_reach_the_cbc_module(): void
    {
        $student = $this->makeStudent([], $this->class, $this->section);

        foreach (['ACCOUNTANT', 'CASHIER'] as $role) {
            $this->actingAsRole($role);

            $this->get(route('cbc.dashboard'))->assertForbidden();
            $this->get(route('cbc.reports.student', $student->id))->assertForbidden();
            $this->post(route('cbc.competencies.store'), ['name' => 'Snuck in'])->assertForbidden();
            $this->delete(route('cbc.competencies.destroy', 1))->assertForbidden();
        }

        $this->assertSame(0, CbcCompetency::count());
    }

    /** @test */
    public function a_teacher_may_record_evaluations(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $this->actingAsRole('TEACHER');

        $this->get(route('cbc.assessments'))->assertOk();
        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => 'ME']],
        ])->assertRedirect();

        $this->assertSame('ME', CbcStudentEvaluation::sole()->rubric_level);
    }

    // ── 9. Editing, which the module had no route for at all ─────────────────

    /** @test */
    public function a_strand_an_outcome_a_competency_a_pathway_and_a_track_can_all_be_edited(): void
    {
        $strand = CbcStrand::create([
            'school_id' => $this->school->id,
            'subject_id' => $this->subject->id,
            'name' => 'Numbers',
        ]);
        $outcome = CbcOutcome::create([
            'school_id' => $this->school->id,
            'cbc_strand_id' => $strand->id,
            'name' => 'Counts to ten',
        ]);
        $competency = CbcCompetency::create(['school_id' => $this->school->id, 'name' => 'Curiosity']);
        $pathway = CbcPathway::create(['school_id' => $this->school->id, 'name' => 'STEM']);
        $track = CbcTrack::create([
            'school_id' => $this->school->id,
            'cbc_pathway_id' => $pathway->id,
            'name' => 'Biomedical',
        ]);

        $this->put(route('cbc.strands.update', $strand->id), ['name' => 'Number & Place Value'])->assertRedirect();
        $this->put(route('cbc.outcomes.update', $outcome->id), ['name' => 'Counts to twenty'])->assertRedirect();
        $this->put(route('cbc.competencies.update', $competency->id), [
            'name' => 'Curiosity & Inquiry',
            'indicators' => "Asks why\nTests a guess",
            'is_active' => '1',
        ])->assertRedirect();
        $this->put(route('cbc.pathways.update', $pathway->id), ['name' => 'STEM & Computing'])->assertRedirect();
        $this->put(route('cbc.tracks.update', $track->id), [
            'cbc_pathway_id' => $pathway->id,
            'name' => 'Biomedical Sciences',
            'compulsory_subjects' => ['Mathematics'],
        ])->assertRedirect();

        $this->assertSame('Number & Place Value', $strand->fresh()->name);
        $this->assertSame('Counts to twenty', $outcome->fresh()->name);
        $this->assertSame(['Asks why', 'Tests a guess'], $competency->fresh()->indicators);
        $this->assertSame('STEM & Computing', $pathway->fresh()->name);
        $this->assertSame(['Mathematics'], $track->fresh()->compulsory_subjects);
    }

    /** @test */
    public function a_track_can_only_list_subjects_the_school_actually_teaches(): void
    {
        $pathway = CbcPathway::create(['school_id' => $this->school->id, 'name' => 'STEM']);

        $this->post(route('cbc.tracks.store'), [
            'cbc_pathway_id' => $pathway->id,
            'name' => 'Invented',
            'compulsory_subjects' => ['Astrophysics'],
        ])->assertSessionHasErrors('compulsory_subjects.0');

        $this->assertSame(0, CbcTrack::count());
    }

    /** @test */
    public function two_competencies_cannot_share_a_name(): void
    {
        $this->post(route('cbc.competencies.store'), ['name' => 'Curiosity'])->assertRedirect();
        $this->post(route('cbc.competencies.store'), ['name' => 'Curiosity'])->assertSessionHasErrors('name');

        $this->assertSame(1, CbcCompetency::count());
    }

    // ── 10. No orphans behind the card ───────────────────────────────────────

    /**
     * @test
     *
     * Deleting a strand deleted its outcomes while nothing cascaded to the
     * evaluations that scored them, and the report card then printed "Core Learning
     * Outcome" and "Syllabus Strand" where the names should have been.
     */
    public function deleting_a_strand_leaves_no_evaluation_pointing_at_a_missing_outcome(): void
    {
        [$assessment, $outcome, $student] = $this->makeScorableAssessment();

        $this->post(route('cbc.assessments.evaluate'), [
            'cbc_assessment_id' => $assessment->id,
            'evaluations' => [$student->id => [$outcome->id => 'ME']],
        ]);
        $this->assertSame(1, CbcStudentEvaluation::count());

        $this->delete(route('cbc.strands.destroy', $outcome->cbc_strand_id))->assertRedirect();

        $this->assertSame(0, CbcOutcome::count());
        $this->assertSame(
            0,
            CbcStudentEvaluation::whereNotNull('cbc_outcome_id')->count(),
            'An evaluation still points at a deleted outcome.'
        );

        $this->get(route('cbc.reports.student', $student->id))
            ->assertOk()
            ->assertDontSee('Core Learning Outcome')
            ->assertDontSee('Syllabus Strand');
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    /**
     * An assessment with one outcome of its own subject and one enrolled student.
     *
     * @return array{0: CbcAssessment, 1: CbcOutcome, 2: Student}
     */
    private function makeScorableAssessment(): array
    {
        $strand = CbcStrand::create([
            'school_id' => $this->school->id,
            'subject_id' => $this->subject->id,
            'name' => 'Number & Place Value',
        ]);

        $outcome = CbcOutcome::create([
            'school_id' => $this->school->id,
            'cbc_strand_id' => $strand->id,
            'name' => 'Explains a method for adding fractions',
            'code' => 'LO-1',
        ]);

        $assessment = CbcAssessment::create([
            'school_id' => $this->school->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'title' => 'Fractions task',
            'assessment_date' => now()->toDateString(),
            'type' => 'Formative',
        ]);

        $student = $this->makeStudent([], $this->class, $this->section);

        return [$assessment, $outcome, $student];
    }

    /** The markup of the radio group with this name, for inspecting what is checked. */
    private function checkedRadioFor(string $html, string $name): string
    {
        $needle = 'name="' . $name . '"';
        $at = strpos($html, $needle);

        $this->assertNotFalse($at, "No radio group named {$name} on the page.");

        return substr($html, $at, 600);
    }
}
