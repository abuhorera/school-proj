<?php

namespace App\Http\Controllers;

use App\Models\BiometricLog;
use App\Models\School;
use App\Services\DashboardMetrics;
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
    public function index(Request $request, DashboardMetrics $metrics)
    {
        $school = School::with('academicSessions')->first();
        $currentSession = $school
            ? $school->academicSessions()->where('is_current', true)->orderBy('id')->first()
            : null;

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
}
