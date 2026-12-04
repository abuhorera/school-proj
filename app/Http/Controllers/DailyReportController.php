<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\LessonPlanTopic;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudyClasswork;
use App\Models\StudyHomework;
use App\Models\Subject;
use App\Models\TeacherDailyReport;
use App\Models\TeacherDailyReportEntry;
use App\Models\Timetable;
use App\Services\TeacherExamScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DailyReportController extends Controller
{
    private function schoolId(): int
    {
        return (int) (auth()->user()?->school_id ?? School::first()?->id ?? 1);
    }

    private function currentSessionId(int $schoolId): ?int
    {
        return AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->value('id')
            ?? AcademicSession::where('school_id', $schoolId)->orderByDesc('id')->value('id');
    }

    /**
     * Teacher landing page: Today's Daily Report status + monthly history.
     * Admins are routed directly to Admin Compliance Console unless ?staff_id is specified.
     */
    public function index(Request $request, TeacherExamScope $teacherScope)
    {
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);

        if (!$isScopedTeacher && !$request->filled('staff_id')) {
            return redirect()->route('daily-reports.admin', $request->query());
        }

        $schoolId = $this->schoolId();
        $staff = $isScopedTeacher
            ? $teacherScope->staffFor($user)
            : Staff::where('school_id', $schoolId)->findOrFail((int) $request->get('staff_id'));

        $today = Carbon::today()->toDateString();
        $month = $request->get('month', Carbon::today()->format('Y-m'));

        $todayReport = null;
        $reports = collect();
        $todaySlots = collect();

        if ($staff) {
            $todayReport = TeacherDailyReport::with('entries')
                ->where('school_id', $schoolId)
                ->where('staff_id', $staff->id)
                ->whereDate('report_date', $today)
                ->first();

            $reports = TeacherDailyReport::with(['entries.schoolClass', 'entries.subject', 'reviewer'])
                ->where('school_id', $schoolId)
                ->where('staff_id', $staff->id)
                ->when(preg_match('/^\d{4}-\d{2}$/', $month), function ($q) use ($month) {
                    [$yr, $mo] = explode('-', $month);
                    $q->whereYear('report_date', (int) $yr)->whereMonth('report_date', (int) $mo);
                })
                ->orderByDesc('report_date')
                ->get();

            $todaySlots = $this->scheduledTemplatesForDate($schoolId, $staff, $today);
        }

        return view('daily_reports.index', compact(
            'staff',
            'user',
            'isScopedTeacher',
            'today',
            'month',
            'todayReport',
            'todaySlots',
            'reports'
        ));
    }

    /**
     * Daily Report Editor for a given date (default today).
     */
    public function edit(Request $request, TeacherExamScope $teacherScope, ?string $date = null)
    {
        $user = $request->user();
        $schoolId = $this->schoolId();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $staff = $isScopedTeacher
            ? $teacherScope->staffFor($user)
            : Staff::where('school_id', $schoolId)->find($request->get('staff_id'));

        if ($isScopedTeacher && !$staff) {
            return redirect()->route('daily-reports.index')
                ->with('error', 'Your login is not linked to a Staff record yet. Ask your School Admin to link your Staff profile.');
        }

        if (!$staff) {
            return redirect()->route('daily-reports.admin')
                ->with('error', 'Select a teacher to open their Daily Report.');
        }

        try {
            $reportDate = Carbon::parse($date ?? $request->get('date') ?? Carbon::today())->toDateString();
        } catch (\Throwable $e) {
            $reportDate = Carbon::today()->toDateString();
        }

        $report = TeacherDailyReport::with(['entries.schoolClass', 'entries.section', 'entries.subject', 'entries.timeSlot', 'reviewer'])
            ->where('school_id', $schoolId)
            ->where('staff_id', $staff->id)
            ->whereDate('report_date', $reportDate)
            ->first();

        $prefillRows = ($report && $report->entries->isNotEmpty())
            ? $report->entries->map(fn ($e) => [
                'timetable_id' => $e->timetable_id,
                'time_slot_id' => $e->time_slot_id,
                'class_id' => $e->class_id,
                'section_id' => $e->section_id,
                'subject_id' => $e->subject_id,
                'lesson_plan_topic_id' => $e->lesson_plan_topic_id,
                'period_label' => $e->period_label,
                'period_status' => $e->period_status,
                'topic_taught' => $e->topic_taught,
                'teaching_method' => $e->teaching_method,
                'classwork_summary' => $e->classwork_summary,
                'homework_assigned' => $e->homework_assigned,
                'students_present' => $e->students_present,
                'students_total' => $e->students_total,
                'remarks' => $e->remarks,
            ])
            : $this->scheduledTemplatesForDate($schoolId, $staff, $reportDate);

        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $sections = Section::forSchool($schoolId)->with('schoolClass')->orderBy('name')->get();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $lessonTopics = LessonPlanTopic::with('lessonPlan')
            ->where('school_id', $schoolId)
            ->whereHas('lessonPlan', function ($q) use ($staff) {
                $q->where('teacher_id', $staff->id)->orWhereNull('teacher_id');
            })
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn ($t) => ($t->lessonPlan?->class_id ?? 0) . '_' . ($t->lessonPlan?->subject_id ?? 0));

        $canEdit = !$report || $report->isEditableByTeacher() || !$isScopedTeacher;

        return view('daily_reports.edit', compact(
            'staff',
            'user',
            'isScopedTeacher',
            'reportDate',
            'report',
            'prefillRows',
            'classes',
            'sections',
            'subjects',
            'lessonTopics',
            'canEdit'
        ));
    }

    /**
     * Save Draft or Submit Final Daily Report (+ optional Lesson Topic completion & Study Center sync).
     */
    public function save(Request $request, TeacherExamScope $teacherScope)
    {
        $user = $request->user();
        $schoolId = $this->schoolId();
        $isScopedTeacher = $teacherScope->isScoped($user);

        $validated = $request->validate([
            'staff_id' => 'nullable|integer|exists:staff,id',
            'report_date' => 'required|date',
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'day_summary' => 'nullable|string|max:2000',
            'discipline_or_issue_notes' => 'nullable|string|max:2000',
            'entries' => 'nullable|array',
            'entries.*.class_id' => ['required', 'integer', Rule::exists((new SchoolClass())->getTable(), 'id')],
            'entries.*.section_id' => 'nullable|integer|exists:sections,id',
            'entries.*.subject_id' => 'nullable|integer|exists:subjects,id',
            'entries.*.timetable_id' => 'nullable|integer',
            'entries.*.time_slot_id' => 'nullable|integer',
            'entries.*.lesson_plan_topic_id' => 'nullable|integer|exists:lesson_plan_topics,id',
            'entries.*.period_label' => 'required|string|max:120',
            'entries.*.period_status' => ['required', Rule::in(array_keys(TeacherDailyReportEntry::STATUSES))],
            'entries.*.topic_taught' => 'nullable|string|max:255',
            'entries.*.teaching_method' => 'nullable|string|max:80',
            'entries.*.classwork_summary' => 'nullable|string|max:1500',
            'entries.*.homework_assigned' => 'nullable|string|max:1500',
            'entries.*.students_present' => 'nullable|integer|min:0|max:500',
            'entries.*.students_total' => 'nullable|integer|min:0|max:500',
            'entries.*.remarks' => 'nullable|string|max:500',
            'entries.*.mark_topic_covered' => 'nullable|boolean',
            'entries.*.sync_study_center' => 'nullable|boolean',
        ]);

        if ($isScopedTeacher) {
            $staff = $teacherScope->staffFor($user);
            if (!$staff) {
                abort(403, 'Your login is not linked to a Staff faculty record.');
            }
            if (!empty($validated['staff_id']) && (int) $validated['staff_id'] !== (int) $staff->id) {
                abort(403, 'You can only submit your own Daily Report.');
            }
        } else {
            $staff = Staff::where('school_id', $schoolId)->findOrFail((int) $validated['staff_id']);
        }

        $reportDate = Carbon::parse($validated['report_date'])->toDateString();

        $existing = TeacherDailyReport::where('school_id', $schoolId)
            ->where('staff_id', $staff->id)
            ->whereDate('report_date', $reportDate)
            ->first();

        if ($existing && $isScopedTeacher && !$existing->isEditableByTeacher()) {
            return redirect()->back()->with('error', 'This Daily Report has already been submitted/approved and cannot be edited unless returned by Admin.');
        }

        $entriesInput = $validated['entries'] ?? [];
        if ($validated['action'] === 'submit' && empty($entriesInput)) {
            return redirect()->back()->withInput()->with('error', 'Please log at least one class/period before submitting your Daily Report.');
        }

        $scheduledCount = $this->scheduledTemplatesForDate($schoolId, $staff, $reportDate)->count();
        $taughtCount = collect($entriesInput)->filter(fn ($row) => ($row['period_status'] ?? 'taught') !== 'cancelled')->count();
        $newStatus = $validated['action'] === 'submit'
            ? TeacherDailyReport::STATUS_SUBMITTED
            : TeacherDailyReport::STATUS_DRAFT;

        $report = DB::transaction(function () use ($schoolId, $staff, $reportDate, $existing, $validated, $entriesInput, $scheduledCount, $taughtCount, $newStatus) {
            $payload = [
                'session_id' => $this->currentSessionId($schoolId),
                'status' => $newStatus,
                'periods_scheduled' => $scheduledCount,
                'periods_taught' => $taughtCount,
                'day_summary' => $validated['day_summary'] ?? null,
                'discipline_or_issue_notes' => $validated['discipline_or_issue_notes'] ?? null,
                'submitted_at' => $newStatus === TeacherDailyReport::STATUS_SUBMITTED ? now() : ($existing?->submitted_at),
            ];

            if ($existing) {
                $existing->update($payload);
                $report = $existing;
            } else {
                $report = TeacherDailyReport::create(array_merge([
                    'school_id' => $schoolId,
                    'staff_id' => $staff->id,
                    'report_date' => $reportDate,
                ], $payload));
            }

            $report->entries()->delete();

            foreach (array_values($entriesInput) as $idx => $row) {
                $classId = (int) $row['class_id'];
                $sectionId = !empty($row['section_id']) ? (int) $row['section_id'] : null;
                $subjectId = !empty($row['subject_id']) ? (int) $row['subject_id'] : null;

                // Pull fresh attendance snapshot if not explicitly provided
                $present = $row['students_present'] ?? null;
                $total = $row['students_total'] ?? null;
                if ($present === null && $total === null) {
                    [$present, $total] = $this->attendanceSnapshot($schoolId, $classId, $sectionId, $reportDate);
                }

                $entry = TeacherDailyReportEntry::create([
                    'teacher_daily_report_id' => $report->id,
                    'timetable_id' => !empty($row['timetable_id']) ? (int) $row['timetable_id'] : null,
                    'time_slot_id' => !empty($row['time_slot_id']) ? (int) $row['time_slot_id'] : null,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'subject_id' => $subjectId,
                    'lesson_plan_topic_id' => !empty($row['lesson_plan_topic_id']) ? (int) $row['lesson_plan_topic_id'] : null,
                    'period_label' => $row['period_label'],
                    'period_status' => $row['period_status'],
                    'topic_taught' => $row['topic_taught'] ?? null,
                    'teaching_method' => $row['teaching_method'] ?? null,
                    'classwork_summary' => $row['classwork_summary'] ?? null,
                    'homework_assigned' => $row['homework_assigned'] ?? null,
                    'students_present' => $present,
                    'students_total' => $total,
                    'remarks' => $row['remarks'] ?? null,
                    'sort_order' => $idx + 1,
                ]);

                // Optional Lesson Plan Topic completion sync
                if (!empty($row['mark_topic_covered']) && $entry->lesson_plan_topic_id) {
                    LessonPlanTopic::where('id', $entry->lesson_plan_topic_id)
                        ->where('school_id', $schoolId)
                        ->update([
                            'coverage_status' => 'Covered',
                            'covered_on' => $reportDate,
                        ]);
                }

                // Optional Study Center (Classwork + Homework) sync without duplicates
                if (!empty($row['sync_study_center']) && $subjectId) {
                    if (!empty($entry->classwork_summary) || !empty($entry->topic_taught)) {
                        StudyClasswork::updateOrCreate(
                            [
                                'school_id' => $schoolId,
                                'school_class_id' => $classId,
                                'section_id' => $sectionId,
                                'subject_id' => $subjectId,
                                'staff_id' => $staff->id,
                                'date' => $reportDate,
                            ],
                            [
                                'type' => 'Classwork',
                                'topic' => $entry->topic_taught ?? $entry->period_label,
                                'content' => $entry->classwork_summary ?? $entry->topic_taught ?? '',
                            ]
                        );
                    }

                    if (!empty($entry->homework_assigned)) {
                        $hwTitle = 'Homework - ' . ($entry->topic_taught ?: $reportDate);
                        StudyHomework::updateOrCreate(
                            [
                                'school_id' => $schoolId,
                                'school_class_id' => $classId,
                                'section_id' => $sectionId,
                                'subject_id' => $subjectId,
                                'staff_id' => $staff->id,
                                'title' => $hwTitle,
                            ],
                            [
                                'description' => $entry->homework_assigned,
                                'due_date' => Carbon::parse($reportDate)->addDay()->toDateString(),
                                'status' => 'Active',
                            ]
                        );
                    }
                }
            }

            return $report;
        });

        $msg = $newStatus === TeacherDailyReport::STATUS_SUBMITTED
            ? "Daily Report for {$reportDate} submitted successfully!"
            : "Daily Report draft for {$reportDate} saved.";

        return redirect()->route('daily-reports.edit', array_filter([
            'date' => $reportDate,
            'staff_id' => !$isScopedTeacher ? $staff->id : null,
        ]))->with('success', $msg);
    }

    /**
     * Admin / Principal Daily Compliance Overview + Monthly Report Stats.
     */
    public function adminOverview(Request $request, TeacherExamScope $teacherScope)
    {
        if ($teacherScope->isScoped($request->user())) {
            abort(403, 'Only School Admins can review all teachers\' Daily Reports.');
        }

        $schoolId = $this->schoolId();
        $date = $request->get('date', Carbon::today()->toDateString());
        $month = $request->get('month', Carbon::parse($date)->format('Y-m'));
        $dayOfWeek = Carbon::parse($date)->format('l');

        $allActiveStaff = Staff::where('school_id', $schoolId)
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        // Focus on teaching faculty (or fall back to all active staff if no assignments/designations exist yet)
        $assignedStaffIds = collect(ClassSubject::pluck('teacher_id'))
            ->merge(Timetable::where('school_id', $schoolId)->pluck('teacher_id'))
            ->merge(TeacherDailyReport::where('school_id', $schoolId)->pluck('staff_id'))
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->all();

        $teachers = $allActiveStaff->filter(function ($s) use ($assignedStaffIds) {
            return in_array((int) $s->id, $assignedStaffIds, true)
                || str_contains(strtolower((string) $s->designation), 'teacher');
        })->values();

        if ($teachers->isEmpty()) {
            $teachers = $allActiveStaff;
        }

        $reportsForDate = TeacherDailyReport::with(['entries.schoolClass', 'entries.section', 'entries.subject', 'staff', 'reviewer'])
            ->where('school_id', $schoolId)
            ->whereDate('report_date', $date)
            ->get()
            ->keyBy('staff_id');

        $presentStaffIds = StaffAttendance::where('school_id', $schoolId)
            ->whereDate('date', $date)
            ->whereIn('status', ['P', 'L', 'H'])
            ->pluck('staff_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $scheduledTodayCounts = Timetable::where('school_id', $schoolId)
            ->where('day_of_week', $dayOfWeek)
            ->whereNotNull('teacher_id')
            ->selectRaw('teacher_id, COUNT(*) as cnt')
            ->groupBy('teacher_id')
            ->pluck('cnt', 'teacher_id');

        $teacherRows = $teachers->map(function ($t) use ($reportsForDate, $presentStaffIds, $scheduledTodayCounts) {
            $rep = $reportsForDate->get($t->id);
            $scheduledCnt = (int) ($scheduledTodayCounts->get($t->id) ?? 0);
            $isPresent = in_array((int) $t->id, $presentStaffIds, true);
            $status = $rep?->status ?? 'missing';
            $isDefaulter = in_array($status, ['missing', 'draft', 'returned'], true) && ($isPresent || $scheduledCnt > 0 || !empty($presentStaffIds) === false);

            return [
                'staff' => $t,
                'report' => $rep,
                'status' => $status,
                'is_present' => $isPresent,
                'scheduled_periods' => $rep?->periods_scheduled ?? $scheduledCnt,
                'taught_periods' => $rep?->periods_taught ?? 0,
                'is_defaulter' => $isDefaulter,
            ];
        });

        $stats = [
            'teachers' => $teacherRows->count(),
            'submitted' => $teacherRows->whereIn('status', ['submitted', 'approved'])->count(),
            'approved' => $teacherRows->where('status', 'approved')->count(),
            'draft' => $teacherRows->where('status', 'draft')->count(),
            'missing' => $teacherRows->where('status', 'missing')->count(),
        ];

        return view('daily_reports.admin', compact('date', 'month', 'dayOfWeek', 'teacherRows', 'stats'));
    }

    /**
     * Admin reviews a teacher's submitted Daily Report (Approve or Return).
     */
    public function review(Request $request, TeacherExamScope $teacherScope, int $id)
    {
        if ($teacherScope->isScoped($request->user())) {
            abort(403, 'Only School Admins can approve or return Daily Reports.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'return'])],
            'reviewer_remarks' => 'nullable|string|max:1000',
        ]);

        $report = TeacherDailyReport::where('school_id', $this->schoolId())->findOrFail($id);
        $status = $validated['decision'] === 'approve'
            ? TeacherDailyReport::STATUS_APPROVED
            : TeacherDailyReport::STATUS_RETURNED;

        $report->update([
            'status' => $status,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'reviewer_remarks' => $validated['reviewer_remarks'] ?? null,
        ]);

        return redirect()->back()->with(
            'success',
            $status === TeacherDailyReport::STATUS_APPROVED
                ? 'Daily Report approved.'
                : 'Daily Report returned to teacher for revision.'
        );
    }

    public function print(Request $request, TeacherExamScope $teacherScope, int $id)
    {
        $schoolId = $this->schoolId();
        $school = School::find($schoolId) ?? School::first();
        $report = TeacherDailyReport::with(['staff', 'reviewer', 'entries.schoolClass', 'entries.section', 'entries.subject', 'entries.timeSlot'])
            ->where('school_id', $schoolId)
            ->findOrFail($id);

        $user = $request->user();
        if ($teacherScope->isScoped($user)) {
            $staff = $teacherScope->staffFor($user);
            if (!$staff || (int) $report->staff_id !== (int) $staff->id) {
                abort(403, 'You can only print your own Daily Report.');
            }
        }

        return view('daily_reports.print', compact('school', 'report'));
    }

    public function exportCsv(Request $request, TeacherExamScope $teacherScope)
    {
        $schoolId = $this->schoolId();
        $user = $request->user();
        $isScopedTeacher = $teacherScope->isScoped($user);
        $date = $request->get('date');
        $month = $request->get('month');

        $query = TeacherDailyReport::with(['staff', 'entries.schoolClass', 'entries.section', 'entries.subject'])
            ->where('school_id', $schoolId)
            ->orderByDesc('report_date');

        if ($isScopedTeacher) {
            $staff = $teacherScope->staffFor($user);
            if (!$staff) {
                abort(403, 'Staff profile not linked.');
            }
            $query->where('staff_id', $staff->id);
        } elseif ($request->filled('staff_id')) {
            $query->where('staff_id', (int) $request->get('staff_id'));
        }

        if ($date) {
            $query->whereDate('report_date', $date);
        } elseif ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$yr, $mo] = explode('-', $month);
            $query->whereYear('report_date', (int) $yr)->whereMonth('report_date', (int) $mo);
        }

        $reports = $query->get();

        return response()->streamDownload(function () use ($reports) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Date', 'Employee ID', 'Teacher Name', 'Report Status', 'Period', 'Class', 'Section',
                'Subject', 'Period Status', 'Topic Taught', 'Method', 'Classwork', 'Homework', 'Present/Total',
            ]);

            foreach ($reports as $rep) {
                if ($rep->entries->isEmpty()) {
                    fputcsv($out, [
                        $rep->report_date?->toDateString(),
                        $rep->staff?->employee_id ?? '',
                        $rep->staff?->full_name ?? '',
                        strtoupper($rep->status),
                        '', '', '', '', '', '', '', '', '', '',
                    ]);
                    continue;
                }
                foreach ($rep->entries as $entry) {
                    fputcsv($out, [
                        $rep->report_date?->toDateString(),
                        $rep->staff?->employee_id ?? '',
                        $rep->staff?->full_name ?? '',
                        strtoupper($rep->status),
                        $entry->period_label,
                        $entry->schoolClass?->name ?? '',
                        $entry->section?->name ?? '',
                        $entry->subject?->name ?? '',
                        $entry->period_status,
                        $entry->topic_taught ?? '',
                        $entry->teaching_method ?? '',
                        $entry->classwork_summary ?? '',
                        $entry->homework_assigned ?? '',
                        ($entry->students_total !== null) ? "{$entry->students_present}/{$entry->students_total}" : '',
                    ]);
                }
            }

            fclose($out);
        }, 'teacher_daily_reports.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Resolves today's pre-filled period rows from Timetable (or falls back to ClassSubject assignments).
     */
    private function scheduledTemplatesForDate(int $schoolId, Staff $staff, string $reportDate)
    {
        $dayOfWeek = Carbon::parse($reportDate)->format('l');

        $slots = Timetable::with(['schoolClass', 'section', 'subject', 'timeSlot'])
            ->where('school_id', $schoolId)
            ->where('teacher_id', $staff->id)
            ->where('day_of_week', $dayOfWeek)
            ->get()
            ->sortBy(fn ($tt) => $tt->timeSlot?->sort_order ?? 999)
            ->values();

        if ($slots->isNotEmpty()) {
            return $slots->map(function ($tt) use ($schoolId, $reportDate) {
                [$present, $total] = $this->attendanceSnapshot($schoolId, (int) $tt->class_id, $tt->section_id ? (int) $tt->section_id : null, $reportDate);
                $timeStr = $tt->timeSlot
                    ? trim($tt->timeSlot->name . ' (' . substr((string) $tt->timeSlot->start_time, 0, 5) . '-' . substr((string) $tt->timeSlot->end_time, 0, 5) . ')')
                    : 'Scheduled Period';

                return [
                    'timetable_id' => $tt->id,
                    'time_slot_id' => $tt->time_slot_id,
                    'class_id' => $tt->class_id,
                    'section_id' => $tt->section_id,
                    'subject_id' => $tt->subject_id,
                    'lesson_plan_topic_id' => null,
                    'period_label' => $timeStr,
                    'period_status' => 'taught',
                    'topic_taught' => '',
                    'teaching_method' => 'Lecture',
                    'classwork_summary' => '',
                    'homework_assigned' => '',
                    'students_present' => $present,
                    'students_total' => $total,
                    'remarks' => '',
                ];
            });
        }

        // Fallback to ClassSubject assignments if timetable slots aren't populated yet
        $assignments = ClassSubject::with(['schoolClass', 'section', 'subject'])
            ->where('teacher_id', $staff->id)
            ->get();

        return $assignments->values()->map(function ($asg, $idx) use ($schoolId, $reportDate) {
            [$present, $total] = $this->attendanceSnapshot($schoolId, (int) $asg->class_id, $asg->section_id ? (int) $asg->section_id : null, $reportDate);

            return [
                'timetable_id' => null,
                'time_slot_id' => null,
                'class_id' => $asg->class_id,
                'section_id' => $asg->section_id,
                'subject_id' => $asg->subject_id,
                'lesson_plan_topic_id' => null,
                'period_label' => 'Period ' . ($idx + 1),
                'period_status' => 'taught',
                'topic_taught' => '',
                'teaching_method' => 'Lecture',
                'classwork_summary' => '',
                'homework_assigned' => '',
                'students_present' => $present,
                'students_total' => $total,
                'remarks' => '',
            ];
        });
    }

    /**
     * Returns [presentCount, totalEnrolledCount] for a class/section on a date.
     *
     * @return array{0: ?int, 1: ?int}
     */
    private function attendanceSnapshot(int $schoolId, int $classId, ?int $sectionId, string $date): array
    {
        $studentIds = Student::where('school_id', $schoolId)
            ->whereHas('latestEnrollment', function ($q) use ($classId, $sectionId) {
                $q->where('class_id', $classId);
                if ($sectionId) {
                    $q->where('section_id', $sectionId);
                }
            })
            ->pluck('id');

        if ($studentIds->isEmpty()) {
            return [null, null];
        }

        $records = Attendance::where('school_id', $schoolId)
            ->where('type', 'student')
            ->whereDate('date', $date)
            ->whereIn('student_id', $studentIds)
            ->get();

        if ($records->isEmpty()) {
            return [null, $studentIds->count()];
        }

        $present = $records->filter(fn ($a) => in_array(strtolower((string) $a->status), ['present', 'late', 'p'], true))->count();

        return [$present, $studentIds->count()];
    }
}
