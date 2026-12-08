<?php

namespace App\Http\Controllers;

use App\Models\BiometricLog;
use App\Models\Exam;
use App\Models\School;
use App\Models\TeacherDailyReport;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PiiSanitizer;
use App\Services\DashboardMetrics;
use App\Services\Portal\StudentPortalContext;
use App\Services\TeacherExamScope;
use App\Support\ModuleAccess;
use App\Support\Permissions;
use Illuminate\Http\Request;

/**
 * The main dashboard.
 *
 * Every figure comes from DashboardMetrics, which reads the database. The view used to
 * carry its headline numbers as literals — 248 students, ₹4,999,399 due, 2% of a 1,000-seat
 * campus — while this controller computed the real ones and the Blade ignored them.
 */
class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetrics $metrics, TeacherExamScope $teacherScope, StudentPortalContext $portalContext)
    {
        $user = $request->user();
        $school = School::with('academicSessions')->first();
        $currentSession = $school
            ? $school->academicSessions()->where('is_current', true)->orderBy('id')->first()
            : null;

        if ($user && $user->isPortalUser()) {
            $schoolId = (int) ($school?->id ?? ($user->school_id ?? 1));
            $students = $portalContext->resolveAuthorizedStudents($request, $user);
            $selectedStudent = $portalContext->resolveSelectedStudent($request, $user, $students);
            $publishedExams = Exam::with('academicSession')
                ->where('school_id', $schoolId)
                ->where('is_published', true)
                ->orderBy('start_date', 'desc')
                ->get();

            $portalData = $selectedStudent
                ? $portalContext->dashboardData($selectedStudent, $schoolId)
                : null;

            return view('dashboard.student_parent', [
                'school' => $school,
                'currentSession' => $currentSession,
                'user' => $user,
                'students' => $students,
                'selectedStudent' => $selectedStudent,
                'publishedExams' => $publishedExams,
                'portalData' => $portalData,
                'notices' => $portalData['notices'] ?? $metrics->notices(),
            ]);
        }

        if ($user && $user->isTeacher()) {
            $schoolId = $school?->id ?? ($user->school_id ?? 1);
            $staffProfile = $teacherScope->staffFor($user);
            $assignments = $teacherScope->subjectAssignments($user);
            $inChargeSections = $teacherScope->inChargeSections($user);
            $activeExams = Exam::where('school_id', $schoolId)
                ->orderBy('start_date', 'desc')
                ->take(5)
                ->get();
            $todayDate = now()->toDateString();
            $todayDailyReport = $staffProfile
                ? TeacherDailyReport::with('entries')
                    ->where('school_id', $schoolId)
                    ->where('staff_id', $staffProfile->id)
                    ->whereDate('report_date', $todayDate)
                    ->first()
                : null;
            $returnedDailyReport = $staffProfile
                ? TeacherDailyReport::where('school_id', $schoolId)
                    ->where('staff_id', $staffProfile->id)
                    ->where('status', TeacherDailyReport::STATUS_RETURNED)
                    ->orderByDesc('report_date')
                    ->first()
                : null;

            return view('dashboard.teacher', [
                'school' => $school,
                'currentSession' => $currentSession,
                'user' => $user,
                'staffProfile' => $staffProfile,
                'assignments' => $assignments,
                'inChargeSections' => $inChargeSections,
                'activeExams' => $activeExams,
                'todayDailyReport' => $todayDailyReport,
                'returnedDailyReport' => $returnedDailyReport,
                'upcomingEvents' => $metrics->upcomingEvents(),
                'notices' => $metrics->notices(),
            ]);
        }

        $attendance = $metrics->attendanceToday();
        $capacity = $metrics->capacity();
        $leave = $metrics->leaveToday();
        $month = $metrics->netIncomeThisMonth();

        return view('dashboard.index', [
            'school' => $school,
            'currentSession' => $currentSession,

            // KPI cards
            'totalStudents' => $metrics->totalStudents(),
            'studentGrowth' => $metrics->studentGrowthPercent(),
            'totalStaff' => $metrics->totalStaff(),
            'attendanceMarked' => $attendance['marked'],
            'attendancePresent' => $attendance['present'],
            'attendanceRate' => $attendance['rate'],
            'collectedToday' => $metrics->collectedToday(),
            'feeCollectedToday' => $metrics->feeCollectedToday(),
            'feesDue' => $metrics->feesDue(),
            'monthIncome' => $month['income'],
            'monthExpense' => $month['expense'],
            'netIncome' => $month['net'],
            'leavesToday' => $leave['on_leave'],
            'leavesPending' => $leave['pending'],
            'capacitySeats' => $capacity['seats'],
            'capacityUsed' => $capacity['used'],
            'capacityPercent' => $capacity['percent'],
            'visitorsInside' => $metrics->visitorsInside(),

            // Charts
            'financialTrend' => $metrics->financialTrend(15),
            'attendanceTrend' => $metrics->attendanceTrend(7),

            // Lists
            'upcomingEvents' => $metrics->upcomingEvents(),
            'todayBirthdays' => $metrics->birthdaysToday(),
            'notices' => $metrics->notices(),
            'gatePasses' => $metrics->gatePasses(),
            'recentPayments' => $metrics->recentPayments(),
            'latestPunchLog' => BiometricLog::with(['device', 'staff', 'student'])->latest('punch_time')->first(),

            // Setup progress and the question chips, both computed
            'setup' => $metrics->setupChecks(),
            'assistantAnswers' => $metrics->assistantAnswers(),

            'currentTheme' => $request->cookie('erp_theme', 'executive-pro-x'),
        ]);
    }

    /**
     * AI-generated Principal Daily Morning Briefing grounded in live DashboardMetrics.
     */
    public function aiMorningBriefing(
        Request $request,
        DashboardMetrics $metrics,
        GeminiClient $gemini,
        AiUsageTracker $tracker
    ) {
        $user = $request->user();
        if (! $user || $user->isPortalUser()) {
            abort(403, 'Unauthorized.');
        }

        if (! $gemini->isAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => 'AI service is not configured or is currently disabled in Settings.',
            ], 503);
        }

        if (! $tracker->hasRemainingQuota($user)) {
            return response()->json([
                'ok' => false,
                'message' => 'Daily AI usage quota reached. Please try again tomorrow.',
            ], 429);
        }

        $attendance = $metrics->attendanceToday();
        $leave = $metrics->leaveToday();
        $capacity = $metrics->capacity();
        $canViewFees = ModuleAccess::isUnrestricted($user)
            || (Permissions::roleAllows($user->role, 'fees.view') && ModuleAccess::allows($user, 'fees', 'view'));

        $snapshot = [
            'date' => now()->format('l, d F Y'),
            'total_students' => $metrics->totalStudents(),
            'total_staff' => $metrics->totalStaff(),
            'attendance_today' => $attendance,
            'leaves_today' => $leave,
            'visitors_inside' => $metrics->visitorsInside(),
            'capacity' => $capacity,
            'upcoming_events' => $metrics->upcomingEvents(5)->map(fn ($e) => [
                'title' => PiiSanitizer::scrub((string) $e->title),
                'date' => (string) $e->event_date,
            ])->values()->all(),
            'recent_notices' => $metrics->notices(5)->map(fn ($n) => [
                'title' => PiiSanitizer::scrub((string) $n->title),
                'published_date' => (string) $n->published_date,
            ])->values()->all(),
        ];

        if ($canViewFees) {
            $month = $metrics->netIncomeThisMonth();
            $snapshot['financials'] = [
                'currency' => 'INR',
                'collected_today' => $metrics->collectedToday(),
                'fee_collected_today' => $metrics->feeCollectedToday(),
                'fees_due' => $metrics->feesDue(),
                'month_income' => $month['income'],
                'month_expense' => $month['expense'],
                'month_net' => $month['net'],
            ];
        }

        $prompt = "You are the Principal's AI Operations Assistant for a School ERP. Generate a crisp, practical Morning Briefing using ONLY the verified database metrics below.\n"
            . "CRITICAL RULES:\n"
            . "1. Never invent, extrapolate, or modify any number or date not present in the JSON.\n"
            . "2. If attendance rate is null / marked is 0, explicitly note that today's attendance has not been marked yet.\n"
            . "3. If financials is omitted from the JSON, do NOT mention fee or financial amounts.\n"
            . "4. Organize into short sections with bullet points: Campus Pulse, Operations & Notices"
            . ($canViewFees ? ", Finance Snapshot" : "")
            . ", and Top 3 Focus Items Today.\n\n"
            . "Live School Metrics JSON:\n" . json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $start = microtime(true);
        try {
            $result = $gemini->generateText($prompt, [
                'thinking_level' => 'LOW',
                'max_output_tokens' => 900,
            ]);
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            $tracker->record(
                $user,
                'dashboard',
                'morning_briefing',
                $result['model'] ?? config('services.gemini.model', 'gemini-3.5-flash-lite'),
                $result['usage'] ?? [],
                $latencyMs,
                'success'
            );

            return response()->json([
                'ok' => true,
                'briefing' => trim((string) ($result['text'] ?? '')),
                'snapshot' => $snapshot,
                'model' => $result['model'] ?? null,
                'generated_at' => now()->format('d M Y, h:i A'),
            ]);
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $tracker->record(
                $user,
                'dashboard',
                'morning_briefing',
                (string) config('services.gemini.model', 'gemini-3.5-flash-lite'),
                [],
                $latencyMs,
                'error',
                $e->getMessage()
            );

            return response()->json([
                'ok' => false,
                'message' => 'Morning briefing generation failed: ' . $e->getMessage(),
            ], 502);
        }
    }
}
