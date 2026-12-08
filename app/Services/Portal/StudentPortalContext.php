<?php

namespace App\Services\Portal;

use App\Models\Attendance;
use App\Models\CanteenWallet;
use App\Models\Exam;
use App\Models\FeeConcessionRequest;
use App\Models\FeePayment;
use App\Models\GatePass;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\PrivacyConsent;
use App\Models\PtmMeeting;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBehavior;
use App\Models\StudentFeeAllocation;
use App\Models\StudentLeaveRequest;
use App\Models\StudyHomework;
use App\Models\StudyHomeworkSubmission;
use App\Models\SystemSetting;
use App\Models\Timetable;
use App\Models\TransportBoardingLog;
use App\Models\TransportStudentAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Centralizes student/parent portal authorization, child selection,
 * and scoped summary queries so DashboardController and StudentPortalController
 * share one verified source of truth.
 */
class StudentPortalContext
{
    public function authorizePortalRole($user): void
    {
        if (!$user) {
            abort(403);
        }

        if ($user->isPortalUser()) {
            return;
        }

        if (in_array($user->role_key, ['SUPERADMIN', 'SCHOOL_ADMIN'], true)) {
            return;
        }

        abort(403, 'This portal is intended for Student and Parent accounts.');
    }

    public function resolveAuthorizedStudents(Request $request, $user): Collection
    {
        if ($user->isPortalUser()) {
            return $user->linkedStudents();
        }

        if ($request->filled('student_id')) {
            $st = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
                ->find($request->integer('student_id'));

            return $st ? collect([$st]) : collect();
        }

        return Student::where('school_id', $user->school_id ?? School::first()?->id ?? 1)
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
            ->limit(25)
            ->get();
    }

    public function resolveSelectedStudent(Request $request, $user, ?Collection $students = null): ?Student
    {
        $students = $students ?? $this->resolveAuthorizedStudents($request, $user);
        if ($students->isEmpty()) {
            return null;
        }

        if ($request->filled('student_id')) {
            $requestedId = (int) $request->get('student_id');
            $matched = $students->firstWhere('id', $requestedId);
            if ($matched) {
                $request->session()->put('portal_selected_student_id', $matched->id);
                return $matched;
            }
        }

        $sessionId = (int) $request->session()->get('portal_selected_student_id', 0);
        if ($sessionId > 0) {
            $matched = $students->firstWhere('id', $sessionId);
            if ($matched) {
                return $matched;
            }
        }

        return $students->first();
    }

    /**
     * Module visibility toggles configured by School Admin in System Settings.
     *
     * @return array<string, bool>
     */
    public function portalModules(): array
    {
        $defaults = [
            'timetable' => true,
            'attendance' => true,
            'academics' => true,
            'progress_reports' => true,
            'online_exams' => true,
            'fees' => true,
            'courses' => true,
            'canteen' => true,
            'notices' => true,
            'campus' => true,
            'engagement' => true,
            'ai_helper' => true,
        ];

        try {
            $row = SystemSetting::where('group', 'portal_modules')
                ->where('key', 'enabled_modules')
                ->first();
            if ($row && $row->value) {
                $decoded = json_decode((string) $row->value, true);
                if (is_array($decoded)) {
                    foreach ($defaults as $k => $v) {
                        if (array_key_exists($k, $decoded)) {
                            $defaults[$k] = (bool) $decoded[$k];
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Keep safe defaults during early migrations or fresh installs.
        }

        return $defaults;
    }

    public function ensureModuleEnabled(string $module): void
    {
        $modules = $this->portalModules();
        if (array_key_exists($module, $modules) && !$modules[$module]) {
            abort(403, 'This student portal feature is currently disabled by your school administrator.');
        }
    }

    /**
     * Generates lightweight live alerts for the portal notification bell.
     */
    public function notificationsFor(?Student $student, int $schoolId): Collection
    {
        if (!$student) {
            return collect();
        }

        $items = collect();
        $academic = $this->classAndSectionFor($student);

        // Recent leave decisions (last 14 days)
        $leaves = StudentLeaveRequest::where('student_id', $student->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', now()->subDays(14))
            ->orderByDesc('updated_at')
            ->take(3)
            ->get();

        foreach ($leaves as $lv) {
            $items->push([
                'title' => 'Leave Request ' . ucfirst($lv->status),
                'body' => $lv->leave_type . ' leave (' . $lv->from_date->format('d M') . ')',
                'url' => route('portal.attendance', ['student_id' => $student->id]),
                'icon' => $lv->status === 'approved' ? 'fa-circle-check text-emerald-500' : 'fa-circle-xmark text-rose-500',
                'time' => $lv->updated_at?->diffForHumans() ?? '',
            ]);
        }

        // Upcoming homework due in next 3 days
        if (!empty($academic['class_id'])) {
            $dueSoon = StudyHomework::where('school_id', $schoolId)
                ->where('school_class_id', $academic['class_id'])
                ->whereBetween('due_date', [now()->toDateString(), now()->addDays(3)->toDateString()])
                ->orderBy('due_date')
                ->take(3)
                ->get();

            foreach ($dueSoon as $hw) {
                $items->push([
                    'title' => 'Homework Due Soon',
                    'body' => $hw->title . ' (Due ' . \Carbon\Carbon::parse($hw->due_date)->format('d M') . ')',
                    'url' => route('portal.academics', ['student_id' => $student->id]),
                    'icon' => 'fa-book-open text-blue-500',
                    'time' => 'Upcoming',
                ]);
            }
        }

        // Recent active notices (last 7 days)
        $recentNotices = Notice::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('target_role', ['all', 'students', 'parents'])
            ->where('published_date', '>=', now()->subDays(7)->toDateString())
            ->orderByDesc('published_date')
            ->take(2)
            ->get();

        foreach ($recentNotices as $n) {
            $items->push([
                'title' => $n->title,
                'body' => \Illuminate\Support\Str::limit((string) ($n->description ?? ''), 70),
                'url' => route('portal.notices', ['student_id' => $student->id]),
                'icon' => 'fa-bullhorn text-amber-500',
                'time' => $n->published_date ? \Carbon\Carbon::parse($n->published_date)->format('d M') : '',
            ]);
        }

        // Today's transport boarding log (helpful for parents)
        $todayBoarding = TransportBoardingLog::where('student_id', $student->id)
            ->whereDate('date', now()->toDateString())
            ->orderByDesc('id')
            ->first();

        if ($todayBoarding) {
            $items->push([
                'title' => 'School Bus ' . $todayBoarding->trip_type . ': ' . $todayBoarding->status,
                'body' => 'Recorded at ' . ($todayBoarding->time ?: 'scheduled time'),
                'url' => route('portal.parent.transport', ['student_id' => $student->id]),
                'icon' => 'fa-bus text-amber-500',
                'time' => 'Today',
            ]);
        }

        return $items->take(8);
    }

    public function resolveStudentForUser(Request $request, int $studentId): Student
    {
        $user = $request->user();
        $this->authorizePortalRole($user);

        if ($user->isPortalUser()) {
            $linked = $user->linkedStudents()->firstWhere('id', $studentId);
            if (!$linked) {
                abort(403, 'You can only access records for your own linked student profile.');
            }

            return $linked;
        }

        return Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
            ->findOrFail($studentId);
    }

    public function classAndSectionFor(Student $student): array
    {
        $student->loadMissing(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'schoolClass', 'section']);
        $enrollment = $student->latestEnrollment;

        $class = $enrollment?->schoolClass ?? $student->schoolClass;
        $section = $enrollment?->section ?? $student->section;

        return [
            'class_id' => $class?->id ?? $enrollment?->class_id ?? $student->class_id,
            'section_id' => $section?->id ?? $enrollment?->section_id ?? $student->section_id,
            'class_name' => $class?->name,
            'section_name' => $section?->name,
        ];
    }

    public function attendanceSummary(Student $student): array
    {
        $rows = Attendance::where('student_id', $student->id)
            ->where('type', 'student')
            ->orderByDesc('date')
            ->get(['date', 'status', 'remarks']);

        $total = $rows->count();
        $present = $rows->whereIn('status', ['present', 'late'])->count();
        $absent = $rows->where('status', 'absent')->count();
        $late = $rows->where('status', 'late')->count();
        $today = $rows->firstWhere('date', now()->toDateString());

        return [
            'total_days' => $total,
            'present_days' => $present,
            'absent_days' => $absent,
            'late_days' => $late,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : null,
            'today_status' => $today?->status,
        ];
    }

    public function feeSummary(Student $student): array
    {
        $allocations = StudentFeeAllocation::with(['feeMaster.feeType.feeGroup'])
            ->where('student_id', $student->id)
            ->get();

        $totalBilled = (float) $allocations->sum('final_amount');
        $totalDiscount = (float) $allocations->sum('discount_amount');
        $totalPaid = (float) $allocations->sum('paid_amount');
        $totalBalance = (float) $allocations->sum(fn ($a) => $a->balance);
        $fineAssessed = (float) $allocations->sum(fn ($a) => max(0, (float) $a->fine_assessed - (float) $a->fine_paid - (float) $a->fine_waived));
        $receiptCount = FeePayment::where('student_id', $student->id)->count();

        return [
            'allocations' => $allocations,
            'total_billed' => round($totalBilled, 2),
            'total_discount' => round($totalDiscount, 2),
            'total_paid' => round($totalPaid, 2),
            'total_balance' => round($totalBalance, 2),
            'fine_due' => round($fineAssessed, 2),
            'receipt_count' => $receiptCount,
        ];
    }

    public function dashboardData(Student $student, int $schoolId): array
    {
        $academic = $this->classAndSectionFor($student);
        $classId = $academic['class_id'];
        $sectionId = $academic['section_id'];

        $attendance = $this->attendanceSummary($student);
        $fees = $this->feeSummary($student);

        // Today's timetable
        $todayName = now()->format('l');
        $todayTimetable = collect();
        if ($classId) {
            $todayTimetable = Timetable::with(['timeSlot', 'subject', 'teacher'])
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->where('day_of_week', $todayName)
                ->get()
                ->sortBy(fn ($row) => $row->timeSlot?->sort_order ?? 999)
                ->values();
        }

        // Homeworks for student's class & section
        $homeworks = collect();
        $pendingHomeworkCount = 0;
        if ($classId) {
            $homeworks = StudyHomework::with(['subject', 'staff'])
                ->where('school_id', $schoolId)
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->orderByDesc('due_date')
                ->take(5)
                ->get();

            $allActiveHomeworkIds = StudyHomework::where('school_id', $schoolId)
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->where(fn ($q) => $q->where('status', '!=', 'closed')->orWhereNull('status'))
                ->pluck('id');

            $submittedIds = $allActiveHomeworkIds->isNotEmpty()
                ? StudyHomeworkSubmission::where('student_id', $student->id)
                    ->whereIn('homework_id', $allActiveHomeworkIds)
                    ->pluck('homework_id')
                : collect();

            $pendingHomeworkCount = $allActiveHomeworkIds->diff($submittedIds)->count();
        }

        // Available online exams
        $availableOnlineExams = 0;
        if ($classId) {
            $examIds = OnlineExam::where('school_id', $schoolId)
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->whereIn('status', ['published', 'active', 'Published', 'Active'])
                ->pluck('id');

            if ($examIds->isNotEmpty()) {
                $attemptedIds = OnlineExamAttempt::where('student_id', $student->id)
                    ->whereIn('online_exam_id', $examIds)
                    ->pluck('online_exam_id');
                $availableOnlineExams = $examIds->diff($attemptedIds)->count();
            }
        }

        $pendingLeaves = StudentLeaveRequest::where('student_id', $student->id)
            ->where('status', 'pending')
            ->count();

        $notices = Notice::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('target_role', ['all', 'students', 'parents'])
            ->orderByDesc('published_date')
            ->take(5)
            ->get();

        $transportAssignment = TransportStudentAssignment::with(['route.vehicle', 'stop'])
            ->where('student_id', $student->id)
            ->where('status', 'Active')
            ->latest('id')
            ->first();

        $todayBoarding = TransportBoardingLog::where('student_id', $student->id)
            ->whereDate('date', now()->toDateString())
            ->orderByDesc('id')
            ->first();

        $canteenWallet = CanteenWallet::where('holder_type', 'student')
            ->where('holder_id', $student->id)
            ->first();

        $upcomingPtm = PtmMeeting::where('school_id', $schoolId)
            ->whereDate('meeting_date', '>=', now()->toDateString())
            ->when($classId, fn ($q) => $q->where(fn ($sq) => $sq->where('class_id', $classId)->orWhere('school_class_id', $classId)->orWhereNull('class_id')))
            ->orderBy('meeting_date')
            ->first();

        $pendingGatePasses = GatePass::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('status', 'requested')
            ->count();

        $pendingConcessions = FeeConcessionRequest::where('student_id', $student->id)
            ->where('status', FeeConcessionRequest::PENDING)
            ->count();

        $recentBehaviors = StudentBehavior::where('student_id', $student->id)
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $grantedConsentsCount = PrivacyConsent::where('student_id', $student->id)
            ->where('status', PrivacyConsent::STATUS_GRANTED)
            ->count();

        return [
            'academic' => $academic,
            'attendance' => $attendance,
            'fees' => $fees,
            'todayName' => $todayName,
            'todayTimetable' => $todayTimetable,
            'homeworks' => $homeworks,
            'pendingHomeworkCount' => $pendingHomeworkCount,
            'availableOnlineExams' => $availableOnlineExams,
            'pendingLeaves' => $pendingLeaves,
            'notices' => $notices,
            'transportAssignment' => $transportAssignment,
            'todayBoarding' => $todayBoarding,
            'canteenWallet' => $canteenWallet,
            'upcomingPtm' => $upcomingPtm,
            'pendingGatePasses' => $pendingGatePasses,
            'pendingConcessions' => $pendingConcessions,
            'recentBehaviors' => $recentBehaviors,
            'grantedConsentsCount' => $grantedConsentsCount,
        ];
    }
}
