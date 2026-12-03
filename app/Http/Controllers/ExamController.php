<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\ExamSchedule;
use App\Models\ExamMark;
use App\Models\Grade;
use App\Models\CocurricularArea;
use App\Models\CocurricularGrade;
use App\Models\UploadedMarksheet;
use App\Models\StudentExamRemark;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\AcademicSession;
use App\Models\SchoolComplianceProfile;
use App\Services\ExamRecordEraser;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExamController extends Controller
{
    /**
     * The sections offered by the Section filter on every screen that has one.
     *
     * Narrowed to the chosen class when there is one, because section names repeat across
     * classes — this database has 34 sections and most of them are called A or B. An
     * unnarrowed list is a column of identical letters where picking the wrong one filters
     * to another class's section and silently returns no students, so when no class is
     * chosen each option is labelled with its class instead.
     *
     * @return \Illuminate\Support\Collection<int, Section>
     */
    private function sectionOptions(int $schoolId, $classId = null)
    {
        return Section::forSchool($schoolId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->with('schoolClass')
            ->get()
            ->sortBy(fn ($s) => [$s->schoolClass->name ?? '', $s->name])
            ->values();
    }

    /**
     * 1. Offline Exam Command Dashboard
     */
    public function dashboard(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $totalExams = Exam::where('school_id', $schoolId)->count();
        $activeExams = Exam::where('school_id', $schoolId)->where('status', 'Active')->count();
        $upcomingExams = Exam::where('school_id', $schoolId)->where('status', 'Upcoming')->count();
        $publishedMarksheets = UploadedMarksheet::where('school_id', $schoolId)->where('is_published', true)->count();

        // Calculate marks entry progress
        $totalSchedules = ExamSchedule::whereHas('exam', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->count();

        $scoredSchedules = ExamSchedule::whereHas('exam', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->has('marks')->count();

        $marksEntryPct = $totalSchedules > 0 ? round(($scoredSchedules / $totalSchedules) * 100, 1) : 0;

        // Breakdown by Exam Types
        $examTypes = ExamType::where('school_id', $schoolId)->orderBy('sort_order')->get();

        // Recent / Active Exams List
        $exams = Exam::where('school_id', $schoolId)
            ->with(['academicSession', 'schedules.schoolClass', 'schedules.subject'])
            ->latest()
            ->take(6)
            ->get();

        // Standard Grades for quick reference
        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();

        return view('exams.dashboard', compact(
            'school',
            'totalExams',
            'activeExams',
            'upcomingExams',
            'publishedMarksheets',
            'totalSchedules',
            'scoredSchedules',
            'marksEntryPct',
            'examTypes',
            'exams',
            'grades'
        ));
    }

    /**
     * 2. Manage Offline Exams Directory
     */
    public function index(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $query = Exam::where('school_id', $schoolId)->with(['academicSession', 'schedules.schoolClass']);

        if ($request->filled('session_id')) {
            $query->where('session_id', $request->session_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exams = $query->latest()->paginate(15)->withQueryString();
        $sessions = AcademicSession::where('school_id', $schoolId)->orderBy('name', 'desc')->get();
        $types = ExamType::where('school_id', $schoolId)->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();

        return view('exams.index', compact('school', 'exams', 'sessions', 'types', 'classes'));
    }

    /**
     * Add Exam Form
     */
    public function create()
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $sessions = AcademicSession::where('school_id', $schoolId)->orderBy('name', 'desc')->get();
        $types = ExamType::where('school_id', $schoolId)->orderBy('sort_order')->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();

        return view('exams.create', compact('school', 'sessions', 'types', 'classes'));
    }

    /**
     * Store new Exam
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            // Held to the list both the form and the Type filter are built from, so the
            // column cannot collect values nothing can filter for.
            'type' => ['nullable', 'string', Rule::in(array_keys(Exam::TYPES))],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'integer|exists:classes,id',
            'status' => 'nullable|string|in:Active,Upcoming,Completed',
        ]);

        $schoolId = 1;
        $sessionId = $validated['academic_session_id'] ?? $validated['session_id'] ?? 1;

        $exam = Exam::create([
            'school_id' => $schoolId,
            'session_id' => $sessionId,
            'name' => $validated['name'],
            'type' => $validated['type'] ?? 'Term Exam',
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'description' => $validated['description'] ?? null,
            'class_ids' => $validated['class_ids'] ?? [],
            'status' => $validated['status'] ?? 'Active',
            'is_published' => true,
        ]);

        return redirect()->route('exams.index')->with('success', "Exam '{$exam->name}' created successfully!");
    }

    /**
     * Delete Exam, with everything filed under it.
     *
     * The schedules, the marks, the cocurricular grades and the class-teacher/principal
     * remarks go with it; the uploaded marksheets are kept and only lose their exam label;
     * an exam an OMR evaluation session is still attached to is refused. ExamRecordEraser
     * explains why each of those is handled the way it is.
     */
    public function destroy($id, ExamRecordEraser $eraser)
    {
        $exam = Exam::findOrFail($id);
        $name = $exam->name;

        if ($blockers = $eraser->examBlockers($exam)) {
            return redirect()->back()->with('error', sprintf(
                "'%s' cannot be deleted: %s still reference it. Detach or delete those first — deleting the exam would strand the scanned sheets and their scores.",
                $name,
                implode('; ', $blockers)
            ));
        }

        $removed = $eraser->eraseExam($exam);

        $alsoRemoved = array_filter([
            $removed['schedules'] ? "{$removed['schedules']} subject slot(s)" : null,
            $removed['marks'] ? "{$removed['marks']} mark entr(ies)" : null,
            $removed['cocurricular_grades'] ? "{$removed['cocurricular_grades']} cocurricular grade(s)" : null,
            $removed['remarks'] ? "{$removed['remarks']} report-card remark(s)" : null,
        ]);

        $message = "Exam '{$name}' deleted successfully.";
        if ($alsoRemoved) {
            $message .= ' Also removed: ' . implode(', ', $alsoRemoved) . '.';
        }
        if ($removed['marksheets_detached']) {
            $message .= sprintf(
                ' %d uploaded marksheet(s) were kept and are no longer filed under an exam.',
                $removed['marksheets_detached']
            );
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * 3. Manage Exam Types
     */
    public function examTypes(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $types = ExamType::where('school_id', $schoolId)->orderBy('sort_order')->get();

        return view('exams.types', compact('school', 'types'));
    }

    public function storeExamType(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'abbreviation' => 'nullable|string|max:20',
            'weightage' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        $schoolId = 1;
        $maxOrder = ExamType::where('school_id', $schoolId)->max('sort_order') ?? 0;

        ExamType::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'abbreviation' => $validated['abbreviation'] ?? strtoupper(substr($validated['name'], 0, 3)),
            'weightage' => $validated['weightage'] ?? '100%',
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? ($maxOrder + 1),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Exam Type '{$validated['name']}' saved successfully!");
    }

    public function destroyExamType($id, ExamRecordEraser $eraser)
    {
        $type = ExamType::findOrFail($id);
        $name = $type->name;

        // osm_sessions.exam_type_id points here without a declared foreign key, so nothing
        // in the database stops this delete from stranding an OMR session's paper type.
        if ($blockers = $eraser->examTypeBlockers($type)) {
            return redirect()->back()->with('error', sprintf(
                "'%s' is used by %s and cannot be removed.",
                $name,
                implode('; ', $blockers)
            ));
        }

        $type->delete();

        return redirect()->back()->with('success', "Exam Type '{$name}' removed.");
    }

    /**
     * 4. Exam Schedule & Marks Setup
     */
    public function schedule(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $selectedExamId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);
        $selectedExam = $selectedExamId ? Exam::find($selectedExamId) : null;

        $classes = SchoolClass::where('school_id', $schoolId)
            ->with(['subjects', 'sections'])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $allSubjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $schedules = ExamSchedule::where('exam_id', $selectedExamId)
            ->with(['schoolClass', 'subject', 'marks'])
            ->orderBy('exam_date')
            ->get();

        return view('exams.schedule', compact(
            'school',
            'exams',
            'selectedExamId',
            'selectedExam',
            'classes',
            'allSubjects',
            'schedules'
        ));
    }

    public function storeSchedule(Request $request)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer',
            'class_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_date' => 'required|date',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'room_no' => 'nullable|string',
            'max_marks' => 'required|numeric',
            'pass_marks' => 'required|numeric',
        ]);

        ExamSchedule::updateOrCreate(
            [
                'exam_id' => $validated['exam_id'],
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
            ],
            $validated
        );

        return redirect()->back()->with('success', 'Exam schedule slot and marks criteria saved successfully!');
    }

    public function destroySchedule($id, ExamRecordEraser $eraser)
    {
        $schedule = ExamSchedule::findOrFail($id);
        $removed = $eraser->eraseSchedule($schedule);

        $message = 'Exam schedule component removed.';
        if ($removed['marks']) {
            $message .= " {$removed['marks']} mark entr(ies) against it were deleted as well.";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * 5. Enter Marks (Criteria Selection & Student Matrix)
     */
    public function enterMarks(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $examId = $request->get('exam_id');
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $subjectId = $request->get('subject_id');

        $schedule = null;
        $students = collect();
        $existingMarks = collect();

        if ($examId && $classId && $subjectId) {
            $schedule = ExamSchedule::where('exam_id', $examId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->first();

            // Fetch students enrolled in class/section
            $studentQuery = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                });

            $students = $studentQuery->with(['latestEnrollment.section'])->orderBy('first_name')->get();

            if ($schedule) {
                $existingMarks = ExamMark::where('exam_schedule_id', $schedule->id)->get()->keyBy('student_id');
            }
        }

        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();

        return view('exams.enter_marks', compact(
            'school',
            'exams',
            'classes',
            'sections',
            'subjects',
            'examId',
            'classId',
            'sectionId',
            'subjectId',
            'schedule',
            'students',
            'existingMarks',
            'grades'
        ));
    }

    public function saveMarks(Request $request)
    {
        $schedule = ExamSchedule::findOrFail($request->input('exam_schedule_id'));
        $maxMarks = $schedule->max_marks > 0 ? $schedule->max_marks : 100;

        // A score above the paper's maximum used to be stored as entered. It then produced
        // a percentage over 100, which matched no grade tier, so 120 out of 100 was saved
        // with the grade F — a typo in the marks sheet silently became the worst possible
        // result. The entry is now rejected and sent back to the field it came from.
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'marks' => 'required|array',
            'marks.*' => ['nullable', 'numeric', 'min:0', 'max:' . $maxMarks],
            'absent' => 'nullable|array',
            'remarks' => 'nullable|array',
        ], [
            'marks.*.max' => "A mark cannot be more than this paper's maximum of {$maxMarks}.",
            'marks.*.min' => 'A mark cannot be negative.',
            'marks.*.numeric' => 'A mark must be a number.',
        ]);

        $grades = Grade::where('school_id', 1)->orderBy('min_percentage', 'desc')->get();

        // The student ids arrive as the keys of the posted array, so anything could be in
        // there. Only students actually enrolled in the class this paper was scheduled for
        // are written.
        $eligible = Student::whereHas('latestEnrollment', fn ($q) => $q->where('class_id', $schedule->class_id))
            ->pluck('id')
            ->all();

        $saved = 0;
        $skipped = 0;

        foreach ($validated['marks'] as $studentId => $score) {
            if (!in_array((int) $studentId, $eligible, true)) {
                $skipped++;
                continue;
            }

            $isAbsent = isset($validated['absent'][$studentId]);

            // A blank box is not a zero: it means nothing has been entered for that
            // student yet, and writing 0 would record a mark the teacher never gave.
            if (!$isAbsent && ($score === null || $score === '')) {
                continue;
            }

            $scoreVal = $isAbsent ? 0 : floatval($score);

            // Grade from the school's own scale; null when no tier covers the percentage,
            // rather than the 'F' this used to fall back to.
            $percentage = $maxMarks > 0 ? ($scoreVal / $maxMarks) * 100 : 0;
            $matchedGrade = null;

            if ($isAbsent) {
                $matchedGrade = 'AB';
            } else {
                foreach ($grades as $g) {
                    if ($percentage >= $g->min_percentage && $percentage <= $g->max_percentage) {
                        $matchedGrade = $g->name;
                        break;
                    }
                }
            }

            $saved++;

            ExamMark::updateOrCreate(
                [
                    'exam_schedule_id' => $schedule->id,
                    'student_id' => $studentId,
                ],
                [
                    'marks_obtained' => $scoreVal,
                    'is_absent' => $isAbsent,
                    'grade' => $matchedGrade,
                    'remarks' => $validated['remarks'][$studentId] ?? null,
                ]
            );
        }

        $message = "Marks saved for {$saved} student(s).";
        if ($skipped > 0) {
            $message .= " {$skipped} entr(ies) were ignored because those students are not enrolled in this class.";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * 6. Cocurricular Grades
     */
    public function cocurricularGrades(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));
        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $examId = $request->get('exam_id');

        // The school's own list, from cocurricular_areas. This was a hardcoded array of
        // four strings, so the areas a school grades were fixed in the source code.
        //
        // A school that has never set the list up gets the same four as a starting point,
        // so the screen does not arrive empty. Only a table with no row at all for this
        // school counts as never set up: an area that was retired is still a row, so
        // retiring all four does not bring them back.
        if (CocurricularArea::where('school_id', $schoolId)->count() === 0) {
            CocurricularArea::seedDefaults($schoolId);
        }

        $areaRecords = CocurricularArea::where('school_id', $schoolId)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $areas = $areaRecords->pluck('name')->all();

        $students = collect();
        $existingGrades = collect();

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                })
                ->with('latestEnrollment.section')
                ->orderBy('first_name')
                ->get();

            $existingGrades = CocurricularGrade::where('exam_id', $examId)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->groupBy('student_id');
        }

        return view('exams.cocurricular_grades', compact(
            'school',
            'classes',
            'sections',
            'exams',
            'classId',
            'sectionId',
            'examId',
            'areas',
            'areaRecords',
            'students',
            'existingGrades'
        ));
    }

    /** Adds a co-scholastic area to the school's own list. */
    public function storeCocurricularArea(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
        ]);

        $schoolId = 1;
        $name = trim($validated['name']);

        $existing = CocurricularArea::where('school_id', $schoolId)->where('name', $name)->first();

        if ($existing) {
            // Re-listing a retired area rather than refusing: the grades recorded under
            // that name are still there and become visible again with it.
            if (!$existing->is_active) {
                $existing->update(['is_active' => true]);

                return redirect()->back()->with('success', "'{$name}' is listed again.");
            }

            return redirect()->back()->with('error', "'{$name}' is already on the list.");
        }

        CocurricularArea::create([
            'school_id' => $schoolId,
            'name' => $name,
            'sort_order' => (CocurricularArea::where('school_id', $schoolId)->max('sort_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Co-scholastic area '{$name}' added.");
    }

    /**
     * Retires a co-scholastic area.
     *
     * Retired, not deleted, when grades were recorded under it: cocurricular_grades joins
     * by area_name, so deleting the row would leave those grades describing an area the
     * school can no longer see or explain.
     */
    public function destroyCocurricularArea($id)
    {
        $area = CocurricularArea::findOrFail($id);
        $recorded = CocurricularGrade::where('area_name', $area->name)->count();

        if ($recorded > 0) {
            $area->update(['is_active' => false]);

            return redirect()->back()->with(
                'success',
                "'{$area->name}' is no longer graded. The {$recorded} grade(s) already recorded under it are kept."
            );
        }

        $area->delete();

        return redirect()->back()->with('success', "'{$area->name}' removed.");
    }

    public function saveCocurricularGrades(Request $request)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'grades' => 'required|array',
        ]);

        $examId = $validated['exam_id'];
        $schoolId = 1;

        // Only areas the school actually lists. area_name arrives as an array key, so
        // without this an arbitrary string could be stored as an area and would then show
        // up on nothing.
        $allowedAreas = CocurricularArea::where('school_id', $schoolId)->pluck('name')->all();

        foreach ($validated['grades'] as $studentId => $areas) {
            foreach ($areas as $areaName => $gradeVal) {
                if (!in_array($areaName, $allowedAreas, true)) {
                    continue;
                }
                CocurricularGrade::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'exam_id' => $examId,
                        'student_id' => $studentId,
                        'area_name' => $areaName,
                    ],
                    [
                        'grade' => $gradeVal,
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Co-curricular grades evaluated and saved successfully!');
    }

    /**
     * 7. Manage Grading Scales Master
     */
    public function grades(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();

        return view('exams.grades', compact('school', 'grades'));
    }

    public function storeGrade(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:20',
            'min_percentage' => 'required|numeric',
            'max_percentage' => 'required|numeric',
            'grade_point' => 'nullable|numeric',
            'description' => 'nullable|string|max:191',
        ]);

        $schoolId = 1;

        Grade::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'min_percentage' => $validated['min_percentage'],
            'max_percentage' => $validated['max_percentage'],
            'grade_point' => $validated['grade_point'] ?? 0,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', "Grade tier '{$validated['name']}' saved successfully!");
    }

    public function destroyGrade($id)
    {
        $grade = Grade::findOrFail($id);
        $name = $grade->name;
        $grade->delete();

        return redirect()->back()->with('success', "Grade tier '{$name}' deleted.");
    }

    /**
     * 8. Generate Marksheets & Report Cards Directory
     */
    public function marksheet(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));
        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);

        $students = collect();

        if ($classId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
                ->orderBy('first_name')
                ->get();
        }

        return view('exams.marksheet', compact(
            'school',
            'classes',
            'sections',
            'exams',
            'classId',
            'sectionId',
            'examId',
            'students'
        ));
    }

    /**
     * Printable Holistic CBSE Report Card
     */
    public function showMarksheet($studentId, $examId = null)
    {
        $school = School::first();
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])->findOrFail($studentId);

        // Ordered the same way as every exam picker in the module (most recent exam
        // first), so the card the directory links to is the exam the directory was
        // showing. `Exam::latest()` ordered by created_at, which is the order the rows
        // happened to be inserted in, not the order of the school's terms.
        $exam = $examId
            ? Exam::findOrFail($examId)
            : Exam::where('school_id', 1)->orderBy('start_date', 'desc')->first();

        // Everything below is read for THIS exam, or not at all. These two lookups used to
        // fall back to `exam_id = 1` when there was no exam, which printed another exam's
        // cocurricular grades and another teacher's remarks onto the child's report card.
        $marks = collect();
        $cocurricular = collect();
        $remark = null;

        if ($exam) {
            $marks = ExamMark::with('schedule.subject')
                ->where('student_id', $student->id)
                ->whereHas('schedule', fn ($q) => $q->where('exam_id', $exam->id))
                ->get();

            $cocurricular = CocurricularGrade::where('student_id', $student->id)
                ->where('exam_id', $exam->id)
                ->get();

            $remark = StudentExamRemark::where('student_id', $student->id)
                ->where('exam_id', $exam->id)
                ->first();
        }

        $totalScored = $marks->where('is_absent', false)->sum('marks_obtained');
        $totalMax = $marks->sum(function ($m) {
            return $m->schedule->max_marks ?? 100;
        });

        $percentage = $totalMax > 0 ? round(($totalScored / $totalMax) * 100, 1) : null;

        // null, not a letter, when no tier covers this percentage or there are no marks to
        // compute one from. The default used to be 'D', so a card with nothing entered
        // against it printed a grade the school had never awarded.
        $grades = Grade::where('school_id', 1)->orderBy('min_percentage', 'desc')->get();
        $overallGrade = null;
        if ($percentage !== null) {
            foreach ($grades as $g) {
                if ($percentage >= $g->min_percentage && $percentage <= $g->max_percentage) {
                    $overallGrade = $g->name;
                    break;
                }
            }
        }

        // The result was the literal word PASSED, printed on every card whatever the marks
        // said. It is now derived: a subject counts as cleared when the student sat the
        // paper and reached that paper's own pass_marks, and the result stays blank until
        // there is at least one mark to judge.
        $overallResult = null;
        if ($marks->isNotEmpty()) {
            $notCleared = $marks->filter(function ($m) {
                $passMark = (float) ($m->schedule->pass_marks ?? 0);

                return $m->is_absent || (float) $m->marks_obtained < $passMark;
            });

            $overallResult = $notCleared->isEmpty() ? 'PASSED' : 'NOT PASSED';
        }

        // The printed header used to carry a demo school's address, phone, email, CBSE
        // affiliation number and school code as literal text. Each now comes from the
        // school's own record, and is left out when the school has not entered it.
        $compliance = SchoolComplianceProfile::where('school_id', $school?->id ?? 1)->first();
        $sessionName = $exam?->academicSession?->name;

        return view('exams.report_card', compact(
            'school',
            'compliance',
            'sessionName',
            'student',
            'exam',
            'marks',
            'cocurricular',
            'remark',
            'totalScored',
            'totalMax',
            'percentage',
            'overallGrade',
            'overallResult'
        ));
    }

    /**
     * 9. Upload External PDF Marksheet
     */
    public function uploadMarksheet(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));
        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $students = Student::where('school_id', $schoolId)->orderBy('first_name')->get();

        return view('exams.marksheet_upload', compact('school', 'classes', 'sections', 'exams', 'students'));
    }

    public function storeUploadedMarksheet(Request $request)
    {
        $validated = $request->validate([
            // Each id is checked against its table. These were `nullable|integer`, so a
            // marksheet could be filed against a student, exam, class or section that did
            // not exist, and nothing would notice until a screen tried to show it.
            'class_id' => 'nullable|integer|exists:classes,id',
            'section_id' => 'nullable|integer|exists:sections,id',
            'student_id' => 'required|integer|exists:students,id',
            'exam_id' => 'nullable|integer|exists:exams,id',
            'title' => 'required|string|max:191',
            'marksheet_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        // No file, no path. This used to invent `marksheets/external_report_<time>.pdf`
        // for an upload that never happened, so the Uploaded Marksheets list offered a
        // download link to a file that had never existed.
        $filePath = $request->hasFile('marksheet_file')
            ? $request->file('marksheet_file')->store('marksheets', 'public')
            : null;

        // The class and section are left unset when the form does not say. They used to
        // default to 1, which filed the document under whichever class happened to be
        // first in the database.
        UploadedMarksheet::create([
            'school_id' => 1,
            'student_id' => $validated['student_id'],
            'exam_id' => $validated['exam_id'] ?? null,
            'class_id' => $validated['class_id'] ?? null,
            'section_id' => $validated['section_id'] ?? null,
            'title' => $validated['title'],
            'file_path' => $filePath,
            'is_published' => true,
        ]);

        return redirect()->route('exams.marksheet.upload-list')->with('success', 'External marksheet uploaded successfully!');
    }

    /**
     * 10. Manage Uploaded External Marksheets
     */
    public function uploadList(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $uploads = UploadedMarksheet::where('school_id', $schoolId)
            ->with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'exam'])
            ->latest()
            ->paginate(15);

        return view('exams.marksheet_upload_list', compact('school', 'uploads'));
    }

    /**
     * Serves an uploaded marksheet file.
     *
     * The list had a decorative "PDF" chip and no way to open anything. The files live on
     * the `public` disk, but there is no public/storage symlink in this install, so they
     * were not reachable by URL either — going through the application also means the row
     * is checked before the file is served, and a row whose file is missing says so
     * instead of returning a broken link.
     */
    public function downloadUpload($id)
    {
        $upload = UploadedMarksheet::findOrFail($id);

        if (!$upload->file_path || !Storage::disk('public')->exists($upload->file_path)) {
            return redirect()->back()->with('error', "No file is stored for '{$upload->title}'.");
        }

        return Storage::disk('public')->download(
            $upload->file_path,
            $upload->title . '.' . pathinfo($upload->file_path, PATHINFO_EXTENSION)
        );
    }

    public function togglePublishUpload($id)
    {
        $upload = UploadedMarksheet::findOrFail($id);
        $upload->is_published = !$upload->is_published;
        $upload->save();

        $statusStr = $upload->is_published ? 'Published' : 'Hidden';
        return redirect()->back()->with('success', "Marksheet {$upload->title} is now {$statusStr}.");
    }

    public function destroyUpload($id, ExamRecordEraser $eraser)
    {
        $upload = UploadedMarksheet::findOrFail($id);
        $title = $upload->title;

        // The row and the file both go: the upload is served from a public URL, so leaving
        // the PDF behind keeps a child's marksheet downloadable after it was deleted.
        $removed = $eraser->eraseUpload($upload);

        $message = "Marksheet '{$title}' deleted.";
        if ($removed['file_deleted']) {
            $message .= ' The uploaded file was removed from storage.';
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * 11. Teacher Remarks on Report Card
     */
    public function marksheetRemarks(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));
        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);

        $students = collect();
        $existingRemarks = collect();

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                })
                ->with('latestEnrollment.section')
                ->orderBy('first_name')
                ->get();

            $existingRemarks = StudentExamRemark::where('exam_id', $examId)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        return view('exams.marksheet_remarks', compact(
            'school',
            'classes',
            'sections',
            'exams',
            'classId',
            'sectionId',
            'examId',
            'students',
            'existingRemarks'
        ));
    }

    public function saveMarksheetRemarks(Request $request)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer',
            'remarks' => 'required|array',
            'conduct' => 'nullable|array',
            'attendance' => 'nullable|array',
            'principal_remarks' => 'nullable|array',
        ]);

        $schoolId = 1;
        $examId = $validated['exam_id'];

        foreach ($validated['remarks'] as $studentId => $teacherNotes) {
            // Only what the teacher actually entered is written. This used to default a
            // missing conduct rating to "Exemplary" and a missing attendance figure to
            // 92%, storing both on the student's record and printing them on the report
            // card. A blank field now leaves whatever was there alone.
            $values = ['class_teacher_remarks' => $teacherNotes];

            $conduct = trim((string) ($validated['conduct'][$studentId] ?? ''));
            if ($conduct !== '') {
                $values['conduct'] = $conduct;
            }

            $attendance = $validated['attendance'][$studentId] ?? null;
            if ($attendance !== null && $attendance !== '') {
                $values['attendance_percentage'] = max(0, min(100, (float) $attendance));
            }

            // Cleared when emptied, unlike conduct and attendance: this is free text the
            // principal wrote, and blanking the box is how it is withdrawn.
            if (array_key_exists($studentId, $validated['principal_remarks'] ?? [])) {
                $principal = trim((string) $validated['principal_remarks'][$studentId]);
                $values['principal_remarks'] = $principal === '' ? null : $principal;
            }

            StudentExamRemark::updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'student_id' => $studentId,
                    'exam_id' => $examId,
                ],
                $values
            );
        }

        return redirect()->back()->with('success', 'Class teacher remarks and conduct ratings recorded successfully!');
    }

    /**
     * 12. Bulk Download & Print Admit Cards (Hall Tickets)
     */
    public function admitCards(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = $this->sectionOptions($schoolId, $request->get('class_id'));

        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        $students = collect();
        $selectedExam = $examId ? Exam::find($examId) : null;
        $schedules = collect();

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
                ->orderBy('first_name')
                ->get();

            $schedules = ExamSchedule::where('exam_id', $examId)
                ->where('class_id', $classId)
                ->with('subject')
                ->orderBy('exam_date')
                ->get();
        }

        return view('exams.admit_cards', compact(
            'school',
            'exams',
            'classes',
            'sections',
            'examId',
            'classId',
            'sectionId',
            'selectedExam',
            'students',
            'schedules'
        ));
    }

    public function printAdmitCard($studentId, $examId = null)
    {
        $school = School::first();
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])->findOrFail($studentId);

        // Most recent exam by date, matching the exam pickers, rather than by insertion order.
        $exam = $examId
            ? Exam::findOrFail($examId)
            : Exam::where('school_id', 1)->orderBy('start_date', 'desc')->first();

        $compliance = SchoolComplianceProfile::where('school_id', $school?->id ?? 1)->first();

        $classId = $student->latestEnrollment ? $student->latestEnrollment->class_id : null;

        $schedules = ExamSchedule::where('exam_id', $exam ? $exam->id : null)
            ->where('class_id', $classId)
            ->with('subject')
            ->orderBy('exam_date')
            ->get();

        return view('exams.admit_card_print', compact('school', 'compliance', 'student', 'exam', 'schedules'));
    }
}
