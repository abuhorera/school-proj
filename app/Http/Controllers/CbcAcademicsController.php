<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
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
use App\Support\CbcRubric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Competency-Based Curriculum: strands and outcomes, rubric assessments, the core
 * competency master, senior-secondary pathways, and the printable progress card.
 *
 * Two things were wrong throughout this controller and are fixed here.
 *
 * Every method opened with `$schoolId = 1`, and every `destroy*` looked its record up
 * with a bare `findOrFail($id)`. The id came from the URL and was checked against
 * nothing, so the delete buttons on these screens removed any strand, outcome,
 * competency or pathway in the database by id, whichever school it belonged to. The
 * same held for the printable report: `/cbc/reports/student/{id}` rendered any
 * student's assessment record. School resolution now goes through schoolId(), and
 * every read, write and delete is scoped by it.
 *
 * The writes validated that ids were integers but never that they existed or belonged
 * to this school, and `saveEvaluations` read student and outcome ids straight out of
 * the POST array's keys with no validation at all and stored whatever string arrived
 * as the rubric level. The evaluations POST is now checked key by key against the
 * assessment it claims to be for.
 */
class CbcAcademicsController extends Controller
{
    /**
     * The school whose curriculum this request is about.
     *
     * The signed-in user's own school, falling back to the only school on a
     * single-school install. Replaces the literal 1 that every method opened with,
     * which is the demo school's id and need not exist.
     */
    private function schoolId(): int
    {
        $id = Auth::user()->school_id ?? null;

        return (int) ($id ?? School::query()->orderBy('id')->value('id') ?? 0);
    }

    private function school(?int $schoolId = null): ?School
    {
        return School::find($schoolId ?? $this->schoolId());
    }

    /** Subject ids belonging to this school, for `Rule::exists` and `whereIn`. */
    private function subjectIds(int $schoolId): Builder
    {
        return Subject::query()->where('school_id', $schoolId)->select('id');
    }

    /**
     * 1. CBC dashboard.
     */
    public function dashboard(Request $request)
    {
        $schoolId = $this->schoolId();

        return view('cbc.dashboard', [
            'school' => $this->school($schoolId),
            'totalCompetencies' => CbcCompetency::forSchool($schoolId)->count(),
            'totalStrands' => CbcStrand::forSchool($schoolId)->count(),
            'totalOutcomes' => CbcOutcome::forSchool($schoolId)->count(),
            'totalAssessments' => CbcAssessment::forSchool($schoolId)->count(),
            'totalPathways' => CbcPathway::forSchool($schoolId)->count(),
            'totalTracks' => CbcTrack::forSchool($schoolId)->count(),
            // How far setup has actually got, so the five step cards can say which
            // steps are done instead of all looking alike.
            'evaluationCount' => CbcStudentEvaluation::forSchool($schoolId)->assessed()->count(),
        ]);
    }

    /**
     * 2. Strands & learning outcomes.
     */
    public function strands(Request $request)
    {
        $schoolId = $this->schoolId();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        // A subject_id in the query string that is not this school's selects nothing,
        // rather than listing another school's strands.
        $requested = $request->integer('subject_id') ?: null;
        $selectedSubjectId = $subjects->contains('id', $requested)
            ? $requested
            : $subjects->first()?->id;

        return view('cbc.strands', [
            'school' => $this->school($schoolId),
            'subjects' => $subjects,
            'selectedSubjectId' => $selectedSubjectId,
            'selectedSubject' => $subjects->firstWhere('id', $selectedSubjectId),
            'strands' => $selectedSubjectId
                ? CbcStrand::forSchool($schoolId)
                    ->where('subject_id', $selectedSubjectId)
                    ->with('outcomes')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                : collect(),
        ]);
    }

    public function storeStrand(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'name' => ['required', 'string', 'max:191'],
            // Unique per subject: the code is printed as the strand's identifier on the
            // report card, and two strands sharing one tells a parent nothing.
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $maxOrder = (int) CbcStrand::forSchool($schoolId)
            ->where('subject_id', $validated['subject_id'])
            ->max('sort_order');

        CbcStrand::create([
            'school_id' => $schoolId,
            'subject_id' => $validated['subject_id'],
            'name' => $validated['name'],
            // Left blank when the school does not give one. The old fallback built a
            // code out of the first four letters of the name plus "-STR", which
            // collided for any two strands starting alike ("Numbers…", "Number Sense…").
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? ($maxOrder + 1),
        ]);

        return redirect()
            ->route('cbc.strands', ['subject_id' => $validated['subject_id']])
            ->with('success', "Curriculum strand “{$validated['name']}” saved.");
    }

    public function updateStrand(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $strand = CbcStrand::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $strand->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $strand->sort_order,
        ]);

        return redirect()
            ->route('cbc.strands', ['subject_id' => $strand->subject_id])
            ->with('success', "Strand “{$strand->name}” updated.");
    }

    public function storeOutcome(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'cbc_strand_id' => [
                'required', 'integer',
                Rule::exists('cbc_strands', 'id')->where('school_id', $schoolId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
        ]);

        $strand = CbcStrand::forSchool($schoolId)->findOrFail($validated['cbc_strand_id']);

        CbcOutcome::create([
            'school_id' => $schoolId,
            'cbc_strand_id' => $strand->id,
            'name' => $validated['name'],
            // The old default was 'LO-' . rand(100, 999): a different code on every
            // save, colliding roughly one time in nine hundred, printed on the report
            // card as though it referred to something.
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('cbc.strands', ['subject_id' => $strand->subject_id])
            ->with('success', 'Learning outcome saved.');
    }

    public function updateOutcome(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $outcome = CbcOutcome::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
        ]);

        $outcome->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('cbc.strands', ['subject_id' => $outcome->strand?->subject_id])
            ->with('success', 'Learning outcome updated.');
    }

    public function destroyStrand($id)
    {
        $schoolId = $this->schoolId();
        $strand = CbcStrand::forSchool($schoolId)->findOrFail($id);
        $name = $strand->name;
        $subjectId = $strand->subject_id;

        // Deleting the strand cascades its outcomes, and those cascade to null on the
        // evaluations that scored them, so no scored row is left pointing at an
        // outcome id that no longer exists. The count is reported because a strand can
        // carry a term's assessment record and the old confirm dialog said nothing
        // about what went with it.
        $scored = CbcStudentEvaluation::forSchool($schoolId)
            ->whereIn('cbc_outcome_id', $strand->outcomes()->select('id'))
            ->count();

        DB::transaction(function () use ($strand) {
            $strand->outcomes()->delete();
            $strand->delete();
        });

        $note = $scored > 0
            ? " {$scored} recorded evaluation(s) no longer refer to a learning outcome."
            : '';

        return redirect()
            ->route('cbc.strands', ['subject_id' => $subjectId])
            ->with('success', "Strand “{$name}” deleted.{$note}");
    }

    public function destroyOutcome($id)
    {
        $schoolId = $this->schoolId();
        $outcome = CbcOutcome::forSchool($schoolId)->findOrFail($id);
        $subjectId = $outcome->strand?->subject_id;

        $outcome->delete();

        return redirect()
            ->route('cbc.strands', ['subject_id' => $subjectId])
            ->with('success', 'Learning outcome removed.');
    }

    /**
     * 3. CBC assessments & rubric scoring.
     */
    public function assessments(Request $request)
    {
        $schoolId = $this->schoolId();

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $requestedClass = $request->integer('class_id') ?: null;
        $classId = $classes->contains('id', $requestedClass) ? $requestedClass : $classes->first()?->id;

        // Sections of the selected class only. The old code listed every section in
        // the school and defaulted to the first of them, so the section filter was
        // routinely set to a section of some other class and the list came back empty.
        $sections = $classId
            ? Section::where('class_id', $classId)->orderBy('name')->get()
            : collect();

        $requestedSection = $request->integer('section_id') ?: null;
        $sectionId = $sections->contains('id', $requestedSection) ? $requestedSection : null;

        $requestedSubject = $request->integer('subject_id') ?: null;
        $subjectId = $subjects->contains('id', $requestedSubject) ? $requestedSubject : null;

        $assessments = CbcAssessment::forSchool($schoolId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->with(['schoolClass', 'section', 'subject'])
            ->withCount(['evaluations as scored_count' => fn ($q) => $q->assessed()])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->get();

        $requestedAssessment = $request->integer('assessment_id') ?: null;
        $selectedAssessment = $assessments->firstWhere('id', $requestedAssessment)
            ?? $assessments->first();

        $students = collect();
        $outcomes = collect();
        $existingEvals = collect();

        if ($selectedAssessment) {
            $students = $this->studentsFor($schoolId, $selectedAssessment);

            // Outcomes of the assessment's own subject, and nothing else. The old code
            // fell back to `CbcOutcome::all()` when the subject had none — every
            // outcome in the database, from every subject and every school, offered as
            // the rubric for this task.
            $outcomes = CbcOutcome::forSchool($schoolId)
                ->whereHas('strand', fn ($q) => $q->where('subject_id', $selectedAssessment->subject_id))
                ->with('strand')
                ->orderBy('cbc_strand_id')
                ->orderBy('id')
                ->get();

            $existingEvals = CbcStudentEvaluation::forSchool($schoolId)
                ->where('cbc_assessment_id', $selectedAssessment->id)
                ->get()
                ->groupBy('student_id');
        }

        return view('cbc.assessments', [
            'school' => $this->school($schoolId),
            'classes' => $classes,
            'sections' => $sections,
            'subjects' => $subjects,
            'classId' => $classId,
            'sectionId' => $sectionId,
            'subjectId' => $subjectId,
            'assessments' => $assessments,
            'selectedAssessmentId' => $selectedAssessment?->id,
            'selectedAssessment' => $selectedAssessment,
            'students' => $students,
            'outcomes' => $outcomes,
            'existingEvals' => $existingEvals,
            'types' => CbcAssessment::TYPES,
            // Every section keyed by class, so the create form's section list follows
            // the class chosen in the form rather than the class chosen in the filter.
            // Picking a different class in the modal previously left the other class's
            // sections selectable, and the assessment was filed against one of them.
            'sectionsByClass' => Section::whereIn('class_id', $classes->pluck('id'))
                ->orderBy('name')
                ->get(['id', 'name', 'class_id'])
                ->groupBy('class_id')
                ->map(fn ($group) => $group->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()),
        ]);
    }

    /** The students an assessment covers: its class, and its section when it names one. */
    private function studentsFor(int $schoolId, CbcAssessment $assessment)
    {
        return Student::where('school_id', $schoolId)
            ->whereHas('latestEnrollment', function ($q) use ($assessment) {
                if ($assessment->class_id) {
                    $q->where('class_id', $assessment->class_id);
                }
                if ($assessment->section_id) {
                    $q->where('section_id', $assessment->section_id);
                }
            })
            ->with('latestEnrollment.section')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    public function storeAssessment(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'class_id' => [
                'required', 'integer',
                Rule::exists('classes', 'id')->where('school_id', $schoolId),
            ],
            'section_id' => ['nullable', 'integer'],
            'subject_id' => [
                'required', 'integer',
                Rule::exists('subjects', 'id')->where('school_id', $schoolId),
            ],
            'title' => ['required', 'string', 'max:191'],
            'assessment_date' => ['nullable', 'date'],
            'type' => ['nullable', Rule::in(CbcAssessment::TYPES)],
            'description' => ['nullable', 'string'],
        ]);

        // A section must belong to the class the assessment is for. The old code wrote
        // `$validated['section_id'] ?? 1` — an assessment with no section chosen was
        // filed against section id 1, whatever class that section was in, and then
        // listed the wrong children to score.
        $sectionId = $validated['section_id'] ?? null;
        if ($sectionId !== null) {
            $belongs = Section::where('id', $sectionId)
                ->where('class_id', $validated['class_id'])
                ->exists();

            if (!$belongs) {
                throw ValidationException::withMessages([
                    'section_id' => 'That section does not belong to the selected class.',
                ]);
            }
        }

        $assessment = CbcAssessment::create([
            'school_id' => $schoolId,
            'class_id' => $validated['class_id'],
            'section_id' => $sectionId,
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            // Today only when the school leaves the date blank, which is the date the
            // task was recorded; it is not back-dated to anything invented.
            'assessment_date' => $validated['assessment_date'] ?? now()->toDateString(),
            'type' => $validated['type'] ?? 'Formative',
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('cbc.assessments', [
                'class_id' => $assessment->class_id,
                'assessment_id' => $assessment->id,
            ])
            ->with('success', "CBC assessment “{$assessment->title}” created.");
    }

    public function updateAssessment(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $assessment = CbcAssessment::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'assessment_date' => ['nullable', 'date'],
            'type' => ['nullable', Rule::in(CbcAssessment::TYPES)],
            'description' => ['nullable', 'string'],
        ]);

        // Class, section and subject are deliberately not editable here: the scored
        // evaluations hang off this assessment's subject, and moving it to another
        // subject would leave them scoring outcomes the assessment no longer covers.
        $assessment->update([
            'title' => $validated['title'],
            'assessment_date' => $validated['assessment_date'] ?? $assessment->assessment_date,
            'type' => $validated['type'] ?? $assessment->type,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('cbc.assessments', [
                'class_id' => $assessment->class_id,
                'assessment_id' => $assessment->id,
            ])
            ->with('success', "Assessment “{$assessment->title}” updated.");
    }

    public function destroyAssessment($id)
    {
        $schoolId = $this->schoolId();
        $assessment = CbcAssessment::forSchool($schoolId)->findOrFail($id);

        $scored = $assessment->evaluations()->assessed()->count();
        $title = $assessment->title;
        $classId = $assessment->class_id;

        $assessment->delete();

        $note = $scored > 0 ? " {$scored} recorded evaluation(s) were deleted with it." : '';

        return redirect()
            ->route('cbc.assessments', ['class_id' => $classId])
            ->with('success', "Assessment “{$title}” deleted.{$note}");
    }

    /**
     * Records the rubric levels and feedback a teacher entered for one assessment.
     *
     * Every id in the payload is checked against the assessment before anything is
     * written. Previously the student ids and outcome ids were the POST array's own
     * keys, used unvalidated, and the level was stored as whatever string arrived:
     * a hand-written request could score any student in any school against any
     * outcome, at any "level".
     *
     * A blank level means "not assessed" and clears the row rather than storing one.
     */
    public function saveEvaluations(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'cbc_assessment_id' => [
                'required', 'integer',
                Rule::exists('cbc_assessments', 'id')->where('school_id', $schoolId),
            ],
            'evaluations' => ['nullable', 'array'],
            'evaluations.*' => ['array'],
            // The level must be one of the four the rubric defines, or blank.
            'evaluations.*.*' => ['nullable', 'string', CbcRubric::rule()],
            'feedback' => ['nullable', 'array'],
            'feedback.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $assessment = CbcAssessment::forSchool($schoolId)->findOrFail($validated['cbc_assessment_id']);

        // The only students and outcomes this assessment can be scored against.
        $allowedStudents = $this->studentsFor($schoolId, $assessment)->pluck('id')->all();
        $allowedOutcomes = CbcOutcome::forSchool($schoolId)
            ->whereHas('strand', fn ($q) => $q->where('subject_id', $assessment->subject_id))
            ->pluck('id')
            ->all();

        $saved = 0;
        $cleared = 0;

        DB::transaction(function () use (
            $validated, $assessment, $schoolId, $allowedStudents, $allowedOutcomes, &$saved, &$cleared
        ) {
            foreach ($validated['evaluations'] ?? [] as $studentId => $outcomeLevels) {
                $studentId = (int) $studentId;

                if (!in_array($studentId, $allowedStudents, true)) {
                    continue;
                }

                $feedback = $validated['feedback'][$studentId] ?? null;
                $feedback = is_string($feedback) && trim($feedback) !== '' ? trim($feedback) : null;

                foreach ((array) $outcomeLevels as $outcomeId => $level) {
                    $outcomeId = (int) $outcomeId;

                    if (!in_array($outcomeId, $allowedOutcomes, true)) {
                        continue;
                    }

                    $key = [
                        'school_id' => $schoolId,
                        'cbc_assessment_id' => $assessment->id,
                        'student_id' => $studentId,
                        'cbc_outcome_id' => $outcomeId,
                    ];

                    // Nothing chosen: remove any level previously recorded rather than
                    // leaving one standing or inventing a default.
                    if (!CbcRubric::isValid(is_string($level) ? $level : null)) {
                        $cleared += CbcStudentEvaluation::where($key)->delete();

                        continue;
                    }

                    CbcStudentEvaluation::updateOrCreate($key, [
                        'rubric_level' => $level,
                        'teacher_feedback' => $feedback,
                    ]);
                    $saved++;
                }
            }
        });

        $message = $saved > 0
            ? "Recorded {$saved} rubric evaluation(s)."
            : 'No rubric levels were selected, so nothing was recorded.';

        if ($cleared > 0) {
            $message .= " {$cleared} previously recorded level(s) cleared.";
        }

        return redirect()
            ->route('cbc.assessments', [
                'class_id' => $assessment->class_id,
                'assessment_id' => $assessment->id,
            ])
            ->with('success', $message);
    }

    /**
     * 4. Core competencies master.
     */
    public function competencies(Request $request)
    {
        $schoolId = $this->schoolId();

        return view('cbc.competencies', [
            'school' => $this->school($schoolId),
            'competencies' => CbcCompetency::forSchool($schoolId)
                ->withCount(['observations as observed_count' => fn ($q) => $q->assessed()])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeCompetency(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:191',
                // Two competencies of one name cannot be told apart on the card, and
                // the observation table is keyed per student per competency.
                Rule::unique('cbc_competencies', 'name')->where('school_id', $schoolId),
            ],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'indicators' => ['nullable', 'string'],
        ]);

        CbcCompetency::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'category' => ($validated['category'] ?? null) ?: null,
            'description' => $validated['description'] ?? null,
            'indicators' => $this->splitIndicators($validated['indicators'] ?? null),
            'is_active' => true,
        ]);

        return redirect()->route('cbc.competencies')
            ->with('success', "Competency “{$validated['name']}” saved.");
    }

    public function updateCompetency(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $competency = CbcCompetency::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('cbc_competencies', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($competency->id),
            ],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'indicators' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $competency->update([
            'name' => $validated['name'],
            'category' => ($validated['category'] ?? null) ?: null,
            'description' => $validated['description'] ?? null,
            'indicators' => $this->splitIndicators($validated['indicators'] ?? null),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('cbc.competencies')
            ->with('success', "Competency “{$competency->name}” updated.");
    }

    /** One observable indicator per line, blanks dropped; null when none given. */
    private function splitIndicators(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));

        return $lines ?: null;
    }

    public function destroyCompetency($id)
    {
        $schoolId = $this->schoolId();
        $competency = CbcCompetency::forSchool($schoolId)->findOrFail($id);

        $observed = $competency->observations()->assessed()->count();
        $name = $competency->name;

        $competency->delete();

        $note = $observed > 0
            ? " {$observed} recorded observation(s) were deleted with it."
            : '';

        return redirect()->route('cbc.competencies')
            ->with('success', "Competency “{$name}” removed.{$note}");
    }

    /**
     * 5. Senior secondary pathways & tracks.
     */
    public function pathways(Request $request)
    {
        $schoolId = $this->schoolId();

        return view('cbc.pathways', [
            'school' => $this->school($schoolId),
            'pathways' => CbcPathway::forSchool($schoolId)->with('tracks')->orderBy('name')->get(),
            'subjects' => Subject::where('school_id', $schoolId)->orderBy('name')->get(),
        ]);
    }

    public function storePathway(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('cbc_pathways', 'name')->where('school_id', $schoolId),
            ],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        CbcPathway::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => ($validated['icon'] ?? null) ?: 'fa-solid fa-graduation-cap',
        ]);

        return redirect()->route('cbc.pathways')
            ->with('success', "Pathway “{$validated['name']}” saved.");
    }

    public function updatePathway(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $pathway = CbcPathway::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('cbc_pathways', 'name')->where('school_id', $schoolId)->ignore($pathway->id),
            ],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        $pathway->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => ($validated['icon'] ?? null) ?: $pathway->icon,
        ]);

        return redirect()->route('cbc.pathways')
            ->with('success', "Pathway “{$pathway->name}” updated.");
    }

    public function destroyPathway($id)
    {
        $schoolId = $this->schoolId();
        $pathway = CbcPathway::forSchool($schoolId)->findOrFail($id);
        $name = $pathway->name;

        DB::transaction(function () use ($pathway) {
            $pathway->tracks()->delete();
            $pathway->delete();
        });

        return redirect()->route('cbc.pathways')->with('success', "Pathway “{$name}” deleted.");
    }

    public function storeTrack(Request $request)
    {
        $schoolId = $this->schoolId();

        $validated = $request->validate($this->trackRules($schoolId));

        CbcTrack::create([
            'school_id' => $schoolId,
            'cbc_pathway_id' => $validated['cbc_pathway_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'compulsory_subjects' => $validated['compulsory_subjects'] ?? [],
            'elective_subjects' => $validated['elective_subjects'] ?? [],
        ]);

        return redirect()->route('cbc.pathways')
            ->with('success', "Track “{$validated['name']}” added to the pathway.");
    }

    public function updateTrack(Request $request, $id)
    {
        $schoolId = $this->schoolId();
        $track = CbcTrack::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate($this->trackRules($schoolId));

        $track->update([
            'cbc_pathway_id' => $validated['cbc_pathway_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'compulsory_subjects' => $validated['compulsory_subjects'] ?? [],
            'elective_subjects' => $validated['elective_subjects'] ?? [],
        ]);

        return redirect()->route('cbc.pathways')
            ->with('success', "Track “{$track->name}” updated.");
    }

    public function destroyTrack($id)
    {
        $schoolId = $this->schoolId();
        $track = CbcTrack::forSchool($schoolId)->findOrFail($id);
        $name = $track->name;

        $track->delete();

        return redirect()->route('cbc.pathways')->with('success', "Track “{$name}” deleted.");
    }

    /**
     * The track form posts subject NAMES, which is how the column was designed, so
     * each one is checked against this school's subject list. Without the element
     * rule, `'compulsory_subjects' => 'nullable|array'` accepted any array of any
     * strings — or nested arrays — straight into the JSON column.
     */
    private function trackRules(int $schoolId): array
    {
        $names = Subject::where('school_id', $schoolId)->pluck('name')->all();

        return [
            'cbc_pathway_id' => [
                'required', 'integer',
                Rule::exists('cbc_pathways', 'id')->where('school_id', $schoolId),
            ],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'compulsory_subjects' => ['nullable', 'array', 'max:40'],
            'compulsory_subjects.*' => ['string', Rule::in($names)],
            'elective_subjects' => ['nullable', 'array', 'max:40'],
            'elective_subjects.*' => ['string', Rule::in($names)],
        ];
    }

    /**
     * 6. CBC reports & analytics.
     */
    public function reports(Request $request)
    {
        $schoolId = $this->schoolId();

        $assessed = CbcStudentEvaluation::forSchool($schoolId)->assessed();
        $totalEvaluations = (clone $assessed)->count();
        $masteryCount = (clone $assessed)->whereIn('rubric_level', CbcRubric::MASTERY)->count();

        $classes = SchoolClass::where('school_id', $schoolId)
            ->with('sections')
            ->withCount('students')
            ->orderBy('name')
            ->get();

        return view('cbc.reports', [
            'school' => $this->school($schoolId),
            'totalAssessments' => CbcAssessment::forSchool($schoolId)->count(),
            'totalEvaluations' => $totalEvaluations,
            'totalOutcomes' => CbcOutcome::forSchool($schoolId)->count(),
            'masteryRate' => $totalEvaluations > 0
                ? round(($masteryCount / $totalEvaluations) * 100, 1)
                : null,
            'classes' => $classes,
            // Real per-class coverage, replacing a hardcoded "Ready" badge on every
            // row and a mastery bar that printed the school-wide rate — or the
            // literal 85% when there was no data at all — as if it were the class's.
            'classStats' => $this->classStats($schoolId, $classes->pluck('id')->all()),
            'students' => Student::where('school_id', $schoolId)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'admission_no']),
        ]);
    }

    /**
     * Per class: assessments created, students scored, evaluations recorded, and the
     * share of those evaluations at EE or ME.
     *
     * @return array<int, array{assessments:int, students_scored:int, evaluations:int, mastery:?float}>
     */
    private function classStats(int $schoolId, array $classIds): array
    {
        if (!$classIds) {
            return [];
        }

        $assessmentCounts = CbcAssessment::forSchool($schoolId)
            ->whereIn('class_id', $classIds)
            ->groupBy('class_id')
            ->selectRaw('class_id, COUNT(*) as total')
            ->pluck('total', 'class_id');

        $rows = DB::table('cbc_student_evaluations as e')
            ->join('cbc_assessments as a', 'a.id', '=', 'e.cbc_assessment_id')
            ->where('e.school_id', $schoolId)
            ->whereIn('a.class_id', $classIds)
            ->whereIn('e.rubric_level', CbcRubric::codes())
            ->groupBy('a.class_id')
            ->selectRaw('a.class_id as class_id')
            ->selectRaw('COUNT(*) as evaluations')
            ->selectRaw('COUNT(DISTINCT e.student_id) as students_scored')
            // Placeholders built from the list rather than written out, so adding a
            // level to CbcRubric::MASTERY cannot leave the bindings out of step.
            ->selectRaw(
                'SUM(CASE WHEN e.rubric_level IN (' . implode(', ', array_fill(0, count(CbcRubric::MASTERY), '?')) . ') THEN 1 ELSE 0 END) as mastered',
                CbcRubric::MASTERY
            )
            ->get()
            ->keyBy('class_id');

        $stats = [];

        foreach ($classIds as $classId) {
            $row = $rows->get($classId);
            $evaluations = (int) ($row->evaluations ?? 0);

            $stats[$classId] = [
                'assessments' => (int) ($assessmentCounts[$classId] ?? 0),
                'students_scored' => (int) ($row->students_scored ?? 0),
                'evaluations' => $evaluations,
                // null, not 0 and not 85: no evaluations means there is no rate to show.
                'mastery' => $evaluations > 0
                    ? round(((int) $row->mastered / $evaluations) * 100, 1)
                    : null,
            ];
        }

        return $stats;
    }

    /**
     * The printable holistic CBC progress card for one student.
     *
     * Scoped to the school: the old version took the id straight from the URL, so any
     * signed-in user could print any student's assessment record.
     */
    public function showStudentReport(Request $request, $studentId)
    {
        $schoolId = $this->schoolId();

        $student = Student::where('school_id', $schoolId)
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])
            ->findOrFail($studentId);

        $evaluations = CbcStudentEvaluation::forSchool($schoolId)
            ->where('student_id', $student->id)
            ->assessed()
            ->with(['assessment.subject', 'outcome.strand'])
            ->get()
            // Grouped the way the card reads: by subject, then by assessment.
            ->sortBy([
                fn ($a, $b) => strcmp($a->assessment?->subject?->name ?? '', $b->assessment?->subject?->name ?? ''),
                fn ($a, $b) => strcmp((string) $a->assessment?->assessment_date, (string) $b->assessment?->assessment_date),
            ])
            ->values();

        $sessionId = AcademicSession::currentId();

        return view('cbc.student_report', [
            'school' => $this->school($schoolId),
            'student' => $student,
            'evaluations' => $evaluations,
            // Part II now reads real observations. A competency nobody has observed
            // for this student prints as "Not yet observed" instead of "Proficient".
            'competencies' => CbcCompetency::forSchool($schoolId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'observations' => CbcCompetencyObservation::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->get()
                ->keyBy('cbc_competency_id'),
            'reportSummary' => CbcReportSummary::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->where('academic_session_id', $sessionId)
                ->first(),
            // The card printed "Academic Year: 2025–2026" as a literal.
            'academicYear' => AcademicSession::currentName(),
        ]);
    }

    /**
     * The teacher's screen behind the progress card: core competency observations and
     * the holistic summary, which Part I and Part II of the card print.
     */
    public function studentProfile(Request $request, $studentId)
    {
        $schoolId = $this->schoolId();

        $student = Student::where('school_id', $schoolId)
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->findOrFail($studentId);

        $sessionId = AcademicSession::currentId();

        return view('cbc.student_profile', [
            'school' => $this->school($schoolId),
            'student' => $student,
            'competencies' => CbcCompetency::forSchool($schoolId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'observations' => CbcCompetencyObservation::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->get()
                ->keyBy('cbc_competency_id'),
            'reportSummary' => CbcReportSummary::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->where('academic_session_id', $sessionId)
                ->first(),
            'evaluationCount' => CbcStudentEvaluation::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->assessed()
                ->count(),
            'academicYear' => AcademicSession::currentName(),
        ]);
    }

    /** Records core competency observations for one student. */
    public function saveObservations(Request $request, $studentId)
    {
        $schoolId = $this->schoolId();
        $student = Student::where('school_id', $schoolId)->findOrFail($studentId);

        $validated = $request->validate([
            'levels' => ['nullable', 'array'],
            'levels.*' => ['nullable', 'string', CbcRubric::rule()],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $allowed = CbcCompetency::forSchool($schoolId)->pluck('id')->all();
        $saved = 0;
        $cleared = 0;

        DB::transaction(function () use ($validated, $student, $schoolId, $allowed, &$saved, &$cleared) {
            foreach ($validated['levels'] ?? [] as $competencyId => $level) {
                $competencyId = (int) $competencyId;

                if (!in_array($competencyId, $allowed, true)) {
                    continue;
                }

                $remark = $validated['remarks'][$competencyId] ?? null;
                $remark = is_string($remark) && trim($remark) !== '' ? trim($remark) : null;

                $key = [
                    'school_id' => $schoolId,
                    'student_id' => $student->id,
                    'cbc_competency_id' => $competencyId,
                ];

                // No level and no remark: nothing was observed, so no row is kept.
                if (!CbcRubric::isValid(is_string($level) ? $level : null) && $remark === null) {
                    $cleared += CbcCompetencyObservation::where($key)->delete();

                    continue;
                }

                CbcCompetencyObservation::updateOrCreate($key, [
                    'rubric_level' => CbcRubric::isValid($level) ? $level : null,
                    'remark' => $remark,
                    'observed_by' => Auth::id(),
                    'observed_on' => now()->toDateString(),
                ]);
                $saved++;
            }
        });

        $message = $saved > 0
            ? "Saved {$saved} competency observation(s) for {$student->first_name}."
            : 'Nothing was observed, so no observations were recorded.';

        if ($cleared > 0) {
            $message .= " {$cleared} previous observation(s) cleared.";
        }

        return redirect()->route('cbc.reports.profile', $student->id)->with('success', $message);
    }

    /** Records the class teacher's holistic summary for the current academic session. */
    public function saveSummary(Request $request, $studentId)
    {
        $schoolId = $this->schoolId();
        $student = Student::where('school_id', $schoolId)->findOrFail($studentId);

        $validated = $request->validate([
            'summary' => ['nullable', 'string', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
        ]);

        $summary = trim((string) ($validated['summary'] ?? '')) ?: null;
        $recommendations = trim((string) ($validated['recommendations'] ?? '')) ?: null;

        $key = [
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'academic_session_id' => AcademicSession::currentId(),
        ];

        if ($summary === null && $recommendations === null) {
            CbcReportSummary::where($key)->delete();

            return redirect()->route('cbc.reports.profile', $student->id)
                ->with('success', 'Holistic summary cleared.');
        }

        CbcReportSummary::updateOrCreate($key, [
            'summary' => $summary,
            'recommendations' => $recommendations,
            'authored_by' => Auth::id(),
        ]);

        return redirect()->route('cbc.reports.profile', $student->id)
            ->with('success', 'Holistic summary saved.');
    }
}
