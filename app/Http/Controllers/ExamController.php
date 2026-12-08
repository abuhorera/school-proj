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
use App\Models\ClassSubject;
use App\Models\SchoolComplianceProfile;
use App\Models\StudentElective;
use App\Services\ExamRecordEraser;
use App\Services\ReportCardPdfBuilder;
use App\Services\TeacherExamScope;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PiiSanitizer;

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
    private function schoolId(): int
    {
        return (int) (auth()->user()?->school_id ?? School::first()?->id ?? 1);
    }

    private function ensureAdminExamSetup(Request $request, TeacherExamScope $teacherScope): void
    {
        if ($teacherScope->isScoped($request->user())) {
            abort(403, 'Exam configuration and grading setup can only be managed by a School Admin.');
        }
    }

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
    public function dashboard(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();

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

        // Teacher marks submission tracker for the latest active exam
        $trackedExam = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();
        $submissionTracker = collect();
        if ($trackedExam) {
            $schedulesByPair = ExamSchedule::where('exam_id', $trackedExam->id)
                ->withCount('marks')
                ->get()
                ->keyBy(fn ($s) => $s->class_id . '-' . $s->subject_id);

            $teacherSlots = ClassSubject::where('school_id', $schoolId)
                ->whereNotNull('teacher_id')
                ->with(['schoolClass', 'section', 'subject', 'teacher'])
                ->get();

            foreach ($teacherSlots as $slot) {
                $sched = $schedulesByPair->get($slot->class_id . '-' . $slot->subject_id);
                $enrolledCount = Student::where('school_id', $schoolId)
                    ->whereHas('latestEnrollment', function ($q) use ($slot) {
                        $q->where('class_id', $slot->class_id);
                        if ($slot->section_id) {
                            $q->where('section_id', $slot->section_id);
                        }
                    })
                    ->count();

                $enteredCount = 0;
                if ($sched) {
                    $enteredCount = ExamMark::where('exam_schedule_id', $sched->id)
                        ->whereHas('student.latestEnrollment', function ($q) use ($slot) {
                            $q->where('class_id', $slot->class_id);
                            if ($slot->section_id) {
                                $q->where('section_id', $slot->section_id);
                            }
                        })
                        ->count();
                }

                $submissionTracker->push([
                    'class' => $slot->schoolClass->name ?? 'Class',
                    'section' => $slot->section->name ?? 'All',
                    'subject' => $slot->subject->name ?? 'Subject',
                    'teacher' => $slot->teacher?->full_name ?? 'Assigned',
                    'scheduled' => (bool) $sched,
                    'entered' => $enteredCount,
                    'total' => $enrolledCount,
                ]);
            }
        }

        // Standard Grades for quick reference
        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $isScopedTeacher = $teacherScope->isScoped($request->user());

        return view('exams.dashboard', compact(
            'school',
            'currentSession',
            'totalExams',
            'activeExams',
            'upcomingExams',
            'publishedMarksheets',
            'totalSchedules',
            'scoredSchedules',
            'marksEntryPct',
            'examTypes',
            'exams',
            'grades',
            'trackedExam',
            'submissionTracker',
            'isScopedTeacher'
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
    public function create(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $sessions = AcademicSession::where('school_id', $schoolId)->orderBy('name', 'desc')->get();
        $types = ExamType::where('school_id', $schoolId)->orderBy('sort_order')->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();

        return view('exams.create', compact('school', 'sessions', 'types', 'classes'));
    }

    /**
     * Store new Exam
     */
    public function store(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            // Held to the list both the form and the Type filter are built from, so the
            // column cannot collect values nothing can filter for.
            'type' => ['nullable', 'string', Rule::in(array_keys(Exam::TYPES))],
            'term' => ['nullable', 'string', Rule::in(array_keys(Exam::TERMS))],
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
            'term' => $validated['term'] ?? null,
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
    public function destroy(Request $request, $id, ExamRecordEraser $eraser, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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

    public function toggleLock(Request $request, $id, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $exam = Exam::findOrFail($id);
        $exam->update(['is_locked' => !$exam->is_locked]);

        return redirect()->back()->with(
            'success',
            $exam->is_locked ? "Exam '{$exam->name}' is now LOCKED (marks editing disabled)." : "Exam '{$exam->name}' unlocked."
        );
    }

    public function togglePublish(Request $request, $id, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $exam = Exam::findOrFail($id);
        $exam->update(['is_published' => !$exam->is_published]);

        return redirect()->back()->with(
            'success',
            $exam->is_published ? "Results for '{$exam->name}' published." : "Results for '{$exam->name}' marked as Draft / Unpublished."
        );
    }

    /**
     * 3. Manage Exam Types
     */
    public function examTypes(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $types = ExamType::where('school_id', $schoolId)->orderBy('sort_order')->get();

        return view('exams.types', compact('school', 'types'));
    }

    public function storeExamType(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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

    public function destroyExamType(Request $request, $id, ExamRecordEraser $eraser, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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
    public function schedule(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $schoolId = $this->schoolId();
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

    public function storeSchedule(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $validated = $request->validate([
            'exam_id' => 'required|integer',
            'class_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_date' => 'required|date',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'room_no' => 'nullable|string',
            'max_marks' => 'required|numeric|min:1',
            'pass_marks' => 'required|numeric|min:0',
            'use_components' => 'nullable|boolean',
            'periodic_max' => 'nullable|numeric|min:0',
            'notebook_max' => 'nullable|numeric|min:0',
            'sea_max' => 'nullable|numeric|min:0',
            'written_max' => 'nullable|numeric|min:0',
        ]);

        $useComponents = $request->boolean('use_components');
        $payload = [
            'exam_id' => $validated['exam_id'],
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'],
            'exam_date' => $validated['exam_date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'room_no' => $validated['room_no'] ?? null,
            'pass_marks' => $validated['pass_marks'],
        ];

        if ($useComponents) {
            $pMax = (float) ($validated['periodic_max'] ?? 10);
            $nbMax = (float) ($validated['notebook_max'] ?? 5);
            $seaMax = (float) ($validated['sea_max'] ?? 5);
            $wMax = (float) ($validated['written_max'] ?? 80);
            $payload['periodic_max'] = $pMax;
            $payload['notebook_max'] = $nbMax;
            $payload['sea_max'] = $seaMax;
            $payload['written_max'] = $wMax;
            $payload['max_marks'] = round($pMax + $nbMax + $seaMax + $wMax, 2);
        } else {
            $payload['periodic_max'] = null;
            $payload['notebook_max'] = null;
            $payload['sea_max'] = null;
            $payload['written_max'] = null;
            $payload['max_marks'] = $validated['max_marks'];
        }

        ExamSchedule::updateOrCreate(
            [
                'exam_id' => $validated['exam_id'],
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
            ],
            $payload
        );

        return redirect()->back()->with('success', 'Exam schedule slot and marks criteria saved successfully!');
    }

    public function destroySchedule(Request $request, $id, ExamRecordEraser $eraser, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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
    public function enterMarks(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $examId = $request->get('exam_id');
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $subjectId = $request->get('subject_id');

        if ($isScopedTeacher) {
            $allowedClassIds = $teacherScope->allowedClassIdsForMarks($user);
            $classes = SchoolClass::where('school_id', $schoolId)
                ->whereIn('id', $allowedClassIds)
                ->orderBy('name')
                ->get();

            $allowedSubjectIds = $teacherScope->allowedSubjectIdsForMarks(
                $user,
                $classId ? (int) $classId : null,
                $sectionId ? (int) $sectionId : null
            );
            $subjects = Subject::where('school_id', $schoolId)
                ->whereIn('id', $allowedSubjectIds)
                ->orderBy('name')
                ->get();

            $sections = $this->sectionOptions($schoolId, $classId);
            if ($classId) {
                $allowedSecIds = $teacherScope->allowedSectionIdsForMarks(
                    $user,
                    (int) $classId,
                    $subjectId ? (int) $subjectId : null
                );
                if ($allowedSecIds !== null) {
                    $sections = $sections->whereIn('id', $allowedSecIds)->values();
                }
            } else {
                $teacherSectionIds = $teacherScope->subjectAssignments($user)
                    ->pluck('section_id')
                    ->filter()
                    ->unique()
                    ->all();
                $sections = $sections->whereIn('id', $teacherSectionIds)->values();
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();
        }

        $schedule = null;
        $students = collect();
        $existingMarks = collect();
        $selectedExamObj = $examId ? $exams->find($examId) : null;
        $selectedSubjectObj = $subjectId ? Subject::find($subjectId) : null;

        if ($examId && $classId && $subjectId) {
            if ($isScopedTeacher && !$teacherScope->canTeach($user, (int) $classId, (int) $subjectId, $sectionId ? (int) $sectionId : null)) {
                abort(403, 'You are not assigned to teach this subject in the selected class or section.');
            }

            $schedule = ExamSchedule::where('exam_id', $examId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->first();

            $allowedSectionsForStudentFilter = $isScopedTeacher
                ? $teacherScope->allowedSectionsForSchedule($user, (int) $classId, (int) $subjectId)
                : null;

            $electiveStudentIds = null;
            if ($selectedSubjectObj && $selectedSubjectObj->is_elective && $selectedExamObj) {
                $electiveStudentIds = StudentElective::where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->where('session_id', $selectedExamObj->session_id)
                    ->pluck('student_id')
                    ->all();
            }

            // Fetch students enrolled in class/section (and only sections the teacher teaches + opted electives)
            $studentQuery = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSectionsForStudentFilter) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSectionsForStudentFilter !== null) {
                        $q->whereIn('section_id', $allowedSectionsForStudentFilter);
                    }
                })
                ->when($electiveStudentIds !== null, fn ($q) => $q->whereIn('id', $electiveStudentIds));

            $students = $studentQuery->with(['latestEnrollment.section'])->orderByRaw('CAST(roll_no AS INTEGER), first_name')->get();

            if ($schedule) {
                $existingMarks = ExamMark::where('exam_schedule_id', $schedule->id)->get()->keyBy('student_id');
            }
        }

        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $teacherAssignments = $isScopedTeacher ? $teacherScope->subjectAssignments($user) : collect();
        $periodicExams = $selectedExamObj
            ? $exams->where('id', '!=', $selectedExamObj->id)
                ->where('session_id', $selectedExamObj->session_id)
                ->where('type', 'Periodic Test')
                ->values()
            : collect();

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
            'grades',
            'isScopedTeacher',
            'teacherAssignments',
            'selectedExamObj',
            'periodicExams'
        ));
    }

    /**
     * Resolves eligible student IDs for an ExamSchedule considering class, teacher section scope, and electives.
     *
     * @return list<int>
     */
    private function eligibleStudentIdsForSchedule(ExamSchedule $schedule, $user, TeacherExamScope $teacherScope): array
    {
        $isScopedTeacher = $teacherScope->isScoped($user);
        $allowedSectionIds = $isScopedTeacher
            ? $teacherScope->allowedSectionsForSchedule($user, (int) $schedule->class_id, (int) $schedule->subject_id)
            : null;

        $schedule->loadMissing(['exam', 'subject']);
        $electiveStudentIds = null;
        if ($schedule->subject && $schedule->subject->is_elective && $schedule->exam) {
            $electiveStudentIds = StudentElective::where('class_id', $schedule->class_id)
                ->where('subject_id', $schedule->subject_id)
                ->where('session_id', $schedule->exam->session_id)
                ->pluck('student_id')
                ->all();
        }

        return Student::whereHas('latestEnrollment', function ($q) use ($schedule, $allowedSectionIds) {
            $q->where('class_id', $schedule->class_id);
            if ($allowedSectionIds !== null) {
                $q->whereIn('section_id', $allowedSectionIds);
            }
        })
            ->when($electiveStudentIds !== null, fn ($q) => $q->whereIn('id', $electiveStudentIds))
            ->pluck('id')
            ->all();
    }

    public function saveMarks(Request $request, TeacherExamScope $teacherScope)
    {
        $schedule = ExamSchedule::with('exam')->findOrFail($request->input('exam_schedule_id'));
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        if ($schedule->exam && $schedule->exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify marks.');
        }

        if ($isScopedTeacher && !$teacherScope->canTeach($user, (int) $schedule->class_id, (int) $schedule->subject_id)) {
            abort(403, 'You are not assigned to enter marks for this class and subject.');
        }
        $maxMarks = $schedule->max_marks > 0 ? (float) $schedule->max_marks : 100.0;
        $hasComponentPayload = $request->hasAny(['periodic', 'notebook', 'sea', 'written']);
        $compMax = $schedule->componentMaxes();

        // A score above the paper's maximum used to be stored as entered. It then produced
        // a percentage over 100, which matched no grade tier, so 120 out of 100 was saved
        // with the grade F — a typo in the marks sheet silently became the worst possible
        // result. The entry is now rejected and sent back to the field it came from.
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'marks' => ($hasComponentPayload ? 'nullable' : 'required') . '|array',
            'marks.*' => ['nullable', 'numeric', 'min:0', 'max:' . $maxMarks],
            'periodic' => 'nullable|array',
            'periodic.*' => ['nullable', 'numeric', 'min:0', 'max:' . $compMax['periodic']],
            'notebook' => 'nullable|array',
            'notebook.*' => ['nullable', 'numeric', 'min:0', 'max:' . $compMax['notebook']],
            'sea' => 'nullable|array',
            'sea.*' => ['nullable', 'numeric', 'min:0', 'max:' . $compMax['sea']],
            'written' => 'nullable|array',
            'written.*' => ['nullable', 'numeric', 'min:0', 'max:' . $compMax['written']],
            'absent' => 'nullable|array',
            'remarks' => 'nullable|array',
        ], [
            'marks.*.max' => "A mark cannot be more than this paper's maximum of {$maxMarks}.",
            'marks.*.min' => 'A mark cannot be negative.',
            'marks.*.numeric' => 'A mark must be a number.',
            'periodic.*.max' => "Periodic marks cannot exceed {$compMax['periodic']}.",
            'notebook.*.max' => "Note Book marks cannot exceed {$compMax['notebook']}.",
            'sea.*.max' => "SEA marks cannot exceed {$compMax['sea']}.",
            'written.*.max' => "Exam marks cannot exceed {$compMax['written']}.",
        ]);

        $grades = Grade::where('school_id', $this->schoolId())->orderBy('min_percentage', 'desc')->get();

        // The student ids arrive as the keys of the posted array, so anything could be in
        // there. Only students actually enrolled in the class (and section/elective)
        // this paper was scheduled for are written.
        $eligible = $this->eligibleStudentIdsForSchedule($schedule, $user, $teacherScope);

        $studentIds = collect(array_keys($validated['marks'] ?? []))
            ->merge(array_keys($validated['periodic'] ?? []))
            ->merge(array_keys($validated['notebook'] ?? []))
            ->merge(array_keys($validated['sea'] ?? []))
            ->merge(array_keys($validated['written'] ?? []))
            ->merge(array_keys($validated['absent'] ?? []))
            ->unique()
            ->values();

        $saved = 0;
        $skipped = 0;

        foreach ($studentIds as $studentId) {
            if (!in_array((int) $studentId, $eligible, true)) {
                $skipped++;
                continue;
            }

            $stored = $this->persistExamMarkRecord($schedule, (int) $studentId, [
                'absent' => isset($validated['absent'][$studentId]),
                'has_components' => $hasComponentPayload,
                'periodic' => $validated['periodic'][$studentId] ?? null,
                'notebook' => $validated['notebook'][$studentId] ?? null,
                'sea' => $validated['sea'][$studentId] ?? null,
                'written' => $validated['written'][$studentId] ?? null,
                'marks' => $validated['marks'][$studentId] ?? null,
            ], $grades, $validated['remarks'][$studentId] ?? null, true);

            if ($stored) {
                $saved++;
            }
        }

        $message = "Marks saved for {$saved} student(s).";
        if ($skipped > 0) {
            $message .= " {$skipped} entr(ies) were ignored because those students are not enrolled in this class.";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Shared persistence helper for ExamMarks (used by single-subject entry and class tabulation grid).
     */
    private function persistExamMarkRecord(
        ExamSchedule $schedule,
        int $studentId,
        array $input,
        $grades,
        ?string $remarks = null,
        bool $updateRemarks = false
    ): bool {
        $maxMarks = $schedule->max_marks > 0 ? (float) $schedule->max_marks : 100.0;
        $isAbsent = !empty($input['absent']);
        $hasComponentPayload = (bool) ($input['has_components'] ?? $schedule->hasComponentScheme());

        $pRaw = $input['periodic'] ?? null;
        $nbRaw = $input['notebook'] ?? null;
        $seaRaw = $input['sea'] ?? null;
        $wRaw = $input['written'] ?? null;
        $directRaw = $input['marks'] ?? null;

        $anyComponentEntered = ($pRaw !== null && $pRaw !== '')
            || ($nbRaw !== null && $nbRaw !== '')
            || ($seaRaw !== null && $seaRaw !== '')
            || ($wRaw !== null && $wRaw !== '');

        // A blank box is not a zero: it means nothing has been entered for that student yet.
        if (!$isAbsent && !$anyComponentEntered && ($directRaw === null || $directRaw === '')) {
            return false;
        }

        if ($isAbsent) {
            $scoreVal = 0.0;
            $pVal = null;
            $nbVal = null;
            $seaVal = null;
            $wVal = null;
        } elseif ($hasComponentPayload && $anyComponentEntered) {
            $pVal = ($pRaw !== null && $pRaw !== '') ? round((float) $pRaw, 2) : null;
            $nbVal = ($nbRaw !== null && $nbRaw !== '') ? round((float) $nbRaw, 2) : null;
            $seaVal = ($seaRaw !== null && $seaRaw !== '') ? round((float) $seaRaw, 2) : null;
            $wVal = ($wRaw !== null && $wRaw !== '') ? round((float) $wRaw, 2) : null;
            $scoreVal = round(($pVal ?? 0) + ($nbVal ?? 0) + ($seaVal ?? 0) + ($wVal ?? 0), 2);
        } else {
            $scoreVal = round((float) $directRaw, 2);
            $pVal = null;
            $nbVal = null;
            $seaVal = null;
            $wVal = null;
        }

        $percentage = $maxMarks > 0 ? ($scoreVal / $maxMarks) * 100 : 0.0;
        $matchedGrade = $isAbsent ? 'AB' : $this->matchGrade($percentage, $grades);

        $attributes = [
            'marks_obtained' => $scoreVal,
            'periodic_marks' => $pVal,
            'notebook_marks' => $nbVal,
            'sea_marks' => $seaVal,
            'written_marks' => $wVal,
            'is_absent' => $isAbsent,
            'grade' => $matchedGrade,
        ];

        if ($updateRemarks) {
            $attributes['remarks'] = $remarks;
        }

        ExamMark::updateOrCreate(
            [
                'exam_schedule_id' => $schedule->id,
                'student_id' => $studentId,
            ],
            $attributes
        );

        return true;
    }

    /**
     * Pulls & averages Periodic Test scores from selected PA exams and scales them
     * into the schedule's periodic_max (e.g. out of 10 with 2-decimal precision).
     */
    public function pullPeriodicMarks(Request $request, TeacherExamScope $teacherScope)
    {
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'source_exam_ids' => 'required|array|min:1',
            'source_exam_ids.*' => 'integer|exists:exams,id',
        ]);

        $schedule = ExamSchedule::with('exam')->findOrFail($validated['exam_schedule_id']);
        $user = $request->user();

        if ($schedule->exam && $schedule->exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify marks.');
        }
        if ($teacherScope->isScoped($user) && !$teacherScope->canTeach($user, (int) $schedule->class_id, (int) $schedule->subject_id)) {
            abort(403, 'You are not assigned to enter marks for this class and subject.');
        }

        $compMax = $schedule->componentMaxes();
        $periodicMax = (float) ($compMax['periodic'] ?? 0);
        if ($periodicMax <= 0) {
            return redirect()->back()->with('error', 'This schedule has Periodic Max set to 0.');
        }

        $eligibleIds = $this->eligibleStudentIdsForSchedule($schedule, $user, $teacherScope);
        $sourceSchedules = ExamSchedule::whereIn('exam_id', $validated['source_exam_ids'])
            ->where('class_id', $schedule->class_id)
            ->where('subject_id', $schedule->subject_id)
            ->get();

        if ($sourceSchedules->isEmpty()) {
            return redirect()->back()->with('error', 'No matching subject schedules found in the selected Periodic Test(s).');
        }

        $sourceMarksByStudent = ExamMark::with('schedule')
            ->whereIn('exam_schedule_id', $sourceSchedules->pluck('id'))
            ->whereIn('student_id', $eligibleIds)
            ->get()
            ->groupBy('student_id');

        $grades = Grade::where('school_id', $this->schoolId())->orderBy('min_percentage', 'desc')->get();
        $maxMarks = $schedule->max_marks > 0 ? (float) $schedule->max_marks : 100.0;
        $updated = 0;

        foreach ($eligibleIds as $sid) {
            $paMarks = $sourceMarksByStudent->get($sid);
            if (!$paMarks || $paMarks->isEmpty()) {
                continue;
            }

            $pcts = [];
            foreach ($paMarks as $pm) {
                $sMax = (float) ($pm->schedule?->max_marks ?? 0);
                if ($sMax <= 0) {
                    continue;
                }
                $val = $pm->is_absent ? 0.0 : (float) $pm->marks_obtained;
                $pcts[] = ($val / $sMax) * 100;
            }

            if (empty($pcts)) {
                continue;
            }

            $avgPct = array_sum($pcts) / count($pcts);
            $scaledPeriodic = round(($avgPct / 100) * $periodicMax, 2);

            $existing = ExamMark::where('exam_schedule_id', $schedule->id)->where('student_id', $sid)->first();
            $nb = (float) ($existing?->notebook_marks ?? 0);
            $sea = (float) ($existing?->sea_marks ?? 0);
            $w = (float) ($existing?->written_marks ?? 0);
            $total = round($scaledPeriodic + $nb + $sea + $w, 2);
            $totalPct = $maxMarks > 0 ? ($total / $maxMarks) * 100 : 0.0;
            $matchedGrade = $this->matchGrade($totalPct, $grades);

            ExamMark::updateOrCreate(
                ['exam_schedule_id' => $schedule->id, 'student_id' => $sid],
                [
                    'periodic_marks' => $scaledPeriodic,
                    'marks_obtained' => $total,
                    'is_absent' => false,
                    'grade' => $matchedGrade,
                ]
            );
            $updated++;
        }

        return redirect()->back()->with('success', "Scaled Periodic marks (out of {$periodicMax}) updated for {$updated} student(s).");
    }

    /** Downloads a CSV template pre-populated with eligible students for bulk marks entry. */
    public function downloadMarksTemplate(Request $request, TeacherExamScope $teacherScope)
    {
        $schedule = ExamSchedule::with(['schoolClass', 'subject', 'exam'])->findOrFail($request->query('exam_schedule_id'));
        $user = $request->user();

        if ($teacherScope->isScoped($user) && !$teacherScope->canTeach($user, (int) $schedule->class_id, (int) $schedule->subject_id)) {
            abort(403, 'You are not assigned to this class and subject.');
        }

        $eligibleIds = $this->eligibleStudentIdsForSchedule($schedule, $user, $teacherScope);
        $students = Student::whereIn('id', $eligibleIds)
            ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
            ->get();
        $existing = ExamMark::where('exam_schedule_id', $schedule->id)->get()->keyBy('student_id');
        $useComp = $schedule->hasComponentScheme();

        $filename = 'marks_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', ($schedule->schoolClass->name ?? 'class') . '_' . ($schedule->subject->name ?? 'subject')) . '.csv';

        return response()->streamDownload(function () use ($students, $existing, $useComp) {
            $out = fopen('php://output', 'w');
            if ($useComp) {
                fputcsv($out, ['student_id', 'admission_no', 'roll_no', 'student_name', 'periodic', 'notebook', 'sea', 'written', 'absent', 'remarks']);
            } else {
                fputcsv($out, ['student_id', 'admission_no', 'roll_no', 'student_name', 'marks_obtained', 'absent', 'remarks']);
            }
            foreach ($students as $st) {
                $m = $existing->get($st->id);
                if ($useComp) {
                    fputcsv($out, [
                        $st->id,
                        $st->admission_no,
                        $st->roll_no ?? '',
                        $st->full_name,
                        $m?->periodic_marks ?? '',
                        $m?->notebook_marks ?? '',
                        $m?->sea_marks ?? '',
                        $m?->written_marks ?? '',
                        ($m && $m->is_absent) ? '1' : '0',
                        $m?->remarks ?? '',
                    ]);
                } else {
                    fputcsv($out, [
                        $st->id,
                        $st->admission_no,
                        $st->roll_no ?? '',
                        $st->full_name,
                        $m?->marks_obtained ?? '',
                        ($m && $m->is_absent) ? '1' : '0',
                        $m?->remarks ?? '',
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Imports marks from an uploaded CSV file for the given ExamSchedule. */
    public function importMarksCsv(Request $request, TeacherExamScope $teacherScope)
    {
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $schedule = ExamSchedule::with('exam')->findOrFail($validated['exam_schedule_id']);
        $user = $request->user();

        if ($schedule->exam && $schedule->exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify marks.');
        }
        if ($teacherScope->isScoped($user) && !$teacherScope->canTeach($user, (int) $schedule->class_id, (int) $schedule->subject_id)) {
            abort(403, 'You are not assigned to enter marks for this class and subject.');
        }

        $eligibleIds = $this->eligibleStudentIdsForSchedule($schedule, $user, $teacherScope);
        $grades = Grade::where('school_id', $this->schoolId())->orderBy('min_percentage', 'desc')->get();
        $compMax = $schedule->componentMaxes();
        $maxMarks = $schedule->max_marks > 0 ? (float) $schedule->max_marks : 100.0;
        $useComp = $schedule->hasComponentScheme();

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = $handle ? fgetcsv($handle) : null;
        if (!$header) {
            return redirect()->back()->with('error', 'Uploaded CSV file is empty.');
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $saved = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $data = [];
            foreach ($header as $i => $col) {
                $data[$col] = isset($row[$i]) ? trim((string) $row[$i]) : '';
            }

            $sid = isset($data['student_id']) ? (int) $data['student_id'] : 0;
            if (!$sid || !in_array($sid, $eligibleIds, true)) {
                $skipped++;
                continue;
            }

            $isAbsent = in_array(strtolower($data['absent'] ?? ''), ['1', 'yes', 'true', 'ab'], true);
            $remarks = ($data['remarks'] ?? '') !== '' ? $data['remarks'] : null;

            if ($isAbsent) {
                $scoreVal = 0.0;
                $pVal = $nbVal = $seaVal = $wVal = null;
                $matchedGrade = 'AB';
            } elseif ($useComp) {
                $pRaw = $data['periodic'] ?? '';
                $nbRaw = $data['notebook'] ?? '';
                $seaRaw = $data['sea'] ?? '';
                $wRaw = $data['written'] ?? '';
                if ($pRaw === '' && $nbRaw === '' && $seaRaw === '' && $wRaw === '') {
                    continue;
                }
                $pVal = $pRaw !== '' ? min($compMax['periodic'], max(0, round((float) $pRaw, 2))) : null;
                $nbVal = $nbRaw !== '' ? min($compMax['notebook'], max(0, round((float) $nbRaw, 2))) : null;
                $seaVal = $seaRaw !== '' ? min($compMax['sea'], max(0, round((float) $seaRaw, 2))) : null;
                $wVal = $wRaw !== '' ? min($compMax['written'], max(0, round((float) $wRaw, 2))) : null;
                $scoreVal = round(($pVal ?? 0) + ($nbVal ?? 0) + ($seaVal ?? 0) + ($wVal ?? 0), 2);
                $matchedGrade = $this->matchGrade($maxMarks > 0 ? ($scoreVal / $maxMarks) * 100 : 0.0, $grades);
            } else {
                $rawScore = $data['marks_obtained'] ?? '';
                if ($rawScore === '') {
                    continue;
                }
                $scoreVal = min($maxMarks, max(0, round((float) $rawScore, 2)));
                $pVal = $nbVal = $seaVal = $wVal = null;
                $matchedGrade = $this->matchGrade($maxMarks > 0 ? ($scoreVal / $maxMarks) * 100 : 0.0, $grades);
            }

            ExamMark::updateOrCreate(
                ['exam_schedule_id' => $schedule->id, 'student_id' => $sid],
                [
                    'marks_obtained' => $scoreVal,
                    'periodic_marks' => $pVal,
                    'notebook_marks' => $nbVal,
                    'sea_marks' => $seaVal,
                    'written_marks' => $wVal,
                    'is_absent' => $isAbsent,
                    'grade' => $matchedGrade,
                    'remarks' => $remarks,
                ]
            );
            $saved++;
        }
        fclose($handle);

        $msg = "Imported marks for {$saved} student(s) from CSV.";
        if ($skipped > 0) {
            $msg .= " {$skipped} row(s) skipped (not eligible for this class/section).";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * 6. Cocurricular Grades
     */
    public function cocurricularGrades(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $examId = $request->get('exam_id');

        if ($isScopedTeacher) {
            $allowedInChargeClassIds = $teacherScope->allowedInChargeClassIds($user);
            $classes = SchoolClass::where('school_id', $schoolId)
                ->whereIn('id', $allowedInChargeClassIds)
                ->orderBy('name')
                ->get();

            $allowedSecIds = $teacherScope->allowedInChargeSectionIds($user, $classId ? (int) $classId : null) ?? [];
            $sections = $this->sectionOptions($schoolId, $classId)->whereIn('id', $allowedSecIds)->values();

            if ($classId && !$teacherScope->canManageAsClassTeacher($user, (int) $classId, $sectionId ? (int) $sectionId : null)) {
                abort(403, 'Only the assigned Class Teacher can enter Co-Scholastic & Discipline grades for this class/section.');
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $allowedSecIds = null;
        }
        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();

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
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $areas = $areaRecords->pluck('name')->all();

        $students = collect();
        $existingGrades = collect();

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSecIds) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSecIds !== null) {
                        $q->whereIn('section_id', $allowedSecIds);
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
            'existingGrades',
            'isScopedTeacher'
        ));
    }

    /** Adds a co-scholastic or discipline area to the school's own list. */
    public function storeCocurricularArea(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'category' => ['nullable', 'string', Rule::in(array_keys(CocurricularArea::CATEGORIES))],
        ]);

        $schoolId = 1;
        $name = trim($validated['name']);
        $category = $validated['category'] ?? CocurricularArea::CATEGORY_COSCHOLASTIC;

        $existing = CocurricularArea::where('school_id', $schoolId)->where('name', $name)->first();

        if ($existing) {
            // Re-listing a retired area rather than refusing: the grades recorded under
            // that name are still there and become visible again with it.
            if (!$existing->is_active || $existing->category !== $category) {
                $existing->update(['is_active' => true, 'category' => $category]);

                return redirect()->back()->with('success', "'{$name}' is listed again.");
            }

            return redirect()->back()->with('error', "'{$name}' is already on the list.");
        }

        CocurricularArea::create([
            'school_id' => $schoolId,
            'name' => $name,
            'category' => $category,
            'sort_order' => (CocurricularArea::where('school_id', $schoolId)->max('sort_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Area '{$name}' added.");
    }

    /** Seeds the standard 10 Co-Scholastic + 10 Discipline items for CBSE Progress Reports. */
    public function loadCbseCocurricularAreas(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $created = CocurricularArea::seedCbseStandardAreas($this->schoolId());

        $msg = $created > 0
            ? "Added {$created} CBSE Co-Scholastic & Discipline item(s)."
            : 'All 20 CBSE Co-Scholastic & Discipline items are already active.';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Retires a co-scholastic area.
     *
     * Retired, not deleted, when grades were recorded under it: cocurricular_grades joins
     * by area_name, so deleting the row would leave those grades describing an area the
     * school can no longer see or explain.
     */
    public function destroyCocurricularArea(Request $request, $id, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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

    public function saveCocurricularGrades(Request $request, TeacherExamScope $teacherScope)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'grades' => 'required|array',
        ]);

        $examId = $validated['exam_id'];
        $exam = Exam::findOrFail($examId);
        if ($exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify co-curricular grades.');
        }

        $schoolId = $this->schoolId();
        $user = $request->user();
        $allowedStudentIds = null;

        if ($teacherScope->isScoped($user)) {
            $inChargeSecIds = $teacherScope->allowedInChargeSectionIds($user) ?? [];
            if (empty($inChargeSecIds)) {
                abort(403, 'Only a Class Teacher (Section In-Charge) can record Co-Scholastic & Discipline grades.');
            }
            $allowedStudentIds = Student::whereHas('latestEnrollment', fn ($q) => $q->whereIn('section_id', $inChargeSecIds))
                ->pluck('id')
                ->all();
        }

        // Only areas the school actually lists. area_name arrives as an array key, so
        // without this an arbitrary string could be stored as an area and would then show
        // up on nothing.
        $allowedAreas = CocurricularArea::where('school_id', $schoolId)->pluck('name')->all();

        foreach ($validated['grades'] as $studentId => $areas) {
            if ($allowedStudentIds !== null && !in_array((int) $studentId, $allowedStudentIds, true)) {
                continue;
            }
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
    public function grades(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();

        return view('exams.grades', compact('school', 'grades'));
    }

    public function storeGrade(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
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

    public function destroyGrade(Request $request, $id, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $grade = Grade::findOrFail($id);
        $name = $grade->name;
        $grade->delete();

        return redirect()->back()->with('success', "Grade tier '{$name}' deleted.");
    }

    /**
     * 8. Generate Marksheets & Report Cards Directory
     */
    public function marksheet(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        if ($isScopedTeacher) {
            $allowedClassIds = $teacherScope->allowedMarksheetClassIds($user);
            $classes = SchoolClass::where('school_id', $schoolId)
                ->whereIn('id', $allowedClassIds)
                ->orderBy('name')
                ->get();

            $allowedSecIds = collect($teacherScope->allowedInChargeSectionIds($user, $classId ? (int) $classId : null) ?? [])
                ->merge($teacherScope->subjectAssignments($user)
                    ->when($classId, fn ($c) => $c->where('class_id', (int) $classId))
                    ->pluck('section_id')
                    ->filter())
                ->unique()
                ->values()
                ->all();

            $sections = $this->sectionOptions($schoolId, $classId)->whereIn('id', $allowedSecIds)->values();

            if ($classId && !in_array((int) $classId, $allowedClassIds, true)) {
                abort(403, 'You are not assigned to this class.');
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $allowedSecIds = null;
        }

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $sessions = AcademicSession::where('school_id', $schoolId)->orderBy('name', 'desc')->get();

        $mode = $request->get('mode', 'single'); // 'single' | 'combined'
        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);
        $term1ExamId = $request->get('term1_exam_id') ?? ($exams->firstWhere('term', 'Term 1')?->id);
        $term2ExamId = $request->get('term2_exam_id') ?? ($exams->firstWhere('term', 'Term 2')?->id);

        $students = collect();

        if ($classId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSecIds) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSecIds !== null && !empty($allowedSecIds)) {
                        $q->whereIn('section_id', $allowedSecIds);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
                ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
                ->get();
        }

        return view('exams.marksheet', compact(
            'school',
            'classes',
            'sections',
            'exams',
            'sessions',
            'mode',
            'classId',
            'sectionId',
            'examId',
            'term1ExamId',
            'term2ExamId',
            'students'
        ));
    }

    /**
     * Resolves Term 1, Term 2 and primary exam from route / query parameters.
     *
     * @return array{0: ?Exam, 1: ?Exam, 2: ?Exam}
     */
    private function resolveTermExams(?Exam $exam, ?int $term1ExamId, ?int $term2ExamId, bool $singleOnly = false): array
    {
        if ($term1ExamId || $term2ExamId) {
            $t1 = $term1ExamId ? Exam::with('academicSession')->find($term1ExamId) : null;
            $t2 = $term2ExamId ? Exam::with('academicSession')->find($term2ExamId) : null;

            return [$t1, $t2, $t2 ?? $t1];
        }

        if (!$exam) {
            return [null, null, null];
        }

        $exam->loadMissing('academicSession');

        if ($exam->term === 'Term 2') {
            $pairedT1 = null;
            if (!$singleOnly) {
                $pairedT1 = Exam::with('academicSession')
                    ->where('school_id', $exam->school_id)
                    ->where('session_id', $exam->session_id)
                    ->where('term', 'Term 1')
                    ->orderBy('start_date', 'desc')
                    ->first();
            }

            return [$pairedT1, $exam, $exam];
        }

        return [$exam, null, $exam];
    }

    private function matchGrade(?float $percentage, $grades): ?string
    {
        if ($percentage === null) {
            return null;
        }

        foreach ($grades as $g) {
            if ($percentage >= (float) $g->min_percentage && $percentage <= (float) $g->max_percentage) {
                return $g->name;
            }
        }

        return null;
    }

    private function resolveTermWeightages(?School $school, ?Request $request = null): array
    {
        if ($request && $request->filled('t1_weight') && $request->filled('t2_weight')) {
            $w1 = (float) $request->get('t1_weight');
            $w2 = (float) $request->get('t2_weight');
            if ($w1 >= 0 && $w2 >= 0 && abs(($w1 + $w2) - 100.0) <= 0.01) {
                return [round($w1, 2), round($w2, 2)];
            }
        }

        $w1 = (float) ($school?->report_term1_weightage ?? 50.0);
        $w2 = (float) ($school?->report_term2_weightage ?? 50.0);
        if ($w1 < 0 || $w2 < 0 || abs(($w1 + $w2) - 100.0) > 0.01) {
            return [50.0, 50.0];
        }

        return [round($w1, 2), round($w2, 2)];
    }

    /**
     * Computes competition ranks (1, 2, 2, 4...) for students in the same class.
     *
     * @return array<int, int> student_id => rank
     */
    private function computeClassRankMap(?int $classId, ?Exam $term1Exam, ?Exam $term2Exam, float $t1Weight = 50.0, float $t2Weight = 50.0): array
    {
        if (!$classId || (!$term1Exam && !$term2Exam)) {
            return [];
        }

        $peerIds = Student::whereHas('latestEnrollment', fn ($q) => $q->where('class_id', $classId))
            ->pluck('id')
            ->all();

        if (empty($peerIds)) {
            return [];
        }

        $t1Marks = $term1Exam
            ? ExamMark::with('schedule')
                ->whereIn('student_id', $peerIds)
                ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term1Exam->id))
                ->get()
                ->groupBy('student_id')
            : collect();

        $t2Marks = $term2Exam
            ? ExamMark::with('schedule')
                ->whereIn('student_id', $peerIds)
                ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term2Exam->id))
                ->get()
                ->groupBy('student_id')
            : collect();

        $totals = [];
        foreach ($peerIds as $sid) {
            $m1BySub = ($t1Marks->get($sid) ?? collect())->keyBy(fn ($m) => $m->schedule?->subject_id);
            $m2BySub = ($t2Marks->get($sid) ?? collect())->keyBy(fn ($m) => $m->schedule?->subject_id);
            $subjectIds = $m1BySub->keys()->merge($m2BySub->keys())->filter()->unique();

            if ($subjectIds->isEmpty()) {
                continue;
            }

            $sum = 0.0;
            foreach ($subjectIds as $subId) {
                $m1 = $m1BySub->get($subId);
                $m2 = $m2BySub->get($subId);
                $s1 = $m1 ? ($m1->is_absent ? 0.0 : (float) $m1->marks_obtained) : null;
                $s2 = $m2 ? ($m2->is_absent ? 0.0 : (float) $m2->marks_obtained) : null;

                if ($s1 !== null && $s2 !== null) {
                    $max1 = (float) ($m1->schedule->max_marks ?? 100);
                    $max2 = (float) ($m2->schedule->max_marks ?? 100);
                    $p1 = $max1 > 0 ? ($s1 / $max1) * 100 : 0.0;
                    $p2 = $max2 > 0 ? ($s2 / $max2) * 100 : 0.0;
                    $sum += round(($p1 * ($t1Weight / 100.0)) + ($p2 * ($t2Weight / 100.0)), 2);
                } else {
                    $sum += ($s1 ?? $s2 ?? 0.0);
                }
            }

            $totals[$sid] = round($sum, 2);
        }

        arsort($totals, SORT_NUMERIC);

        $ranks = [];
        $position = 0;
        $lastScore = null;
        $currentRank = 0;
        foreach ($totals as $sid => $score) {
            $position++;
            if ($lastScore === null || abs($score - $lastScore) > 0.0001) {
                $currentRank = $position;
                $lastScore = $score;
            }
            $ranks[$sid] = $currentRank;
        }

        return $ranks;
    }

    /**
     * Builds the complete CBSE Progress Report view-model for one student.
     */
    private function buildReportCardPayload(
        Student $student,
        ?Exam $term1Exam,
        ?Exam $term2Exam,
        ?Exam $primaryExam,
        $grades,
        $coAreas,
        $discAreas,
        array $rankMap = [],
        float $t1Weight = 50.0,
        float $t2Weight = 50.0
    ): array {
        $t1Marks = $term1Exam
            ? ExamMark::with('schedule.subject')
                ->where('student_id', $student->id)
                ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term1Exam->id))
                ->get()
            : collect();

        $t2Marks = $term2Exam
            ? ExamMark::with('schedule.subject')
                ->where('student_id', $student->id)
                ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term2Exam->id))
                ->get()
            : collect();

        $summary = $this->summarizeStudentTermMarks($t1Marks, $t2Marks, $grades, $t1Weight, $t2Weight);
        $subjectRows = $summary['subjectRows'];
        $allMarks = $summary['allMarks'];
        $totalScored = $summary['totalScored'];
        $totalMax = $summary['totalMax'];
        $percentage = $summary['percentage'];
        $overallGrade = $summary['overallGrade'];
        $overallResult = $summary['overallResult'];

        // Co-Scholastic & Discipline (strictly for Term 1 and Term 2 exams only)
        $t1CoGrades = $term1Exam
            ? CocurricularGrade::where('student_id', $student->id)->where('exam_id', $term1Exam->id)->get()->keyBy('area_name')
            : collect();
        $t2CoGrades = $term2Exam
            ? CocurricularGrade::where('student_id', $student->id)->where('exam_id', $term2Exam->id)->get()->keyBy('area_name')
            : collect();

        $cocurricular = $t1CoGrades->values()->merge($t2CoGrades->values());

        $buildAreaRows = function ($areaList, $recordedNames, $isDiscipline) use ($t1CoGrades, $t2CoGrades) {
            $names = $areaList->pluck('name')->all();
            foreach ($recordedNames as $recName) {
                $looksDisc = str_contains(strtolower($recName), 'discipline');
                if ($looksDisc === $isDiscipline && !in_array($recName, $names, true)) {
                    $names[] = $recName;
                }
            }

            return collect($names)->map(fn ($name) => [
                'name' => $name,
                't1' => $t1CoGrades->get($name)?->grade,
                't2' => $t2CoGrades->get($name)?->grade,
            ]);
        };

        $recordedAllNames = $t1CoGrades->keys()->merge($t2CoGrades->keys())->unique()->values()->all();
        $coScholasticRows = $buildAreaRows($coAreas, $recordedAllNames, false);
        $disciplineRows = $buildAreaRows($discAreas, $recordedAllNames, true);

        // Remarks, Attendance, Rank & Issue Date
        $remark1 = $term1Exam
            ? StudentExamRemark::where('student_id', $student->id)->where('exam_id', $term1Exam->id)->first()
            : null;
        $remark2 = $term2Exam
            ? StudentExamRemark::where('student_id', $student->id)->where('exam_id', $term2Exam->id)->first()
            : null;
        $remark = $remark2 ?? $remark1;

        $attendanceDisplay = null;
        if ($remark && $remark->days_present !== null && $remark->total_working_days) {
            $attendanceDisplay = "{$remark->days_present}/{$remark->total_working_days}";
        } elseif ($remark && $remark->attendance_percentage !== null) {
            $attendanceDisplay = ((float) $remark->attendance_percentage) . '%';
        }

        $rank = $remark?->rank ?? ($allMarks->isNotEmpty() ? ($rankMap[$student->id] ?? null) : null);

        $promotionRemark = null;
        if ($remark && trim((string) $remark->result_status) !== '') {
            $promotionRemark = $remark->result_status;
        } elseif ($remark && trim((string) $remark->class_teacher_remarks) !== '') {
            $promotionRemark = $remark->class_teacher_remarks;
        }

        $reportDate = $remark?->result_date?->format('d/m/Y')
            ?? ($primaryExam?->end_date ? Carbon::parse($primaryExam->end_date)->format('d/m/Y') : null);

        return [
            'student' => $student,
            'marks' => $allMarks,
            'subjectRows' => $subjectRows,
            'cocurricular' => $cocurricular,
            'coScholasticRows' => $coScholasticRows,
            'disciplineRows' => $disciplineRows,
            'remark' => $remark,
            'totalScored' => $totalScored,
            'totalMax' => $totalMax,
            'percentage' => $percentage,
            'overallGrade' => $overallGrade,
            'overallResult' => $overallResult,
            'attendanceDisplay' => $attendanceDisplay,
            'rank' => $rank,
            'promotionRemark' => $promotionRemark,
            'reportDate' => $reportDate,
        ];
    }

    /**
     * Reusable view-model builder for a student's Progress Report (used by Admin/Teacher & Student/Parent portal).
     */
    public function buildSingleStudentReportViewData(
        Request $request,
        Student $student,
        ?Exam $baseExam,
        ?int $term1ExamId = null,
        ?int $term2ExamId = null,
        bool $singleOnly = false
    ): array {
        $school = School::find($student->school_id) ?? School::first();
        $schoolId = $school?->id ?? 1;
        [$t1Weight, $t2Weight] = $this->resolveTermWeightages($school, $request);

        [$term1Exam, $term2Exam, $exam] = $this->resolveTermExams(
            $baseExam,
            $term1ExamId,
            $term2ExamId,
            $singleOnly
        );

        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $activeAreas = CocurricularArea::where('school_id', $schoolId)->active()->orderBy('sort_order')->orderBy('name')->get();
        $coAreas = $activeAreas->where('category', '!=', CocurricularArea::CATEGORY_DISCIPLINE);
        $discAreas = $activeAreas->where('category', CocurricularArea::CATEGORY_DISCIPLINE);

        $classId = $student->latestEnrollment?->class_id;
        $rankMap = $this->computeClassRankMap($classId, $term1Exam, $term2Exam, $t1Weight, $t2Weight);

        $card = $this->buildReportCardPayload(
            $student,
            $term1Exam,
            $term2Exam,
            $exam,
            $grades,
            $coAreas,
            $discAreas,
            $rankMap,
            $t1Weight,
            $t2Weight
        );

        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();
        $sessionName = $exam?->academicSession?->name ?? $term1Exam?->academicSession?->name;
        $isCombined = (bool) ($term1Exam && $term2Exam);
        $cards = [$card];

        return array_merge($card, compact(
            'school',
            'compliance',
            'sessionName',
            'exam',
            'term1Exam',
            'term2Exam',
            'isCombined',
            't1Weight',
            't2Weight',
            'grades',
            'cards'
        ));
    }

    /**
     * Printable Holistic CBSE Report Card
     */
    public function showMarksheet(Request $request, TeacherExamScope $teacherScope, $studentId, $examId = null)
    {
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])->findOrFail($studentId);
        $school = School::find($student->school_id) ?? School::first();
        $schoolId = $school?->id ?? 1;
        $user = $request->user();

        if ($teacherScope->isScoped($user)) {
            $classId = (int) ($student->latestEnrollment?->class_id ?? 0);
            if (!in_array($classId, $teacherScope->allowedMarksheetClassIds($user), true)) {
                abort(403, 'You are not assigned to this student\'s class.');
            }
        }

        $baseExam = $examId
            ? Exam::findOrFail($examId)
            : Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();

        $data = $this->buildSingleStudentReportViewData(
            $request,
            $student,
            $baseExam,
            $request->filled('term1_exam_id') ? (int) $request->get('term1_exam_id') : null,
            $request->filled('term2_exam_id') ? (int) $request->get('term2_exam_id') : null,
            $request->boolean('single')
        );

        return view('exams.report_card', $data);
    }

    public function downloadMarksheetPdf(
        Request $request,
        TeacherExamScope $teacherScope,
        ReportCardPdfBuilder $pdfBuilder,
        $studentId,
        $examId = null
    ) {
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])->findOrFail($studentId);
        $school = School::find($student->school_id) ?? School::first();
        $schoolId = $school?->id ?? 1;
        $user = $request->user();

        if ($teacherScope->isScoped($user)) {
            $classId = (int) ($student->latestEnrollment?->class_id ?? 0);
            if (!in_array($classId, $teacherScope->allowedMarksheetClassIds($user), true)) {
                abort(403, 'You are not assigned to this student\'s class.');
            }
        }

        $baseExam = $examId
            ? Exam::findOrFail($examId)
            : Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();

        $data = $this->buildSingleStudentReportViewData(
            $request,
            $student,
            $baseExam,
            $request->filled('term1_exam_id') ? (int) $request->get('term1_exam_id') : null,
            $request->filled('term2_exam_id') ? (int) $request->get('term2_exam_id') : null,
            $request->boolean('single')
        );

        $pdf = $pdfBuilder->build(
            $data['cards'],
            $data['school'],
            $data['compliance'],
            $data['grades'],
            $data['exam'],
            $data['sessionName'],
            $data['isCombined'],
            $data['t1Weight'],
            $data['t2Weight']
        );

        $slug = \Illuminate\Support\Str::slug($student->admission_number . '_' . $student->full_name);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="progress_report_' . $slug . '.pdf"',
        ]);
    }

    /**
     * Batch Printable Report Cards for an entire Class / Section.
     */
    private function buildClassMarksheetsData(Request $request, TeacherExamScope $teacherScope): array
    {
        $school = School::find($this->schoolId()) ?? School::first();
        $schoolId = $school?->id ?? 1;
        $user = $request->user();

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        if ($teacherScope->isScoped($user)) {
            if (!$classId || !in_array((int) $classId, $teacherScope->allowedMarksheetClassIds($user), true)) {
                abort(403, 'You are not assigned to this class.');
            }
        }

        [$t1Weight, $t2Weight] = $this->resolveTermWeightages($school, $request);
        $examId = $request->get('exam_id');
        $term1ExamId = $request->filled('term1_exam_id') ? (int) $request->get('term1_exam_id') : null;
        $term2ExamId = $request->filled('term2_exam_id') ? (int) $request->get('term2_exam_id') : null;

        $baseExam = $examId
            ? Exam::find($examId)
            : Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();

        [$term1Exam, $term2Exam, $exam] = $this->resolveTermExams(
            $baseExam,
            $term1ExamId,
            $term2ExamId,
            $request->boolean('single')
        );

        $students = Student::where('school_id', $schoolId)
            ->when($classId, function ($q) use ($classId, $sectionId) {
                $q->whereHas('latestEnrollment', function ($eq) use ($classId, $sectionId) {
                    $eq->where('class_id', $classId);
                    if ($sectionId) {
                        $eq->where('section_id', $sectionId);
                    }
                });
            })
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
            ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
            ->get();

        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $activeAreas = CocurricularArea::where('school_id', $schoolId)->active()->orderBy('sort_order')->orderBy('name')->get();
        $coAreas = $activeAreas->where('category', '!=', CocurricularArea::CATEGORY_DISCIPLINE);
        $discAreas = $activeAreas->where('category', CocurricularArea::CATEGORY_DISCIPLINE);

        $rankMap = $this->computeClassRankMap($classId ? (int) $classId : null, $term1Exam, $term2Exam, $t1Weight, $t2Weight);

        $cards = $students->map(fn ($st) => $this->buildReportCardPayload(
            $st,
            $term1Exam,
            $term2Exam,
            $exam,
            $grades,
            $coAreas,
            $discAreas,
            $rankMap,
            $t1Weight,
            $t2Weight
        ))->all();

        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();
        $sessionName = $exam?->academicSession?->name ?? $term1Exam?->academicSession?->name;
        $isCombined = (bool) ($term1Exam && $term2Exam);

        return compact(
            'school',
            'compliance',
            'sessionName',
            'exam',
            'term1Exam',
            'term2Exam',
            'isCombined',
            't1Weight',
            't2Weight',
            'grades',
            'cards'
        );
    }

    public function showClassMarksheets(Request $request, TeacherExamScope $teacherScope)
    {
        return view('exams.report_card', $this->buildClassMarksheetsData($request, $teacherScope));
    }

    public function downloadClassMarksheetsPdf(
        Request $request,
        TeacherExamScope $teacherScope,
        ReportCardPdfBuilder $pdfBuilder
    ) {
        $data = $this->buildClassMarksheetsData($request, $teacherScope);
        $pdf = $pdfBuilder->build(
            $data['cards'],
            $data['school'],
            $data['compliance'],
            $data['grades'],
            $data['exam'],
            $data['sessionName'],
            $data['isCombined'],
            $data['t1Weight'],
            $data['t2Weight']
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="class_progress_reports.pdf"',
        ]);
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
    public function marksheetRemarks(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        if ($isScopedTeacher) {
            $allowedInChargeClassIds = $teacherScope->allowedInChargeClassIds($user);
            $classes = SchoolClass::where('school_id', $schoolId)
                ->whereIn('id', $allowedInChargeClassIds)
                ->orderBy('name')
                ->get();

            $allowedSecIds = $teacherScope->allowedInChargeSectionIds($user, $classId ? (int) $classId : null) ?? [];
            $sections = $this->sectionOptions($schoolId, $classId)->whereIn('id', $allowedSecIds)->values();

            if ($classId && !$teacherScope->canManageAsClassTeacher($user, (int) $classId, $sectionId ? (int) $sectionId : null)) {
                abort(403, 'Only the assigned Class Teacher can record remarks and attendance for this class/section.');
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $allowedSecIds = null;
        }

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);

        $students = collect();
        $existingRemarks = collect();

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSecIds) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSecIds !== null) {
                        $q->whereIn('section_id', $allowedSecIds);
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
            'existingRemarks',
            'isScopedTeacher'
        ));
    }

    public function saveMarksheetRemarks(Request $request, TeacherExamScope $teacherScope)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer',
            'remarks' => 'required|array',
            'conduct' => 'nullable|array',
            'attendance' => 'nullable|array',
            'days_present' => 'nullable|array',
            'days_present.*' => 'nullable|integer|min:0',
            'total_working_days' => 'nullable|array',
            'total_working_days.*' => 'nullable|integer|min:1',
            'rank' => 'nullable|array',
            'rank.*' => 'nullable|integer|min:1',
            'result_status' => 'nullable|array',
            'result_date' => 'nullable|date',
            'principal_remarks' => 'nullable|array',
        ]);

        $schoolId = $this->schoolId();
        $examId = $validated['exam_id'];
        $exam = Exam::findOrFail($examId);
        if ($exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify remarks or attendance.');
        }
        $resultDate = $validated['result_date'] ?? null;
        $user = $request->user();
        $allowedStudentIds = null;

        if ($teacherScope->isScoped($user)) {
            $inChargeSecIds = $teacherScope->allowedInChargeSectionIds($user) ?? [];
            if (empty($inChargeSecIds)) {
                abort(403, 'Only a Class Teacher (Section In-Charge) can record report card remarks and attendance.');
            }
            $allowedStudentIds = Student::whereHas('latestEnrollment', fn ($q) => $q->whereIn('section_id', $inChargeSecIds))
                ->pluck('id')
                ->all();
        }

        foreach ($validated['remarks'] as $studentId => $teacherNotes) {
            if ($allowedStudentIds !== null && !in_array((int) $studentId, $allowedStudentIds, true)) {
                continue;
            }
            // Only what the teacher actually entered is written. This used to default a
            // missing conduct rating to "Exemplary" and a missing attendance figure to
            // 92%, storing both on the student's record and printing them on the report
            // card. A blank field now leaves whatever was there alone.
            $values = ['class_teacher_remarks' => $teacherNotes];

            $conduct = trim((string) ($validated['conduct'][$studentId] ?? ''));
            if ($conduct !== '') {
                $values['conduct'] = $conduct;
            }

            $daysPresent = $validated['days_present'][$studentId] ?? null;
            $totalDays = $validated['total_working_days'][$studentId] ?? null;
            if ($daysPresent !== null && $daysPresent !== '') {
                $values['days_present'] = (int) $daysPresent;
            }
            if ($totalDays !== null && $totalDays !== '') {
                $values['total_working_days'] = (int) $totalDays;
            }

            $attendance = $validated['attendance'][$studentId] ?? null;
            if ($attendance !== null && $attendance !== '') {
                $values['attendance_percentage'] = max(0, min(100, (float) $attendance));
            } elseif (isset($values['days_present'], $values['total_working_days']) && $values['total_working_days'] > 0) {
                $values['attendance_percentage'] = min(100, round(($values['days_present'] / $values['total_working_days']) * 100, 2));
            }

            if (array_key_exists($studentId, $validated['rank'] ?? [])) {
                $rankRaw = $validated['rank'][$studentId];
                $values['rank'] = ($rankRaw !== null && $rankRaw !== '') ? (int) $rankRaw : null;
            }

            if (array_key_exists($studentId, $validated['result_status'] ?? [])) {
                $statusRaw = trim((string) $validated['result_status'][$studentId]);
                $values['result_status'] = $statusRaw === '' ? null : $statusRaw;
            }

            if ($resultDate) {
                $values['result_date'] = $resultDate;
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

        return redirect()->back()->with('success', 'Class teacher remarks, attendance and promotion status recorded successfully!');
    }

    /**
     * Draft anonymized, data-grounded report card remarks using Gemini 3.5 Flash-Lite.
     *
     * Student names, admission numbers, emails, and phones are NEVER sent externally.
     */
    public function aiDraftRemarks(Request $request, TeacherExamScope $teacherScope)
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'class_id' => 'required|integer|exists:classes,id',
            'section_id' => 'nullable|integer',
            'student_ids' => 'required|array|min:1|max:50',
            'student_ids.*' => 'integer',
            'tone' => 'nullable|string|in:constructive,encouraging,concise',
        ]);

        $user = $request->user();
        if ($teacherScope->isScoped($user) && !$teacherScope->canManageAsClassTeacher($user, (int) $validated['class_id'], $validated['section_id'] ? (int) $validated['section_id'] : null)) {
            return response()->json([
                'success' => false,
                'message' => 'Only the assigned Class Teacher can draft remarks for this class/section.',
            ], 403);
        }

        $gemini = app(GeminiClient::class);
        if (!$gemini->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Gemini AI is not enabled yet. Configure it in Admin Panel > Settings > AI Settings.',
            ], 503);
        }

        $tracker = app(AiUsageTracker::class);
        if (!$tracker->hasRemainingQuota($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Daily AI token limit reached for your account.',
            ], 429);
        }

        $exam = Exam::findOrFail($validated['exam_id']);
        $studentIds = array_values(array_unique(array_map('intval', $validated['student_ids'])));

        $marksByStudent = ExamMark::with('schedule.subject')
            ->whereIn('student_id', $studentIds)
            ->whereHas('schedule', fn ($q) => $q->where('exam_id', $exam->id))
            ->get()
            ->groupBy('student_id');

        $existingRemarks = StudentExamRemark::where('exam_id', $exam->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $aliasMap = [];
        $anonymizedProfiles = [];
        foreach ($studentIds as $idx => $sid) {
            $alias = 'Student #' . ($idx + 1);
            $aliasMap[$alias] = $sid;

            $marks = $marksByStudent->get($sid, collect());
            $rem = $existingRemarks->get($sid);

            $scored = 0.0;
            $maxTotal = 0.0;
            $subjects = [];
            foreach ($marks as $m) {
                $max = (float) ($m->schedule?->max_marks ?? 100);
                $obt = (float) ($m->marks_obtained ?? 0);
                $scored += $obt;
                $maxTotal += $max;
                $subjects[] = [
                    'subject' => $m->schedule?->subject?->name ?? 'Subject',
                    'marks' => $m->is_absent ? 'Absent' : "{$obt}/{$max}",
                    'grade' => $m->grade,
                ];
            }

            $overallPct = $maxTotal > 0 ? round(($scored / $maxTotal) * 100, 1) : null;

            $anonymizedProfiles[] = [
                'alias' => $alias,
                'overall_percentage' => $overallPct,
                'attendance_percentage' => $rem?->attendance_percentage,
                'conduct' => $rem?->conduct,
                'subjects' => $subjects,
            ];
        }

        $tone = $validated['tone'] ?? 'constructive';
        $prompt = implode("\n", [
            "Exam: {$exam->name}",
            "Tone: {$tone}",
            'Write a concise 1-2 sentence report card remark for each anonymized student profile below.',
            'Do NOT use placeholder names like [Name] or personal pronouns assuming gender unless neutral ("Shows steady progress...", "Demonstrates strong analytical skills...").',
            'If marks/subjects are empty for a profile, base the remark strictly on recorded attendance/conduct or write a balanced general academic encouragement without inventing scores.',
            'Profiles JSON: ' . json_encode($anonymizedProfiles),
        ]);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'remarks' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'alias' => ['type' => 'STRING'],
                            'remark' => ['type' => 'STRING'],
                        ],
                        'required' => ['alias', 'remark'],
                    ],
                ],
            ],
            'required' => ['remarks'],
        ];

        $startedAt = microtime(true);
        try {
            $result = $gemini->generateJson($prompt, $schema, [
                'system_instruction' => 'You are an experienced school class teacher writing official CBSE report card remarks. Return only valid JSON.',
                'thinking_level' => 'LOW',
                'max_output_tokens' => 1500,
            ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'exams', 'ai_remark_drafter', $result['model'], $result['usage'], $latencyMs, 'success');

            $drafts = [];
            foreach ((array) ($result['data']['remarks'] ?? []) as $item) {
                $alias = trim((string) ($item['alias'] ?? ''));
                $text = trim((string) ($item['remark'] ?? ''));
                if ($text !== '' && isset($aliasMap[$alias])) {
                    $drafts[(string) $aliasMap[$alias]] = $text;
                }
            }

            return response()->json([
                'success' => true,
                'model' => $result['model'],
                'drafts' => $drafts,
                'usage' => $tracker->summaryFor($user),
            ]);
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'exams', 'ai_remark_drafter', $gemini->model(), [], $latencyMs, 'error', $e->getMessage());
            Log::warning('Exam AI remark drafter failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not draft remarks right now. Please try again.',
            ], 502);
        }
    }

    /**
     * Generates a formal Admit Card number such as IDPS/2026-27/00170.
     */
    private function formatAdmitCardNo(?School $school, ?Exam $exam, Student $student): string
    {
        $initials = collect(preg_split('/\s+/', trim((string) ($school->name ?? ''))))
            ->filter()
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->take(4)
            ->implode('');

        $prefix = $initials !== '' ? $initials : ($school?->code ?: 'SCH');
        $sessionPart = $exam?->academicSession?->name ?: date('Y');
        $serial = str_pad((string) $student->id, 5, '0', STR_PAD_LEFT);

        return "{$prefix}/{$sessionPart}/{$serial}";
    }

    /**
     * 12. Bulk Download & Print Admit Cards (Hall Tickets)
     */
    public function admitCards(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $exams = Exam::with('academicSession')->where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $examId = $request->get('exam_id') ?? ($exams->first() ? $exams->first()->id : null);
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $format = in_array($request->get('format'), ['compact', 'detailed'], true)
            ? $request->get('format')
            : 'compact';

        if ($isScopedTeacher) {
            $allowedClassIds = $teacherScope->allowedMarksheetClassIds($user);
            $classes = SchoolClass::where('school_id', $schoolId)->whereIn('id', $allowedClassIds)->orderBy('name')->get();
            $allowedSecIds = collect($teacherScope->allowedInChargeSectionIds($user, $classId ? (int) $classId : null) ?? [])
                ->merge($teacherScope->subjectAssignments($user)->when($classId, fn ($c) => $c->where('class_id', (int) $classId))->pluck('section_id')->filter())
                ->unique()->values()->all();
            $sections = $this->sectionOptions($schoolId, $classId)->whereIn('id', $allowedSecIds)->values();
            if ($classId && !in_array((int) $classId, $allowedClassIds, true)) {
                abort(403, 'You are not assigned to this class.');
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $allowedSecIds = null;
        }

        $students = collect();
        $selectedExam = $examId ? $exams->find($examId) : null;
        $schedules = collect();
        $admitCardNos = [];

        if ($classId && $examId) {
            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSecIds) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSecIds !== null && !empty($allowedSecIds)) {
                        $q->whereIn('section_id', $allowedSecIds);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])
                ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
                ->get();

            foreach ($students as $st) {
                $admitCardNos[$st->id] = $this->formatAdmitCardNo($school, $selectedExam, $st);
            }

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
            'format',
            'selectedExam',
            'students',
            'schedules',
            'admitCardNos'
        ));
    }

    public function printAdmitCard(Request $request, TeacherExamScope $teacherScope, $studentId, $examId = null)
    {
        $school = School::first();
        $schoolId = $school?->id ?? $this->schoolId();
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])->findOrFail($studentId);
        $user = $request->user();

        if ($teacherScope->isScoped($user)) {
            $stuClassId = (int) ($student->latestEnrollment?->class_id ?? 0);
            if (!in_array($stuClassId, $teacherScope->allowedMarksheetClassIds($user), true)) {
                abort(403, 'You are not assigned to this student\'s class.');
            }
        }

        // Most recent exam by date, matching the exam pickers, rather than by insertion order.
        $exam = $examId
            ? Exam::with('academicSession')->findOrFail($examId)
            : Exam::with('academicSession')->where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();

        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();
        $classId = $student->latestEnrollment ? $student->latestEnrollment->class_id : null;

        $schedules = ExamSchedule::where('exam_id', $exam ? $exam->id : null)
            ->where('class_id', $classId)
            ->with('subject')
            ->orderBy('exam_date')
            ->get();

        $format = in_array($request->get('format'), ['compact', 'detailed'], true)
            ? $request->get('format')
            : 'compact';

        $admitCardNo = $this->formatAdmitCardNo($school, $exam, $student);
        $cards = [[
            'student' => $student,
            'schedules' => $schedules,
            'admitCardNo' => $admitCardNo,
        ]];

        return view('exams.admit_card_print', compact(
            'school',
            'compliance',
            'student',
            'exam',
            'schedules',
            'format',
            'admitCardNo',
            'cards'
        ));
    }

    /**
     * Batch Printable Admit Cards for an entire Class / Section.
     */
    public function printClassAdmitCards(Request $request, TeacherExamScope $teacherScope)
    {
        $school = School::first();
        $schoolId = $school?->id ?? $this->schoolId();
        $user = $request->user();

        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $examId = $request->get('exam_id');
        $format = in_array($request->get('format'), ['compact', 'detailed'], true)
            ? $request->get('format')
            : 'compact';

        if ($teacherScope->isScoped($user)) {
            if (!$classId || !in_array((int) $classId, $teacherScope->allowedMarksheetClassIds($user), true)) {
                abort(403, 'You are not assigned to this class.');
            }
        }

        $exam = $examId
            ? Exam::with('academicSession')->find($examId)
            : Exam::with('academicSession')->where('school_id', $schoolId)->orderBy('start_date', 'desc')->first();

        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();

        $students = Student::where('school_id', $schoolId)
            ->when($classId, function ($q) use ($classId, $sectionId) {
                $q->whereHas('latestEnrollment', function ($eq) use ($classId, $sectionId) {
                    $eq->where('class_id', $classId);
                    if ($sectionId) {
                        $eq->where('section_id', $sectionId);
                    }
                });
            })
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])
            ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
            ->get();

        $schedules = $exam && $classId
            ? ExamSchedule::where('exam_id', $exam->id)
                ->where('class_id', $classId)
                ->with('subject')
                ->orderBy('exam_date')
                ->get()
            : collect();

        $cards = $students->map(fn ($st) => [
            'student' => $st,
            'schedules' => $schedules,
            'admitCardNo' => $this->formatAdmitCardNo($school, $exam, $st),
        ])->all();

        $student = $students->first();
        $admitCardNo = $cards[0]['admitCardNo'] ?? null;

        return view('exams.admit_card_print', compact(
            'school',
            'compliance',
            'student',
            'exam',
            'schedules',
            'format',
            'admitCardNo',
            'cards'
        ));
    }

    /**
     * Computes subject rows, grand total, percentage, grade, and pass/fail result from preloaded marks.
     */
    private function summarizeStudentTermMarks($t1Marks, $t2Marks, $grades, float $t1Weight = 50.0, float $t2Weight = 50.0): array
    {
        $t1BySub = $t1Marks->filter(fn ($m) => $m->schedule && $m->schedule->subject_id)
            ->keyBy(fn ($m) => $m->schedule->subject_id);
        $t2BySub = $t2Marks->filter(fn ($m) => $m->schedule && $m->schedule->subject_id)
            ->keyBy(fn ($m) => $m->schedule->subject_id);

        $subjectIds = $t1BySub->keys()->merge($t2BySub->keys())->unique()->values();
        $subjectRows = collect();
        $allMarks = collect();

        $extractTerm = function (?ExamMark $m) {
            if (!$m) {
                return null;
            }
            if ($m->is_absent) {
                return [
                    'periodic' => null,
                    'notebook' => null,
                    'sea' => null,
                    'written' => 'AB',
                    'total' => 'AB',
                    'numeric_total' => 0.0,
                    'is_absent' => true,
                    'max' => (float) ($m->schedule->max_marks ?? 100),
                ];
            }
            $hasComp = $m->periodic_marks !== null
                || $m->notebook_marks !== null
                || $m->sea_marks !== null
                || $m->written_marks !== null;

            return [
                'periodic' => $hasComp ? $m->periodic_marks : null,
                'notebook' => $hasComp ? $m->notebook_marks : null,
                'sea' => $hasComp ? $m->sea_marks : null,
                'written' => $hasComp ? $m->written_marks : (float) $m->marks_obtained,
                'total' => (float) $m->marks_obtained,
                'numeric_total' => (float) $m->marks_obtained,
                'is_absent' => false,
                'max' => (float) ($m->schedule->max_marks ?? 100),
            ];
        };

        foreach ($subjectIds as $subId) {
            $m1 = $t1BySub->get($subId);
            $m2 = $t2BySub->get($subId);
            if ($m1) {
                $allMarks->push($m1);
            }
            if ($m2) {
                $allMarks->push($m2);
            }

            $subject = $m1?->schedule?->subject ?? $m2?->schedule?->subject;
            $t1Data = $extractTerm($m1);
            $t2Data = $extractTerm($m2);

            if ($t1Data && $t2Data) {
                $overallMax = 100.0;
                $p1 = $t1Data['max'] > 0 ? ($t1Data['numeric_total'] / $t1Data['max']) * 100 : 0.0;
                $p2 = $t2Data['max'] > 0 ? ($t2Data['numeric_total'] / $t2Data['max']) * 100 : 0.0;
                $grandTotal = round(($p1 * ($t1Weight / 100.0)) + ($p2 * ($t2Weight / 100.0)), 2);
                $subjectPct = $grandTotal;
                $subjectGrade = ($t1Data['is_absent'] && $t2Data['is_absent'])
                    ? 'AB'
                    : $this->matchGrade($subjectPct, $grades);
            } else {
                $only = $t1Data ?? $t2Data;
                $overallMax = $only['max'];
                $grandTotal = $only['numeric_total'];
                $subjectPct = $overallMax > 0 ? ($grandTotal / $overallMax) * 100 : 0.0;
                $subjectGrade = $only['is_absent']
                    ? 'AB'
                    : $this->matchGrade($subjectPct, $grades);
            }

            $subjectRows->push([
                'subject' => $subject?->name ?? 'Subject',
                't1' => $t1Data,
                't2' => $t2Data,
                'grand_total' => $grandTotal,
                'overall_max' => $overallMax,
                'grade' => $subjectGrade,
                'remarks' => $m2?->remarks ?? $m1?->remarks ?? null,
            ]);
        }

        $totalScored = round($subjectRows->sum('grand_total'), 2);
        $totalMax = round($subjectRows->sum('overall_max'), 2);
        $percentage = $totalMax > 0 ? round(($totalScored / $totalMax) * 100, 2) : null;
        $overallGrade = $this->matchGrade($percentage, $grades);

        $overallResult = null;
        if ($allMarks->isNotEmpty()) {
            $notCleared = $allMarks->filter(function ($m) {
                $passMark = (float) ($m->schedule->pass_marks ?? 0);

                return $m->is_absent || (float) $m->marks_obtained < $passMark;
            });
            $overallResult = $notCleared->isEmpty() ? 'PASSED' : 'NOT PASSED';
        }

        return compact('subjectRows', 'allMarks', 'totalScored', 'totalMax', 'percentage', 'overallGrade', 'overallResult');
    }

    /**
     * 13. Consolidated Class Tabulation Sheet (Fill Mode + Print Register / Export)
     */
    private function buildBroadsheetData(Request $request, TeacherExamScope $teacherScope): array
    {
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $exams = Exam::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');
        $mode = $request->get('mode', 'single');
        $viewMode = $mode === 'combined'
            ? 'register'
            : ($request->get('view_mode') === 'register' ? 'register' : 'fill');
        $examId = $request->get('exam_id') ?? ($exams->first()?->id);
        $term1ExamId = $request->get('term1_exam_id') ?? ($exams->firstWhere('term', 'Term 1')?->id);
        $term2ExamId = $request->get('term2_exam_id') ?? ($exams->firstWhere('term', 'Term 2')?->id);

        if ($isScopedTeacher) {
            $allowedClassIds = $teacherScope->allowedMarksheetClassIds($user);
            $classes = SchoolClass::where('school_id', $schoolId)->whereIn('id', $allowedClassIds)->orderBy('name')->get();
            if ($classId && !in_array((int) $classId, $allowedClassIds, true)) {
                abort(403, 'You are not assigned to this class.');
            }

            $allAssignments = $teacherScope->subjectAssignments($user);
            $scopedAssignments = $classId ? $allAssignments->where('class_id', (int) $classId) : $allAssignments;
            $hasAllSectionGrant = $classId
                ? $scopedAssignments->contains(fn ($r) => $r->section_id === null)
                : false;

            $allSectionsForClass = $this->sectionOptions($schoolId, $classId);
            if ($hasAllSectionGrant) {
                $allowedSecIds = null;
                $sections = $allSectionsForClass;
            } else {
                $allClassIdsForUnscoped = $allAssignments->filter(fn ($r) => $r->section_id === null)->pluck('class_id')->all();
                $explicitSectionIds = collect($teacherScope->allowedInChargeSectionIds($user, $classId ? (int) $classId : null) ?? [])
                    ->merge($scopedAssignments->pluck('section_id')->filter())
                    ->unique()->map(fn ($id) => (int) $id)->values()->all();

                $sections = $allSectionsForClass->filter(
                    fn ($sec) => in_array((int) $sec->id, $explicitSectionIds, true)
                        || (!$classId && in_array((int) $sec->class_id, $allClassIdsForUnscoped, true))
                )->values();

                $allowedSecIds = $explicitSectionIds;
            }
        } else {
            $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
            $sections = $this->sectionOptions($schoolId, $classId);
            $allowedSecIds = null;
        }

        $subjects = collect();
        $rows = collect();
        $scheduleColumns = collect();
        $subjectStats = collect();
        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $primaryExam = null;
        $isLocked = false;
        $selectedClassObj = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $selectedSectionObj = $sectionId ? $sections->firstWhere('id', (int) $sectionId) : null;
        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();
        $editableColumnCount = 0;
        $rankScopeLabel = $sectionId ? 'Section Rank' : 'Class Rank';

        if ($classId) {
            $baseExam = $examId ? Exam::find($examId) : null;
            [$term1Exam, $term2Exam, $primaryExam] = $this->resolveTermExams(
                $baseExam,
                $mode === 'combined' && $term1ExamId ? (int) $term1ExamId : null,
                $mode === 'combined' && $term2ExamId ? (int) $term2ExamId : null,
                $mode === 'single'
            );
            $isLocked = (bool) ($primaryExam?->is_locked);

            $students = Student::where('school_id', $schoolId)
                ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId, $allowedSecIds) {
                    $q->where('class_id', $classId);
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    }
                    if ($allowedSecIds !== null && !empty($allowedSecIds)) {
                        $q->whereIn('section_id', $allowedSecIds);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
                ->orderByRaw('CAST(roll_no AS INTEGER), first_name')
                ->get();

            $studentIds = $students->pluck('id')->all();
            $coAreas = collect();
            $discAreas = collect();

            $schedules = ($mode === 'single' && $primaryExam)
                ? ExamSchedule::with('subject')
                    ->where('exam_id', $primaryExam->id)
                    ->where('class_id', $classId)
                    ->orderBy('exam_date')
                    ->orderBy('id')
                    ->get()
                : collect();

            $t1MarksByStudent = ($term1Exam && !empty($studentIds))
                ? ExamMark::with('schedule.subject')
                    ->whereIn('student_id', $studentIds)
                    ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term1Exam->id))
                    ->get()
                    ->groupBy('student_id')
                : collect();

            $t2MarksByStudent = ($term2Exam && !empty($studentIds))
                ? ExamMark::with('schedule.subject')
                    ->whereIn('student_id', $studentIds)
                    ->whereHas('schedule', fn ($q) => $q->where('exam_id', $term2Exam->id))
                    ->get()
                    ->groupBy('student_id')
                : collect();

            $existingMarksGrid = ($mode === 'single' && $primaryExam)
                ? ($primaryExam->term === 'Term 2' ? $t2MarksByStudent : $t1MarksByStudent)
                    ->flatten(1)
                    ->filter(fn ($m) => $schedules->contains('id', $m->exam_schedule_id))
                    ->keyBy(fn ($m) => $m->student_id . '_' . $m->exam_schedule_id)
                : collect();

            $electiveStudentMap = ($primaryExam && $schedules->contains(fn ($s) => $s->subject?->is_elective))
                ? StudentElective::where('class_id', $classId)
                    ->where('session_id', $primaryExam->session_id)
                    ->get()
                    ->groupBy('subject_id')
                    ->map(fn ($items) => $items->pluck('student_id')->map(fn ($id) => (int) $id)->all())
                : collect();

            foreach ($schedules as $sched) {
                $canEditAny = !$isLocked && (
                    !$isScopedTeacher
                    || $teacherScope->canTeach($user, (int) $classId, (int) $sched->subject_id, $sectionId ? (int) $sectionId : null)
                );
                if ($canEditAny) {
                    $editableColumnCount++;
                }

                $scheduleColumns->push([
                    'schedule' => $sched,
                    'schedule_id' => (int) $sched->id,
                    'subject_id' => (int) $sched->subject_id,
                    'subject_name' => $sched->subject?->name ?? 'Subject',
                    'is_elective' => (bool) ($sched->subject?->is_elective),
                    'has_components' => $sched->hasComponentScheme(),
                    'comp_max' => $sched->componentMaxes(),
                    'max_marks' => (float) ($sched->max_marks ?: 100),
                    'pass_marks' => (float) ($sched->pass_marks ?? 33),
                    'can_edit_any' => $canEditAny,
                ]);
            }

            $subjectNames = $scheduleColumns->pluck('subject_name');
            [$t1Weight, $t2Weight] = $this->resolveTermWeightages($school, $request);
            $summariesByStudent = [];
            $cohortTotals = [];
            foreach ($students as $st) {
                $summary = $this->summarizeStudentTermMarks(
                    $t1MarksByStudent->get($st->id) ?? collect(),
                    $t2MarksByStudent->get($st->id) ?? collect(),
                    $grades,
                    $t1Weight,
                    $t2Weight
                );
                $summariesByStudent[$st->id] = $summary;
                if ($summary['totalMax'] > 0) {
                    $cohortTotals[$st->id] = $summary['totalScored'];
                }
                foreach ($summary['subjectRows'] as $sr) {
                    $subjectNames->push($sr['subject']);
                }
            }
            $subjects = $subjectNames->unique()->values();

            // Rank computed on the displayed cohort so live JS and reloaded sheet always match 100%
            arsort($cohortTotals, SORT_NUMERIC);
            $rankMap = [];
            $position = 0;
            $lastScore = null;
            $currentRank = 0;
            foreach ($cohortTotals as $sid => $score) {
                $position++;
                if ($lastScore === null || abs($score - $lastScore) > 0.0001) {
                    $currentRank = $position;
                    $lastScore = $score;
                }
                $rankMap[$sid] = $currentRank;
            }

            // Initialize per-subject aggregates
            $statsAccumulator = [];
            foreach ($subjects as $subName) {
                $schedCol = $scheduleColumns->firstWhere('subject_name', $subName);
                $statsAccumulator[$subName] = [
                    'subject' => $subName,
                    'eligible' => 0,
                    'entered' => 0,
                    'absent' => 0,
                    'passed' => 0,
                    'failed' => 0,
                    'scores' => [],
                    'pass_marks' => $schedCol['pass_marks'] ?? 33.0,
                ];
            }

            foreach ($students as $st) {
                $summary = $summariesByStudent[$st->id];
                $bySub = $summary['subjectRows']->keyBy('subject');
                $stSectionId = $st->latestEnrollment?->section_id ? (int) $st->latestEnrollment->section_id : null;

                $cellMap = [];
                foreach ($scheduleColumns as $col) {
                    $schedId = $col['schedule_id'];
                    $subId = $col['subject_id'];
                    $optedIds = $electiveStudentMap->get($subId, []);
                    $isEligible = !$col['is_elective'] || in_array((int) $st->id, $optedIds, true);
                    $canEditCell = $isEligible && !$isLocked && (
                        !$isScopedTeacher
                        || $teacherScope->canTeach($user, (int) $classId, $subId, $stSectionId)
                    );
                    $markObj = $existingMarksGrid->get($st->id . '_' . $schedId);

                    if ($isEligible) {
                        $statsAccumulator[$col['subject_name']]['eligible']++;
                        if ($markObj) {
                            $statsAccumulator[$col['subject_name']]['entered']++;
                            if ($markObj->is_absent) {
                                $statsAccumulator[$col['subject_name']]['absent']++;
                                $statsAccumulator[$col['subject_name']]['failed']++;
                            } else {
                                $val = (float) $markObj->marks_obtained;
                                $statsAccumulator[$col['subject_name']]['scores'][] = $val;
                                if ($val >= $col['pass_marks']) {
                                    $statsAccumulator[$col['subject_name']]['passed']++;
                                } else {
                                    $statsAccumulator[$col['subject_name']]['failed']++;
                                }
                            }
                        }
                    }

                    $cellMap[$schedId] = [
                        'eligible' => $isEligible,
                        'editable' => $canEditCell,
                        'mark' => $markObj,
                    ];
                }

                if ($mode === 'combined') {
                    foreach ($summary['subjectRows'] as $sr) {
                        $subName = $sr['subject'];
                        if (!isset($statsAccumulator[$subName])) {
                            continue;
                        }
                        $statsAccumulator[$subName]['eligible']++;
                        $statsAccumulator[$subName]['entered']++;
                        if ($sr['grade'] === 'AB') {
                            $statsAccumulator[$subName]['absent']++;
                            $statsAccumulator[$subName]['failed']++;
                        } else {
                            $val = (float) $sr['grand_total'];
                            $statsAccumulator[$subName]['scores'][] = $val;
                            if ($val >= 33) {
                                $statsAccumulator[$subName]['passed']++;
                            } else {
                                $statsAccumulator[$subName]['failed']++;
                            }
                        }
                    }
                }

                $rows->push([
                    'student' => $st,
                    'by_subject' => $bySub,
                    'cells' => $cellMap,
                    'total_scored' => $summary['totalScored'],
                    'total_max' => $summary['totalMax'],
                    'percentage' => $summary['percentage'],
                    'grade' => $summary['overallGrade'],
                    'rank' => $rankMap[$st->id] ?? null,
                    'result' => $summary['overallResult'],
                ]);
            }

            foreach ($statsAccumulator as $subName => $acc) {
                $appeared = $acc['entered'] - $acc['absent'];
                $scores = $acc['scores'];
                $subjectStats->put($subName, [
                    'subject' => $subName,
                    'eligible' => $acc['eligible'],
                    'entered' => $acc['entered'],
                    'pending' => max(0, $acc['eligible'] - $acc['entered']),
                    'absent' => $acc['absent'],
                    'appeared' => $appeared,
                    'passed' => $acc['passed'],
                    'failed' => $acc['failed'],
                    'highest' => !empty($scores) ? round(max($scores), 2) : null,
                    'average' => !empty($scores) ? round(array_sum($scores) / count($scores), 2) : null,
                ]);
            }
        }

        $gradesPayload = $grades->map(fn ($g) => [
            'name' => $g->name,
            'min' => (float) $g->min_percentage,
            'max' => (float) $g->max_percentage,
        ])->values();

        $appearedCount = $rows->filter(fn ($r) => $r['result'] !== null)->count();
        $passedCount = $rows->filter(fn ($r) => $r['result'] === 'PASSED')->count();
        $statsSummary = [
            'students' => $rows->count(),
            'appeared' => $appearedCount,
            'passed' => $passedCount,
            'pass_rate' => $appearedCount > 0 ? round(($passedCount / $appearedCount) * 100, 1) : null,
            'highest_pct' => $rows->pluck('percentage')->filter(fn ($p) => $p !== null)->max(),
        ];

        return compact(
            'school',
            'compliance',
            'exams',
            'classes',
            'sections',
            'mode',
            'viewMode',
            'classId',
            'sectionId',
            'examId',
            'term1ExamId',
            'term2ExamId',
            'primaryExam',
            'selectedClassObj',
            'selectedSectionObj',
            'isLocked',
            'isScopedTeacher',
            'editableColumnCount',
            'rankScopeLabel',
            'scheduleColumns',
            'subjects',
            'subjectStats',
            'rows',
            'gradesPayload',
            'statsSummary'
        );
    }

    public function broadsheet(Request $request, TeacherExamScope $teacherScope)
    {
        return view('exams.broadsheet', $this->buildBroadsheetData($request, $teacherScope));
    }

    public function saveTabulation(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = $this->schoolId();
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'class_id' => ['required', 'integer', Rule::exists((new SchoolClass())->getTable(), 'id')],
            'section_id' => 'nullable|integer',
            'entries' => 'nullable|array',
        ]);

        $exam = Exam::where('school_id', $schoolId)->findOrFail((int) $validated['exam_id']);
        if ($exam->is_locked) {
            return redirect()->back()->with('error', 'This examination is locked. Unlock it first to modify marks.');
        }

        $classId = (int) $validated['class_id'];
        $sectionId = !empty($validated['section_id']) ? (int) $validated['section_id'] : null;
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        if ($isScopedTeacher && !in_array($classId, $teacherScope->allowedMarksheetClassIds($user), true)) {
            abort(403, 'You are not assigned to enter marks for this class.');
        }

        $schedules = ExamSchedule::with('subject')
            ->where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->get()
            ->keyBy('id');

        $students = Student::where('school_id', $schoolId)
            ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                $q->where('class_id', $classId);
                if ($sectionId) {
                    $q->where('section_id', $sectionId);
                }
            })
            ->with('latestEnrollment')
            ->get()
            ->keyBy('id');

        $electivesBySubject = StudentElective::where('class_id', $classId)
            ->where('session_id', $exam->session_id)
            ->get()
            ->groupBy('subject_id')
            ->map(fn ($items) => $items->pluck('student_id')->map(fn ($id) => (int) $id)->all());

        $grades = Grade::where('school_id', $schoolId)->orderBy('min_percentage', 'desc')->get();
        $entries = $validated['entries'] ?? [];

        $errors = [];
        $operations = [];
        $deletes = [];
        $touchedSchedules = [];

        foreach ($entries as $studentIdRaw => $scheduleEntries) {
            $studentId = (int) $studentIdRaw;
            $student = $students->get($studentId);
            if (!$student || !is_array($scheduleEntries)) {
                continue;
            }
            $stSectionId = $student->latestEnrollment?->section_id ? (int) $student->latestEnrollment->section_id : null;

            foreach ($scheduleEntries as $scheduleIdRaw => $cell) {
                $scheduleId = (int) $scheduleIdRaw;
                $schedule = $schedules->get($scheduleId);
                if (!$schedule || !is_array($cell)) {
                    continue;
                }

                $shouldClear = !empty($cell['clear']);
                $isAbsent = !empty($cell['absent']);
                $hasComp = $schedule->hasComponentScheme();
                $pRaw = $cell['periodic'] ?? null;
                $nbRaw = $cell['notebook'] ?? null;
                $seaRaw = $cell['sea'] ?? null;
                $wRaw = $cell['written'] ?? null;
                $directRaw = $cell['marks'] ?? null;

                $hasSubmittedValue = $isAbsent
                    || ($pRaw !== null && $pRaw !== '')
                    || ($nbRaw !== null && $nbRaw !== '')
                    || ($seaRaw !== null && $seaRaw !== '')
                    || ($wRaw !== null && $wRaw !== '')
                    || ($directRaw !== null && $directRaw !== '');

                if (!$shouldClear && !$hasSubmittedValue) {
                    continue;
                }

                // Strict subject-teacher scoping: teachers may only modify marks for subjects/sections they teach.
                if ($isScopedTeacher && !$teacherScope->canTeach($user, $classId, (int) $schedule->subject_id, $stSectionId)) {
                    abort(403, 'You are not assigned to enter marks for ' . ($schedule->subject?->name ?? 'this subject') . '.');
                }

                // Skip students who did not opt for an elective subject.
                if ($schedule->subject && $schedule->subject->is_elective) {
                    $opted = $electivesBySubject->get((int) $schedule->subject_id, []);
                    if (!in_array($studentId, $opted, true)) {
                        continue;
                    }
                }

                if ($shouldClear && !$hasSubmittedValue) {
                    $deletes[] = ['schedule_id' => $scheduleId, 'student_id' => $studentId];
                    $touchedSchedules[$scheduleId] = true;
                    continue;
                }

                $maxMarks = $schedule->max_marks > 0 ? (float) $schedule->max_marks : 100.0;
                $compMax = $schedule->componentMaxes();
                $label = $student->full_name . ' (' . ($schedule->subject?->name ?? 'Subject') . ')';

                if (!$isAbsent) {
                    $fieldsToCheck = $hasComp
                        ? [
                            ['label' => 'Periodic', 'val' => $pRaw, 'max' => $compMax['periodic']],
                            ['label' => 'Note Book', 'val' => $nbRaw, 'max' => $compMax['notebook']],
                            ['label' => 'SEA', 'val' => $seaRaw, 'max' => $compMax['sea']],
                            ['label' => 'Exam', 'val' => $wRaw, 'max' => $compMax['written']],
                        ]
                        : [
                            ['label' => 'Marks', 'val' => $directRaw, 'max' => $maxMarks],
                        ];

                    foreach ($fieldsToCheck as $f) {
                        if ($f['val'] === null || $f['val'] === '') {
                            continue;
                        }
                        if (!is_numeric($f['val'])) {
                            $errors["entries.{$studentId}.{$scheduleId}"] = "{$label}: {$f['label']} must be numeric.";
                        } elseif ((float) $f['val'] < 0) {
                            $errors["entries.{$studentId}.{$scheduleId}"] = "{$label}: {$f['label']} cannot be negative.";
                        } elseif ((float) $f['val'] > $f['max']) {
                            $errors["entries.{$studentId}.{$scheduleId}"] = "{$label}: {$f['label']} cannot exceed {$f['max']}.";
                        }
                    }
                }

                $operations[] = [
                    'schedule' => $schedule,
                    'student_id' => $studentId,
                    'input' => [
                        'absent' => $isAbsent,
                        'has_components' => $hasComp,
                        'periodic' => $pRaw,
                        'notebook' => $nbRaw,
                        'sea' => $seaRaw,
                        'written' => $wRaw,
                        'marks' => $directRaw,
                    ],
                ];
                $touchedSchedules[$scheduleId] = true;
            }
        }

        if (!empty($errors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        $saved = 0;
        $cleared = 0;
        DB::transaction(function () use ($operations, $deletes, $grades, &$saved, &$cleared) {
            foreach ($deletes as $del) {
                $cleared += ExamMark::where('exam_schedule_id', $del['schedule_id'])
                    ->where('student_id', $del['student_id'])
                    ->delete();
            }
            foreach ($operations as $op) {
                if ($this->persistExamMarkRecord($op['schedule'], $op['student_id'], $op['input'], $grades, null, false)) {
                    $saved++;
                }
            }
        });

        $parts = [];
        if ($saved > 0) {
            $parts[] = "{$saved} entry/entries saved";
        }
        if ($cleared > 0) {
            $parts[] = "{$cleared} cleared";
        }
        $summaryMsg = !empty($parts)
            ? 'Tabulation updated: ' . implode(', ', $parts) . ' across ' . count($touchedSchedules) . ' subject(s).'
            : 'Tabulation saved with no changes.';

        return redirect()->route('exams.tabulation', array_filter([
            'exam_id' => $exam->id,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'mode' => 'single',
            'view_mode' => 'fill',
        ]))->with('success', $summaryMsg);
    }

    public function exportBroadsheetCsv(Request $request, TeacherExamScope $teacherScope)
    {
        $data = $this->buildBroadsheetData($request, $teacherScope);
        $mode = $data['mode'];
        $scheduleColumns = $data['scheduleColumns'];
        $subjects = $data['subjects'];
        $rows = $data['rows'];
        $rankLabel = $data['rankScopeLabel'];

        return response()->streamDownload(function () use ($mode, $scheduleColumns, $subjects, $rows, $rankLabel) {
            $out = fopen('php://output', 'w');

            $hasComponentSubjects = $mode === 'single' && $scheduleColumns->contains(fn ($c) => $c['has_components']);
            $header = ['Roll No', 'Admission No', 'Student Name'];

            if ($mode === 'single' && $scheduleColumns->isNotEmpty()) {
                foreach ($scheduleColumns as $col) {
                    $sub = $col['subject_name'];
                    if ($hasComponentSubjects && $col['has_components']) {
                        $cm = $col['comp_max'];
                        $header[] = "{$sub} - PT ({$cm['periodic']})";
                        $header[] = "{$sub} - NB ({$cm['notebook']})";
                        $header[] = "{$sub} - SEA ({$cm['sea']})";
                        $header[] = "{$sub} - Exam ({$cm['written']})";
                        $header[] = "{$sub} - Total ({$col['max_marks']})";
                    } else {
                        $header[] = "{$sub} ({$col['max_marks']})";
                    }
                }
            } else {
                foreach ($subjects as $subName) {
                    $header[] = $subName;
                }
            }

            $header = array_merge($header, ['Total', 'Max', 'Percentage', 'Grade', $rankLabel, 'Result']);
            fputcsv($out, $header);

            foreach ($rows as $r) {
                $line = [$r['student']->roll_number ?? '', $r['student']->admission_number, $r['student']->full_name];

                if ($mode === 'single' && $scheduleColumns->isNotEmpty()) {
                    foreach ($scheduleColumns as $col) {
                        $cell = $r['cells'][$col['schedule_id']] ?? ['eligible' => true, 'mark' => null];
                        $m = $cell['mark'];
                        if (!$cell['eligible']) {
                            if ($hasComponentSubjects && $col['has_components']) {
                                array_push($line, 'N/A', 'N/A', 'N/A', 'N/A', 'N/A');
                            } else {
                                $line[] = 'N/A';
                            }
                        } elseif (!$m) {
                            if ($hasComponentSubjects && $col['has_components']) {
                                array_push($line, '', '', '', '', '');
                            } else {
                                $line[] = '';
                            }
                        } elseif ($m->is_absent) {
                            if ($hasComponentSubjects && $col['has_components']) {
                                array_push($line, 'AB', 'AB', 'AB', 'AB', 'AB');
                            } else {
                                $line[] = 'AB';
                            }
                        } else {
                            if ($hasComponentSubjects && $col['has_components']) {
                                $line[] = $m->periodic_marks !== null ? (float) $m->periodic_marks : '';
                                $line[] = $m->notebook_marks !== null ? (float) $m->notebook_marks : '';
                                $line[] = $m->sea_marks !== null ? (float) $m->sea_marks : '';
                                $line[] = $m->written_marks !== null ? (float) $m->written_marks : '';
                                $line[] = (float) $m->marks_obtained;
                            } else {
                                $line[] = (float) $m->marks_obtained;
                            }
                        }
                    }
                } else {
                    foreach ($subjects as $subName) {
                        $sr = $r['by_subject']->get($subName);
                        if (!$sr) {
                            $line[] = '';
                        } else {
                            $line[] = $sr['grade'] === 'AB' ? 'AB' : $sr['grand_total'];
                        }
                    }
                }

                $line[] = $r['total_scored'];
                $line[] = $r['total_max'];
                $line[] = $r['percentage'] ?? '';
                $line[] = $r['grade'] ?? '';
                $line[] = $r['rank'] ?? '';
                $line[] = $r['result'] ?? '';
                fputcsv($out, $line);
            }

            fclose($out);
        }, 'class_tabulation_sheet.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * 14. Report Card Branding & Settings (Website, Logo, Principal Signature, School Stamp)
     */
    public function settings(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $school = School::find($this->schoolId()) ?? School::first();

        return view('exams.settings', compact('school'));
    }

    public function saveSettings(Request $request, TeacherExamScope $teacherScope)
    {
        $this->ensureAdminExamSetup($request, $teacherScope);
        $school = School::find($this->schoolId()) ?? School::firstOrFail();

        $validated = $request->validate([
            'website' => 'nullable|string|max:191',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'address' => 'nullable|string|max:500',
            'report_term1_weightage' => 'nullable|numeric|min:0|max:100',
            'report_term2_weightage' => 'nullable|numeric|min:0|max:100',
            'logo_file' => 'nullable|image|max:2048',
            'principal_signature_file' => 'nullable|image|max:2048',
            'school_stamp_file' => 'nullable|image|max:2048',
        ]);

        $t1w = $request->filled('report_term1_weightage')
            ? (float) $validated['report_term1_weightage']
            : (float) ($school->report_term1_weightage ?? 50);
        $t2w = $request->filled('report_term2_weightage')
            ? (float) $validated['report_term2_weightage']
            : (float) ($school->report_term2_weightage ?? 50);

        if (abs(($t1w + $t2w) - 100.0) > 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'report_term1_weightage' => 'Term 1 Weightage + Term 2 Weightage must equal 100%.',
            ]);
        }

        $updates = [
            'website' => $validated['website'] ?? $school->website,
            'phone' => $validated['phone'] ?? $school->phone,
            'email' => $validated['email'] ?? $school->email,
            'address' => $validated['address'] ?? $school->address,
            'report_term1_weightage' => round($t1w, 2),
            'report_term2_weightage' => round($t2w, 2),
        ];

        $savePublicAsset = function (string $field, string $folder) use ($request) {
            if (!$request->hasFile($field)) {
                return null;
            }
            $file = $request->file($field);
            $dir = public_path('uploads/school');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = $folder . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);

            return 'uploads/school/' . $name;
        };

        if ($path = $savePublicAsset('logo_file', 'logo')) {
            $updates['logo'] = $path;
        }
        if ($path = $savePublicAsset('principal_signature_file', 'principal_sign')) {
            $updates['principal_signature_path'] = $path;
        }
        if ($path = $savePublicAsset('school_stamp_file', 'school_stamp')) {
            $updates['school_stamp_path'] = $path;
        }

        $school->update($updates);

        return redirect()->back()->with('success', 'Report card school branding and signatory assets updated successfully!');
    }
}
