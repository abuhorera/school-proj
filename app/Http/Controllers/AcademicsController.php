<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentElective;
use App\Models\Staff;
use App\Services\AcademicsMetrics;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AcademicsController extends Controller
{
    /**
     * 1. Academic Dashboard
     */
    public function index(Request $request, AcademicsMetrics $metrics)
    {
        return $this->dashboard($request, $metrics);
    }

    /**
     * Every figure comes from AcademicsMetrics, which scopes enrolment to one session.
     * The queries that used to live here counted enrolments across all five sessions in
     * this database, so each class showed its all-time intake as this year's roster.
     *
     * A ?session_id in the query string views an earlier year; without one the current
     * session is used.
     */
    public function dashboard(Request $request, AcademicsMetrics $metrics)
    {
        $school = School::first();
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();

        $requestedSession = $request->query('session_id');
        if ($requestedSession !== null && $sessions->contains('id', (int) $requestedSession)) {
            $metrics->forSession((int) $requestedSession);
        }

        $viewedSession = $metrics->session();
        $currentSession = $sessions->firstWhere('is_current', true) ?? $viewedSession;

        return view('academics.dashboard', [
            'school' => $school,
            'sessions' => $sessions,
            'currentSession' => $currentSession,
            'viewedSession' => $viewedSession,
            'isCurrentSessionView' => $viewedSession && $currentSession
                && $viewedSession->id === $currentSession->id,

            'totalClasses' => $metrics->totalClasses(),
            'totalSections' => $metrics->totalSections(),
            'totalSubjects' => $metrics->totalSubjects(),
            'totalStudents' => $metrics->totalStudents(),
            'totalPeriods' => $metrics->totalPeriods(),
            'totalBreaks' => $metrics->totalBreaks(),
            'totalTimetableEntries' => $metrics->totalTimetableEntries(),
            'totalStaff' => $metrics->totalStaff(),
            'teachingStaffCount' => $metrics->teachingStaffCount(),

            'classes' => $metrics->classBreakdown(),
            'teacherWorkload' => $metrics->teacherWorkload(),
            'todayName' => $metrics->todayName(),
            'todayTimetable' => $metrics->todaySchedule(),
            'setupGaps' => $metrics->setupGaps(),
        ]);
    }

    /**
     * 2. Academic Sessions
     */
    public function sessions(Request $request)
    {
        $school = School::first();
        $sessions = AcademicSession::withCount('students')->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $currentSession = $sessions->firstWhere('is_current', 1);

        return view('academics.sessions', compact('school', 'sessions', 'currentSession'));
    }

    public function storeSession(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $school = School::first();

        $session = AcademicSession::create([
            'school_id' => $school ? $school->id : 1,
            'name' => $request->name,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_current' => 0,
        ]);

        // makeCurrent() clears the flag on the others, so only one session is ever current.
        if ($request->boolean('is_current')) {
            $session->makeCurrent();
        }

        return redirect()->route('academics.sessions')->with('success', "Academic Session '{$request->name}' created successfully.");
    }

    public function setCurrentSession($id)
    {
        $session = AcademicSession::findOrFail($id)->makeCurrent();

        return redirect()->back()->with('success', "Active academic session switched to '{$session->name}'.");
    }

    /**
     * 3. Classes Management
     */
    public function classes(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with(['coordinator', 'sections'])
            ->withCount(['sections', 'students'])
            ->orderBy('numeric_level')
            ->get();
        $staff = DB::table('staff')->orderBy('first_name')->get();

        return view('academics.classes', compact('school', 'classes', 'staff'));
    }

    public function storeClass(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'numeric_level' => 'nullable|integer',
            'coordinator_id' => 'nullable|integer',
        ]);

        $school = School::first();
        $schoolClass = SchoolClass::create([
            'school_id' => $school ? $school->id : 1,
            'name' => $request->name,
            'numeric_level' => $request->numeric_level ?? (SchoolClass::max('numeric_level') + 1),
            'coordinator_id' => $request->coordinator_id,
        ]);

        // Auto create Section A
        Section::create([
            'class_id' => $schoolClass->id,
            'name' => 'A',
            'capacity' => 40,
        ]);

        return redirect()->route('academics.classes')->with('success', "Class '{$schoolClass->name}' created successfully with Section A.");
    }

    public function deleteClass($id)
    {
        $cls = SchoolClass::findOrFail($id);
        $name = $cls->name;
        Section::where('class_id', $cls->id)->delete();
        ClassSubject::where('class_id', $cls->id)->delete();
        Timetable::where('class_id', $cls->id)->delete();
        $cls->delete();

        return redirect()->route('academics.classes')->with('success', "Class '{$name}' and its related sections deleted successfully.");
    }

    /**
     * 4. Sections Management
     */
    public function sections(Request $request)
    {
        $school = School::first();
        $classId = $request->query('class_id');

        $classes = SchoolClass::orderBy('numeric_level')->get();
        $staff = DB::table('staff')->orderBy('first_name')->get();

        $sectionsQuery = Section::with(['schoolClass', 'inChargeTeacher'])->withCount('students');
        if ($classId) {
            $sectionsQuery->where('class_id', $classId);
        }
        $sections = $sectionsQuery->get();

        return view('academics.sections', compact('school', 'sections', 'classes', 'staff', 'classId'));
    }

    public function storeSection(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'name' => 'required|string|max:50',
            'capacity' => 'nullable|integer|min:1',
            'in_charge_teacher_id' => 'nullable|integer',
        ]);

        $section = Section::create([
            'class_id' => $request->class_id,
            'name' => strtoupper($request->name),
            'capacity' => $request->capacity ?? 40,
            'in_charge_teacher_id' => $request->in_charge_teacher_id,
        ]);

        return redirect()->route('academics.sections')->with('success', "Section '{$section->name}' added successfully.");
    }

    public function updateSection(Request $request, $id)
    {
        $section = Section::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'capacity' => 'nullable|integer|min:1',
            'in_charge_teacher_id' => 'nullable|integer|exists:staff,id',
        ]);

        $section->update([
            'name' => strtoupper(trim($validated['name'])),
            'capacity' => $validated['capacity'] ?? ($section->capacity ?? 40),
            'in_charge_teacher_id' => $validated['in_charge_teacher_id'] ?? null,
        ]);

        return redirect()->route('academics.sections')->with('success', "Section '{$section->name}' updated successfully.");
    }

    public function deleteSection($id)
    {
        $sec = Section::findOrFail($id);
        $name = $sec->name;
        $sec->delete();

        return redirect()->route('academics.sections')->with('success', "Section '{$name}' deleted successfully.");
    }

    /**
     * 5. Subjects Catalog
     */
    public function subjects(Request $request)
    {
        $school = School::first();
        $groupFilter = $request->query('group');
        $typeFilter = $request->query('type');

        $query = Subject::query();
        if ($groupFilter) {
            $query->where('group', $groupFilter);
        }
        if ($typeFilter) {
            $query->where('type', $typeFilter);
        }

        $subjects = $query->orderBy('name')->get();
        $groups = ['Language', 'Science & Mathematics', 'Social Studies', 'Commerce & Humanities', 'Vocational & Arts', 'Sports & Physical Ed'];
        $types = ['Theory', 'Practical', 'Both'];

        return view('academics.subjects', compact('school', 'subjects', 'groups', 'types', 'groupFilter', 'typeFilter'));
    }

    public function storeSubject(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20',
            'type' => 'required|string|in:Theory,Practical,Both',
            'group' => 'nullable|string|max:100',
        ]);

        $school = School::first();
        Subject::create([
            'school_id' => $school ? $school->id : 1,
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'type' => $request->type,
            'group' => $request->group ?? 'General',
            'is_elective' => $request->boolean('is_elective') ? 1 : 0,
        ]);

        return redirect()->route('academics.subjects')->with('success', "Subject '{$request->name}' added successfully.");
    }

    public function deleteSubject($id)
    {
        $sub = Subject::findOrFail($id);
        $name = $sub->name;
        ClassSubject::where('subject_id', $sub->id)->delete();
        Timetable::where('subject_id', $sub->id)->delete();
        $sub->delete();

        return redirect()->route('academics.subjects')->with('success', "Subject '{$name}' deleted successfully.");
    }

    /**
     * 6. Assign Subjects to Classes (NEW)
     */
    private function resolveSchool(): ?School
    {
        $schoolId = Auth::user()->school_id ?? null;
        if ($schoolId) {
            $school = School::find($schoolId);
            if ($school) {
                return $school;
            }
        }

        return School::query()->orderBy('id')->first();
    }

    public function assignSubjects(Request $request)
    {
        $school = $this->resolveSchool();
        $schoolId = $school?->id ?? 1;
        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();

        $classes = SchoolClass::where('school_id', $schoolId)
            ->with(['sections', 'classSubjects.subject', 'classSubjects.teacher'])
            ->orderBy('numeric_level')
            ->orderBy('name')
            ->get();

        $subjects = Subject::where('school_id', $schoolId)
            ->orderBy('group')
            ->orderBy('name')
            ->get();

        $totalMappings = ClassSubject::where('school_id', $schoolId)
            ->distinct('subject_id')
            ->count();

        return view('academics.assign_subjects', compact(
            'school',
            'currentSession',
            'classes',
            'subjects',
            'totalMappings'
        ));
    }

    public function storeAssignSubjects(Request $request)
    {
        $school = $this->resolveSchool();
        $schoolId = $school ? $school->id : 1;

        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('school_id', $schoolId)],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
        ]);

        $classId = (int) $request->class_id;
        $subjectIds = $request->subject_ids ?? [];
        $sections = Section::where('class_id', $classId)->get();

        // Rows that survive keep their teacher.
        //
        // This used to delete every class_subjects row for the class and insert fresh ones
        // with no teacher_id, so re-saving a class's subject list silently discarded every
        // subject-teacher mapping it had — work done on Assign Subject Teacher, and the
        // figures the Academics dashboard reads from it. Only subjects actually removed
        // are deleted now, and the rest are left untouched.
        $subjectIds = array_values(array_unique(array_map('intval', $subjectIds)));

        DB::transaction(function () use ($classId, $schoolId, $subjectIds, $sections) {
            ClassSubject::where('class_id', $classId)
                ->whereNotIn('subject_id', $subjectIds ?: [0])
                ->delete();

            $isElective = Subject::where('school_id', $schoolId)
                ->whereIn('id', $subjectIds)
                ->pluck('is_elective', 'id');
            $targetSectionIds = $sections->isNotEmpty() ? $sections->pluck('id')->all() : [null];

            foreach ($subjectIds as $subjectId) {
                foreach ($targetSectionIds as $sectionId) {
                    ClassSubject::updateOrCreate(
                        [
                            'class_id' => $classId,
                            'section_id' => $sectionId,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'school_id' => $schoolId,
                            'is_elective' => (int) ($isElective[$subjectId] ?? 0),
                        ]
                    );
                }
            }
        });

        $cls = SchoolClass::where('school_id', $schoolId)->findOrFail($classId);
        return redirect()->route('academics.assign-subjects')->with('success', "Subjects assigned successfully to '{$cls->name}'.");
    }

    /**
     * 7. Assign Electives
     */
    public function assignElectives(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->orderBy('numeric_level')->get();
        $electives = Subject::where('is_elective', 1)->get();
        if ($electives->isEmpty()) {
            $electives = Subject::whereIn('name', ['Computer Science', 'French', 'Hindi Elective', 'Sanskrit', 'Fine Arts', 'Physical Education'])->get();
        }

        $selectedClassId = $request->query('class_id', $classes->first()->id ?? null);
        $selectedSectionId = $request->query('section_id');
        $selectedSubjectId = $request->query('subject_id', $electives->first()->id ?? null);

        $sections = $selectedClassId ? Section::where('class_id', $selectedClassId)->get() : collect();
        if (!$selectedSectionId && $sections->isNotEmpty()) {
            $selectedSectionId = $sections->first()->id;
        }

        $sessionId = AcademicSession::currentId();

        // Students enrolled in this section for the current session.
        $students = collect();
        if ($selectedSectionId && $sessionId) {
            $students = Student::where('status', 'active')
                ->whereHas('enrollments', function ($q) use ($selectedClassId, $selectedSectionId, $sessionId) {
                    $q->where('session_id', $sessionId)
                        ->where('class_id', $selectedClassId)
                        ->where('section_id', $selectedSectionId);
                })
                ->orderBy('first_name')
                ->get();
        }

        // Who already takes the selected elective, so the boxes come back ticked. Without
        // this the page always rendered clear and looked as though nothing had been saved.
        $assignedStudentIds = ($sessionId && $selectedSubjectId)
            ? StudentElective::where('session_id', $sessionId)
                ->where('subject_id', $selectedSubjectId)
                ->where('class_id', $selectedClassId)
                ->when($selectedSectionId, fn ($q) => $q->where('section_id', $selectedSectionId))
                ->pluck('student_id')
                ->all()
            : [];

        return view('academics.assign_electives', compact(
            'school',
            'classes',
            'electives',
            'sections',
            'selectedClassId',
            'selectedSectionId',
            'selectedSubjectId',
            'students',
            'assignedStudentIds'
        ));
    }

    /**
     * Sets which students in a section take one elective subject.
     *
     * This used to report "Assigned 'French' to 12 students successfully" and return
     * without writing anything at all — the ticked students were read, the subject was
     * loaded only to name it in the message, and the choice was discarded. Nothing in the
     * database recorded who took which elective.
     *
     * The ticked boxes are the whole roster for this (session, class, section, subject),
     * so a student who has been unticked has their choice removed. Both halves run in one
     * transaction: a half-applied roster would leave students in two electives at once.
     */
    public function storeAssignElectives(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $sessionId = AcademicSession::currentId();
        if (!$sessionId) {
            return redirect()->back()->with('error', 'No academic session exists yet, so elective choices cannot be recorded.');
        }

        $classId = (int) $validated['class_id'];
        $sectionId = $validated['section_id'] ?? null;
        $subjectId = (int) $validated['subject_id'];
        $studentIds = array_map('intval', $validated['student_ids'] ?? []);

        // Only students actually enrolled in that class and section this session may be
        // given its elective; anything else in the request is dropped rather than stored.
        $eligible = StudentEnrollment::where('session_id', $sessionId)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->whereIn('student_id', $studentIds ?: [0])
            ->pluck('student_id')
            ->all();

        $roster = array_values(array_unique($eligible));

        DB::transaction(function () use ($roster, $sessionId, $classId, $sectionId, $subjectId) {
            StudentElective::where('session_id', $sessionId)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->where('subject_id', $subjectId)
                ->whereNotIn('student_id', $roster ?: [0])
                ->delete();

            foreach ($roster as $studentId) {
                StudentElective::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'session_id' => $sessionId,
                        'subject_id' => $subjectId,
                    ],
                    [
                        'class_id' => $classId,
                        'section_id' => $sectionId,
                    ]
                );
            }
        });

        $subjectName = Subject::whereKey($subjectId)->value('name') ?? 'Elective';
        $skipped = count(array_unique($studentIds)) - count($roster);

        $message = count($roster)
            ? "'{$subjectName}' recorded for " . count($roster) . ' ' . Str::plural('student', count($roster)) . '.'
            : "No students are now taking '{$subjectName}' in this section.";

        if ($skipped > 0) {
            $message .= " {$skipped} " . Str::plural('student', $skipped)
                . ' skipped: not enrolled in this class and section for the current session.';
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * 8. Assign Subject Teacher
     */
    public function assignClassTeacher(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with(['sections', 'classSubjects.teacher', 'classSubjects.subject'])->orderBy('numeric_level')->get();
        $staff = DB::table('staff')->orderBy('first_name')->get();

        return view('academics.assign_class_teacher', compact('school', 'classes', 'staff'));
    }

    public function storeClassTeacher(Request $request)
    {
        $classId = $request->class_id;
        $assignments = $request->assignments ?? []; // [section_id => [subject_id => teacher_id]]
        $school = School::first();
        $schoolId = $school ? $school->id : 1;

        foreach ($assignments as $sectionId => $subMap) {
            foreach ($subMap as $subjectId => $teacherId) {
                if ($teacherId) {
                    ClassSubject::updateOrCreate(
                        [
                            'class_id' => $classId,
                            'section_id' => $sectionId,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'school_id' => $schoolId,
                            'teacher_id' => $teacherId,
                        ]
                    );
                } else {
                    ClassSubject::where('class_id', $classId)
                        ->where('section_id', $sectionId)
                        ->where('subject_id', $subjectId)
                        ->update(['teacher_id' => null]);
                }
            }
        }

        $cls = SchoolClass::find($classId);
        $className = $cls ? $cls->name : 'Class';

        return redirect()->back()->with('success', "Subject teacher assignments for {$className} updated successfully.");
    }

    /**
     * 9. Manage Periods (Time Slots)
     */
    public function timeSlots(Request $request)
    {
        $school = School::first();
        $timeSlots = TimeSlot::orderBy('sort_order')->get();

        return view('academics.time_slots', compact('school', 'timeSlots'));
    }

    public function storeTimeSlot(Request $request)
    {
        $school = School::first();
        $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                \Illuminate\Validation\Rule::unique('time_slots', 'name')->where('school_id', $school ? $school->id : 1),
            ],
            'start_time' => 'required',
            'end_time' => 'required',
            'sort_order' => 'nullable|integer',
        ], [], ['name' => 'period name']);

        TimeSlot::create([
            'school_id' => $school ? $school->id : 1,
            'name' => $request->name,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'is_break' => $request->boolean('is_break') ? 1 : 0,
            'sort_order' => $request->sort_order ?? (TimeSlot::max('sort_order') + 1),
        ]);

        return redirect()->route('academics.time-slots')->with('success', "Period '{$request->name}' added successfully.");
    }

    public function deleteTimeSlot($id)
    {
        $slot = TimeSlot::findOrFail($id);
        $name = $slot->name;
        Timetable::where('time_slot_id', $slot->id)->delete();
        $slot->delete();

        return redirect()->route('academics.time-slots')->with('success', "Period '{$name}' deleted successfully.");
    }

    /**
     * 10. Class Timetable
     */
    public function timetable(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->orderBy('numeric_level')->get();
        
        $selectedClassId = $request->query('class_id', $classes->first()->id ?? null);
        $sections = $selectedClassId ? Section::where('class_id', $selectedClassId)->get() : collect();
        $selectedSectionId = $request->query('section_id', $sections->first()->id ?? null);

        $selectedClass = SchoolClass::find($selectedClassId);
        $selectedSection = Section::with('inChargeTeacher')->find($selectedSectionId);
        $currentSession = AcademicSession::where('is_current', 1)->first() ?? AcademicSession::first();

        $timeSlots = TimeSlot::orderBy('sort_order')->get();
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        // Existing timetable records
        $timetableRecords = Timetable::with(['subject', 'teacher'])
            ->where('class_id', $selectedClassId)
            ->where('section_id', $selectedSectionId)
            ->get();

        // Build 2D lookup array: matrix[day][time_slot_id]
        $matrix = [];
        foreach ($timetableRecords as $rec) {
            $matrix[$rec->day_of_week][$rec->time_slot_id] = $rec;
        }

        $subjects = Subject::orderBy('name')->get();
        $staff = DB::table('staff')->orderBy('first_name')->get();

        return view('academics.timetable', compact(
            'school',
            'classes',
            'sections',
            'selectedClassId',
            'selectedSectionId',
            'selectedClass',
            'selectedSection',
            'currentSession',
            'timeSlots',
            'days',
            'matrix',
            'subjects',
            'staff'
        ));
    }

    public function saveSlot(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'day_of_week' => 'required|string',
            'time_slot_id' => 'required|exists:time_slots,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:staff,id',
            'room_number' => 'nullable|string|max:20',
        ]);

        $school = School::first();
        Timetable::updateOrCreate(
            [
                'class_id' => $request->class_id,
                'section_id' => $request->section_id,
                'day_of_week' => $request->day_of_week,
                'time_slot_id' => $request->time_slot_id,
            ],
            [
                'school_id' => $school ? $school->id : 1,
                'subject_id' => $request->subject_id,
                'teacher_id' => $request->teacher_id,
                // Left null when unspecified. It used to default to '101', giving every
                // unroomed lesson a room number the school never assigned.
                'room_number' => $request->room_number ?: null,
            ]
        );

        return redirect()->back()->with('success', 'Timetable slot scheduled successfully.');
    }

    /**
     * 11. Promote Students Wizard
     */
    public function promote(Request $request)
    {
        return $this->promoteStudents($request);
    }

    public function promoteStudents(Request $request)
    {
        $school = School::first();
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::with('sections')->orderBy('numeric_level')->get();

        $fromSessionId = $request->query('from_session_id', $sessions->firstWhere('is_current', 1)->id ?? null);
        $fromClassId = $request->query('from_class_id', $classes->first()->id ?? null);
        
        $fromSections = $fromClassId ? Section::where('class_id', $fromClassId)->get() : collect();
        $fromSectionId = $request->query('from_section_id', $fromSections->first()->id ?? null);

        $toSessionId = $request->query('to_session_id', $sessions->where('id', '!=', $fromSessionId)->first()->id ?? $fromSessionId);
        $toClassId = $request->query('to_class_id');
        $toSectionId = $request->query('to_section_id');

        // Fetch eligible students for promotion
        $students = collect();
        if ($fromClassId) {
            $studentsQuery = Student::query();
            if ($fromSectionId) {
                $studentsQuery->whereHas('enrollments', function($q) use ($fromClassId, $fromSectionId) {
                    $q->where('class_id', $fromClassId)->where('section_id', $fromSectionId);
                });
            } else {
                $studentsQuery->whereHas('enrollments', function($q) use ($fromClassId) {
                    $q->where('class_id', $fromClassId);
                });
            }
            $students = $studentsQuery->get();
        }

        return view('academics.promote', compact(
            'school',
            'sessions',
            'classes',
            'fromSessionId',
            'fromClassId',
            'fromSections',
            'fromSectionId',
            'toSessionId',
            'toClassId',
            'toSectionId',
            'students'
        ));
    }

    public function executePromotion(Request $request)
    {
        $request->validate([
            'from_session_id' => 'required',
            'to_session_id' => 'required',
            'to_class_id' => 'required',
            'student_ids' => 'required|array|min:1',
        ]);

        $studentIds = $request->student_ids;
        $targetSessionId = $request->to_session_id;
        $targetClassId = $request->to_class_id;
        $targetSectionId = $request->to_section_id;

        $targetClass = SchoolClass::find($targetClassId);
        $className = $targetClass ? $targetClass->name : 'Next Class';

        // Update or create enrollment records
        foreach ($studentIds as $sId) {
            StudentEnrollment::updateOrCreate(
                [
                    'student_id' => $sId,
                    'session_id' => $targetSessionId,
                ],
                [
                    'class_id' => $targetClassId,
                    'section_id' => $targetSectionId,
                    'enrolled_at' => now(),
                ]
            );
        }

        return redirect()->route('academics.promote-students')->with('success', "Batch promotion completed successfully! " . count($studentIds) . " students promoted to {$className}.");
    }
}
