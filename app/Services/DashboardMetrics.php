<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\GatePass;
use App\Models\Income;
use App\Models\Notice;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every figure on the main dashboard, read from the database.
 *
 * The dashboard used to carry its headline numbers as literals in the Blade template — 248
 * students, ₹4,999,399 due, 2% of a 1,000-seat campus, "Setup 75% complete" — while the
 * controller computed the real values and the view ignored them. The three "AI Assistant"
 * answers were canned strings with invented figures.
 *
 * Notes on dates, which bite repeatedly in this schema:
 *  - Comparisons use whereDate(), never where('col', 'Y-m-d'). Some date columns hold
 *    "Y-m-d" (fee_payments.payment_date, attendances.date) and others "Y-m-d 00:00:00"
 *    (staff_leaves.from_date, whose model casts it), so a string compare silently matches
 *    nothing on half of them.
 *  - Trends group by DATE(col) for the same reason, and because grouping by a raw datetime
 *    would put each row in its own bucket.
 *  - Birthdays use whereMonth/whereDay rather than strftime(), which is SQLite-only.
 *
 * Every method returns zeros on an empty database rather than a placeholder, and anything
 * that cannot be computed returns null so the view can omit it instead of inventing it.
 */
class DashboardMetrics
{
    private ?CarbonInterface $today = null;

    /** Fixes "today" for the life of the instance, so one request cannot straddle midnight. */
    public function today(): CarbonInterface
    {
        return $this->today ??= Carbon::today();
    }

    // ------------------------------------------------------------------ people

    public function totalStudents(): int
    {
        return Student::where('status', 'active')->count();
    }

    public function totalStaff(): int
    {
        return Staff::where('status', 'active')->count();
    }

    /**
     * Change in active student numbers over the last 30 days against the 30 before that,
     * as a percentage. Null when there is no earlier figure to compare with — a school in
     * its first month has no growth rate, and inventing one is how "+12%" got here.
     */
    public function studentGrowthPercent(): ?float
    {
        $now = $this->today();
        $addedRecently = Student::whereDate('created_at', '>', $now->copy()->subDays(30))->count();
        $before = Student::whereDate('created_at', '<=', $now->copy()->subDays(30))->count();

        if ($before < 1) {
            return null;
        }

        return round(($addedRecently / $before) * 100, 1);
    }

    // -------------------------------------------------------------- attendance

    /**
     * Today's student attendance.
     *
     * @return array{marked: int, present: int, absent: int, rate: float|null}
     */
    public function attendanceToday(): array
    {
        $rows = Attendance::whereDate('date', $this->today())
            ->where('type', 'student')
            ->selectRaw('status, COUNT(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $marked = (int) $rows->sum();
        $present = (int) ($rows['present'] ?? 0);

        return [
            'marked' => $marked,
            'present' => $present,
            'absent' => (int) ($rows['absent'] ?? 0),
            // Null, not 0: "nothing marked yet" and "nobody came in" are different things.
            'rate' => $marked > 0 ? round(($present / $marked) * 100, 1) : null,
        ];
    }

    /**
     * Attendance rate per day for the last $days days, oldest first. One query, not one per
     * day as the controller used to do.
     *
     * @return list<array{day: string, date: string, rate: float|null}>
     */
    public function attendanceTrend(int $days = 7): array
    {
        $from = $this->today()->copy()->subDays($days - 1);

        $rows = Attendance::where('type', 'student')
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $this->today())
            ->selectRaw('DATE(date) as d, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as present', ['present'])
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        return $this->overDays($days, function (CarbonInterface $day) use ($rows) {
            $row = $rows[$day->toDateString()] ?? null;
            $total = (int) ($row->total ?? 0);

            return [
                'day' => $day->format('D'),
                'date' => $day->toDateString(),
                'rate' => $total > 0 ? round(((int) $row->present / $total) * 100, 1) : null,
            ];
        });
    }

    // ------------------------------------------------------------------ money

    /** Money taken today across every mode, fee credit included — what hit the counter. */
    public function collectedToday(): float
    {
        return $this->money(FeePayment::whereDate('payment_date', $this->today())->sum('amount_paid'));
    }

    /**
     * Of today's takings, the part that is fee payment rather than advance held as credit.
     * amount_paid = fee lines + advance, so the two are reported apart.
     */
    public function feeCollectedToday(): float
    {
        $total = $this->collectedToday();
        $advance = $this->money(FeePayment::whereDate('payment_date', $this->today())->sum('advance_amount'));

        return $this->money($total - $advance);
    }

    /** Everything still owed across every session. */
    public function feesDue(): float
    {
        return $this->money(
            StudentFeeAllocation::outstanding()->sum(DB::raw(StudentFeeAllocation::balanceSql()))
        );
    }

    /**
     * This calendar month's income less its expenses.
     *
     * Fee receipts posted to Accounts are already counted as income, so only unposted ones
     * are added — the same rule AccountsController uses, to avoid counting a receipt twice.
     *
     * @return array{income: float, expense: float, net: float}
     */
    public function netIncomeThisMonth(): array
    {
        $start = $this->today()->copy()->startOfMonth();
        $end = $this->today()->copy()->endOfMonth();

        $income = $this->money(Income::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->sum('amount'));

        if (Schema::hasColumn('fee_payments', 'accounts_posted_at')) {
            $income += $this->money(
                FeePayment::whereNull('accounts_posted_at')
                    ->whereDate('payment_date', '>=', $start)
                    ->whereDate('payment_date', '<=', $end)
                    ->sum('amount_paid')
            );
        }

        $expense = $this->money(Expense::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->sum('amount'));

        return ['income' => $this->money($income), 'expense' => $expense, 'net' => $this->money($income - $expense)];
    }

    /**
     * Fee collection per day for the last $days days, oldest first. One query.
     *
     * @return list<array{day: string, date: string, amount: float}>
     */
    public function financialTrend(int $days = 15): array
    {
        $from = $this->today()->copy()->subDays($days - 1);

        $rows = FeePayment::whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $this->today())
            ->selectRaw('DATE(payment_date) as d, SUM(amount_paid) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        return $this->overDays($days, fn (CarbonInterface $day) => [
            'day' => $day->format('d M'),
            'date' => $day->toDateString(),
            'amount' => $this->money($rows[$day->toDateString()] ?? 0),
        ]);
    }

    // ------------------------------------------------------------- staff leave

    /**
     * Staff on approved leave today, and requests still waiting.
     *
     * from_date/to_date are cast to dates and so stored as "Y-m-d 00:00:00"; whereDate is
     * what makes them comparable.
     *
     * @return array{on_leave: int, pending: int}
     */
    public function leaveToday(): array
    {
        if (!Schema::hasTable('staff_leaves')) {
            return ['on_leave' => 0, 'pending' => 0];
        }

        $today = $this->today();

        $onLeave = DB::table('staff_leaves')
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->whereDate('from_date', '<=', $today)
            ->whereDate('to_date', '>=', $today)
            ->distinct()
            ->count('staff_id');

        $pending = DB::table('staff_leaves')->whereRaw('LOWER(status) = ?', ['pending'])->count();

        return ['on_leave' => $onLeave, 'pending' => $pending];
    }

    // ---------------------------------------------------------------- capacity

    /**
     * Seats on campus, as the sum of what the sections hold — not a round number someone
     * typed. Null when no section has a capacity, in which case there is no percentage to
     * show either.
     *
     * @return array{seats: int|null, used: int, percent: float|null}
     */
    public function capacity(): array
    {
        $seats = Schema::hasColumn('sections', 'capacity')
            ? (int) DB::table('sections')->sum('capacity')
            : 0;
        $used = $this->totalStudents();

        return [
            'seats' => $seats > 0 ? $seats : null,
            'used' => $used,
            'percent' => $seats > 0 ? round(($used / $seats) * 100, 1) : null,
        ];
    }

    // ------------------------------------------------------------------ lists

    /** Visitors currently signed in. A real count, not the size of a truncated list. */
    public function visitorsInside(): int
    {
        return GatePass::where('status', 'inside')->count();
    }

    /** @return Collection<int, GatePass> */
    public function gatePasses(int $limit = 5): Collection
    {
        return GatePass::where('status', 'inside')->latest()->take($limit)->get();
    }

    /** Events from today onwards — "upcoming" was previously the oldest events on file. */
    public function upcomingEvents(int $limit = 5): Collection
    {
        return Event::whereDate('event_date', '>=', $this->today())
            ->orderBy('event_date')
            ->take($limit)
            ->get();
    }

    /** Notices already published, newest first. */
    public function notices(int $limit = 5): Collection
    {
        return Notice::where('is_active', true)
            ->whereDate('published_date', '<=', $this->today())
            ->orderByDesc('published_date')
            ->take($limit)
            ->get();
    }

    /** Students whose birthday is today. whereMonth/whereDay work on every driver. */
    public function birthdaysToday(int $limit = 5): Collection
    {
        return Student::with('latestEnrollment.schoolClass', 'latestEnrollment.section')
            ->where('status', 'active')
            ->whereNotNull('dob')
            ->whereMonth('dob', $this->today()->month)
            ->whereDay('dob', $this->today()->day)
            ->take($limit)
            ->get();
    }

    /** @return Collection<int, FeePayment> */
    public function recentPayments(int $limit = 6): Collection
    {
        return FeePayment::with('student')->latest()->take($limit)->get();
    }

    // ------------------------------------------------------------------ setup

    /**
     * What is actually configured, replacing a hard-coded "Setup 75% complete · 3 of 4 key
     * integrations configured". Each entry is a thing a person can go and fix.
     *
     * @return array{items: list<array{label: string, done: bool, hint: string}>, done: int, total: int, percent: int}
     */
    public function setupChecks(): array
    {
        $items = [
            [
                'label' => 'School details',
                'done' => (bool) (($school = \App\Models\School::first()) && $school->name && $school->code && $school->phone),
                'hint' => 'Name, code and phone number',
            ],
            [
                'label' => 'Receipt prefix',
                'done' => (bool) config('fees.receipt_prefix'),
                'hint' => 'FEE_RECEIPT_PREFIX — set it before the first receipt',
            ],
            [
                'label' => 'Bank account for challans',
                'done' => (bool) config('fees.challan_bank.account'),
                'hint' => 'FEE_CHALLAN_BANK_NAME / _ACCOUNT',
            ],
            [
                'label' => 'UPI for Scan & Pay',
                'done' => (bool) config('fees.upi.vpa'),
                'hint' => 'FEE_UPI_ID',
            ],
            [
                'label' => 'Online payment gateway',
                'done' => (bool) config('fees.gateway.webhook_secret'),
                'hint' => 'FEE_GATEWAY_WEBHOOK_SECRET — the webhook is refused without it',
            ],
            [
                'label' => 'Classes and sections',
                'done' => DB::table('sections')->exists(),
                'hint' => 'Academics > Classes',
            ],
            [
                'label' => 'Fee heads',
                'done' => DB::table('fee_heads')->exists(),
                'hint' => 'Fees > Fee Heads',
            ],
            [
                'label' => 'Students enrolled',
                'done' => $this->totalStudents() > 0,
                'hint' => 'Students > Admission',
            ],
        ];

        $done = count(array_filter(array_column($items, 'done')));
        $total = count($items);

        return [
            'items' => $items,
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
        ];
    }

    // -------------------------------------------------------------- assistant

    /**
     * The answers behind the dashboard's three question chips, computed from the database.
     *
     * These were hard-coded strings claiming 94.2% attendance across 13 classes, ₹111,000
     * collected and 248 students — figures that stayed on screen whatever the database held.
     * This is not natural-language search: three fixed questions, three real answers.
     *
     * @return array<string, string>
     */
    public function assistantAnswers(): array
    {
        $attendance = $this->attendanceToday();
        $capacity = $this->capacity();
        $month = $this->netIncomeThisMonth();
        $classes = DB::table('classes')->count();

        return [
            'attendance' => $attendance['marked'] === 0
                ? 'No student attendance has been marked today yet'
                    . ($classes > 0 ? ", across {$classes} " . \Illuminate\Support\Str::plural('class', $classes) . '.' : '.')
                : sprintf(
                    '%d of %d students marked present today (%s%%), across %d %s. %d marked absent.',
                    $attendance['present'],
                    $attendance['marked'],
                    $attendance['rate'],
                    $classes,
                    \Illuminate\Support\Str::plural('class', $classes),
                    $attendance['absent']
                ),

            'fees' => sprintf(
                'Collected today: ₹%s. This month: ₹%s in, ₹%s out, net ₹%s. Still owed across all sessions: ₹%s.',
                number_format($this->collectedToday(), 2),
                number_format($month['income'], 2),
                number_format($month['expense'], 2),
                number_format($month['net'], 2),
                number_format($this->feesDue(), 2)
            ),

            'enrollment' => $this->totalStudents() === 0
                ? 'No students are enrolled yet.'
                : sprintf(
                    '%d active %s and %d staff. %s',
                    $this->totalStudents(),
                    \Illuminate\Support\Str::plural('student', $this->totalStudents()),
                    $this->totalStaff(),
                    $capacity['seats'] === null
                        ? 'No section capacities are set, so campus use cannot be worked out.'
                        : sprintf('Using %s%% of %s seats.', $capacity['percent'], number_format($capacity['seats']))
                ),
        ];
    }

    // ----------------------------------------------------------------- helpers

    /**
     * Builds a value for each of the last $days days, oldest first, so a day with no rows
     * still appears in the series instead of shifting the chart.
     *
     * @return list<mixed>
     */
    private function overDays(int $days, callable $value): array
    {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $out[] = $value($this->today()->copy()->subDays($i));
        }

        return $out;
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }
}
