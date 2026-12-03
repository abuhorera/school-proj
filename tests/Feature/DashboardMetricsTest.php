<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Expense;
use App\Models\GatePass;
use App\Models\Income;
use App\Models\Notice;
use App\Models\School;
use App\Models\Student;
use App\Services\DashboardMetrics;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The dashboard reads the database.
 *
 * Its headline numbers used to be literals in the Blade template — 248 students,
 * ₹4,999,399 due, "2%" of a 1,000-seat campus, "Setup 75% complete" — and the three
 * question chips answered with hard-coded strings quoting 94.2% attendance and ₹111,000
 * collected. Those stayed on screen whatever the database held, including nothing at all.
 */
class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function metrics(): DashboardMetrics
    {
        return app(DashboardMetrics::class);
    }

    // ------------------------------------------------- the empty database

    public function test_an_empty_database_reads_as_zero_everywhere()
    {
        $this->makeSchool();
        $m = $this->metrics();

        $this->assertSame(0, $m->totalStudents());
        $this->assertSame(0, $m->totalStaff());
        $this->assertSame(0.0, $m->collectedToday());
        $this->assertSame(0.0, $m->feesDue());
        $this->assertSame(0, $m->visitorsInside());
        $this->assertNull($m->studentGrowthPercent(), 'no history means no growth rate, not a made-up one');
        $this->assertNull($m->attendanceToday()['rate'], 'nothing marked is not the same as nobody present');
        $this->assertNull($m->capacity()['percent'], 'no section capacity means no percentage');
        $this->assertSame(['on_leave' => 0, 'pending' => 0], $m->leaveToday());
        $this->assertSame(0.0, $m->netIncomeThisMonth()['net']);
    }

    public function test_the_page_renders_on_an_empty_database_without_inventing_figures()
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        foreach (['248', '4,999,399', '94.2', '111,000', 'Setup 75% complete', '248/1000'] as $ghost) {
            $this->assertStringNotContainsString($ghost, $html, "the old hard-coded value {$ghost} is still on the page");
        }

        $this->assertStringContainsString('Not marked yet', $html);
    }

    // --------------------------------------------------------- real figures

    public function test_student_and_capacity_figures_come_from_the_database()
    {
        [$class, $section] = $this->makeClassWithSection('Class 5', 'A');
        DB::table('sections')->where('id', $section->id)->update(['capacity' => 40]);
        $this->makeStudent([], $class, $section);
        $this->makeStudent([], $class, $section);

        $m = $this->metrics();

        $this->assertSame(2, $m->totalStudents());
        $this->assertSame(40, $m->capacity()['seats'], 'seats are the sum of section capacities, not a round 1000');
        $this->assertSame(5.0, $m->capacity()['percent']);
    }

    public function test_attendance_today_counts_present_separately_from_marked()
    {
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection();
        $a = $this->makeStudent([], $class, $section);
        $b = $this->makeStudent([], $class, $section);
        $c = $this->makeStudent([], $class, $section);

        foreach ([[$a, 'present'], [$b, 'present'], [$c, 'absent']] as [$student, $status]) {
            Attendance::create([
                'school_id' => $school->id, 'student_id' => $student->id,
                'type' => 'student', 'date' => Carbon::today()->toDateString(), 'status' => $status,
            ]);
        }

        $today = $this->metrics()->attendanceToday();

        $this->assertSame(3, $today['marked']);
        $this->assertSame(2, $today['present']);
        $this->assertSame(1, $today['absent']);
        $this->assertSame(66.7, $today['rate']);
    }

    public function test_fee_figures_separate_collection_from_advance_credit()
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000], 'Term 1');
        $fee = $this->allocate($student, $masters[0]);

        $this->actingAsAdmin();
        $this->post(route('fees.pay'), [
            'student_id' => $student->id,
            'payment_mode' => 'Cash',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'fees' => [['item_id' => $fee->id, 'amount' => 4000]],
            'tendered' => 4500,
            'advance' => 500,
        ])->assertSessionHasNoErrors();

        $m = $this->metrics();

        $this->assertSame(4500.0, $m->collectedToday(), 'money through the counter');
        $this->assertSame(4000.0, $m->feeCollectedToday(), 'the part that is fee, not credit held');
        $this->assertSame(1000.0, $m->feesDue());
    }

    public function test_staff_leave_today_is_counted_despite_the_date_cast()
    {
        $school = $this->makeSchool();
        $staff = DB::table('staff')->insertGetId([
            'school_id' => $school->id, 'employee_id' => 'E1', 'first_name' => 'A', 'last_name' => 'B',
            'designation' => 'Teacher', 'department' => 'General',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $type = DB::table('leave_types')->insertGetId([
            'school_id' => $school->id, 'name' => 'Casual Leave', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // StaffLeave casts these, so they land as "Y-m-d 00:00:00"; a string compare misses them.
        \App\Models\StaffLeave::create([
            'school_id' => $school->id, 'staff_id' => $staff, 'leave_type_id' => $type,
            'from_date' => Carbon::today()->subDay(), 'to_date' => Carbon::today()->addDay(),
            'days_count' => 3, 'reason' => 'x', 'status' => 'Approved',
        ]);
        \App\Models\StaffLeave::create([
            'school_id' => $school->id, 'staff_id' => $staff, 'leave_type_id' => $type,
            'from_date' => Carbon::today()->addWeek(), 'to_date' => Carbon::today()->addWeek(),
            'days_count' => 1, 'reason' => 'y', 'status' => 'Pending',
        ]);

        $this->assertSame(['on_leave' => 1, 'pending' => 1], $this->metrics()->leaveToday());
    }

    public function test_net_income_is_this_months_income_less_expenses()
    {
        $school = $this->makeSchool();
        $head = DB::table('income_heads')->insertGetId(['school_id' => $school->id, 'name' => 'Donations', 'created_at' => now(), 'updated_at' => now()]);
        Income::create(['school_id' => $school->id, 'income_head_id' => $head, 'name' => 'Donation', 'amount' => 9000, 'date' => Carbon::today()]);
        Expense::create(['school_id' => $school->id, 'title' => 'Power', 'amount' => 3500, 'date' => Carbon::today()]);
        // Last month must not leak into this month's figure.
        Income::create(['school_id' => $school->id, 'income_head_id' => $head, 'name' => 'Old', 'amount' => 500, 'date' => Carbon::today()->subMonthNoOverflow()->startOfMonth()]);

        $month = $this->metrics()->netIncomeThisMonth();

        $this->assertSame(9000.0, $month['income']);
        $this->assertSame(3500.0, $month['expense']);
        $this->assertSame(5500.0, $month['net']);
    }

    // ---------------------------------------------------------------- lists

    public function test_upcoming_events_are_in_the_future_not_the_oldest_on_file()
    {
        $school = $this->makeSchool();
        Event::create(['school_id' => $school->id, 'title' => 'Long past', 'description' => 'x', 'event_date' => Carbon::today()->subYear()]);
        Event::create(['school_id' => $school->id, 'title' => 'Next week', 'description' => 'x', 'event_date' => Carbon::today()->addWeek()]);

        $titles = $this->metrics()->upcomingEvents()->pluck('title')->all();

        $this->assertSame(['Next week'], $titles);
    }

    public function test_notices_published_in_the_future_are_not_shown_yet()
    {
        $school = $this->makeSchool();
        Notice::create(['school_id' => $school->id, 'title' => 'Live', 'description' => 'x', 'published_date' => Carbon::today(), 'is_active' => true]);
        Notice::create(['school_id' => $school->id, 'title' => 'Scheduled', 'description' => 'x', 'published_date' => Carbon::today()->addWeek(), 'is_active' => true]);
        Notice::create(['school_id' => $school->id, 'title' => 'Archived', 'description' => 'x', 'published_date' => Carbon::today(), 'is_active' => false]);

        $this->assertSame(['Live'], $this->metrics()->notices()->pluck('title')->all());
    }

    public function test_visitors_inside_is_a_count_not_the_length_of_a_capped_list()
    {
        $school = $this->makeSchool();
        for ($i = 0; $i < 7; $i++) {
            GatePass::create([
                'school_id' => $school->id, 'pass_number' => "GP-{$i}",
                'visitor_name' => "V{$i}", 'purpose' => 'Meeting', 'person_to_meet' => 'Office',
                'status' => 'inside', 'in_time' => now(),
            ]);
        }

        $this->assertSame(7, $this->metrics()->visitorsInside());
        $this->assertCount(5, $this->metrics()->gatePasses(), 'the list stays capped for display');
    }

    public function test_birthdays_match_the_day_without_sqlite_only_sql()
    {
        [$class, $section] = $this->makeClassWithSection();
        $this->makeStudent(['dob' => Carbon::today()->subYears(10)->toDateString()], $class, $section);
        $this->makeStudent(['dob' => Carbon::today()->addDays(3)->subYears(9)->toDateString()], $class, $section);

        $this->assertCount(1, $this->metrics()->birthdaysToday());
    }

    // --------------------------------------------------------------- trends

    public function test_the_trends_cover_every_day_including_ones_with_no_records()
    {
        $this->makeSchool();

        $financial = $this->metrics()->financialTrend(15);
        $attendance = $this->metrics()->attendanceTrend(7);

        $this->assertCount(15, $financial);
        $this->assertCount(7, $attendance);
        $this->assertSame(Carbon::today()->toDateString(), end($financial)['date'], 'oldest first, today last');
        $this->assertSame(0.0, $financial[0]['amount']);
        $this->assertNull($attendance[0]['rate']);
    }

    public function test_the_financial_trend_buckets_payments_by_day()
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000], 'Term 1');
        $fee = $this->allocate($student, $masters[0]);

        $this->actingAsAdmin();
        $this->post(route('fees.pay'), [
            'student_id' => $student->id, 'payment_mode' => 'Cash',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'fees' => [['item_id' => $fee->id, 'amount' => 1500]],
        ])->assertSessionHasNoErrors();

        $trend = collect($this->metrics()->financialTrend(15))->keyBy('date');

        $this->assertSame(1500.0, $trend[Carbon::today()->toDateString()]['amount']);
        $this->assertSame(0.0, $trend[Carbon::today()->subDays(3)->toDateString()]['amount']);
    }

    // ---------------------------------------------------------------- setup

    public function test_setup_progress_reflects_what_is_actually_configured()
    {
        $this->makeSchool();
        config(['fees.upi.vpa' => null, 'fees.challan_bank.account' => null, 'fees.gateway.webhook_secret' => null]);

        $before = $this->metrics()->setupChecks();
        $this->assertSame(0, collect($before['items'])->firstWhere('label', 'UPI for Scan & Pay')['done'] ? 1 : 0);

        config(['fees.upi.vpa' => 'school@upi']);

        $after = app(DashboardMetrics::class)->setupChecks();
        $this->assertTrue(collect($after['items'])->firstWhere('label', 'UPI for Scan & Pay')['done']);
        $this->assertGreaterThan($before['done'], $after['done'], 'configuring something must move the number');
        $this->assertSame($after['total'], count($after['items']));
    }

    // ------------------------------------------------------------ assistant

    public function test_the_question_chips_answer_from_the_database()
    {
        $this->makeSchool();
        $answers = $this->metrics()->assistantAnswers();

        $this->assertStringContainsString('No student attendance has been marked today', $answers['attendance']);
        $this->assertStringContainsString('No students are enrolled yet', $answers['enrollment']);
        $this->assertStringContainsString('₹0.00', $answers['fees']);

        foreach ($answers as $answer) {
            $this->assertStringNotContainsString('94.2', $answer);
            $this->assertStringNotContainsString('248', $answer);
            $this->assertStringNotContainsString('111,000', $answer);
        }
    }

    public function test_the_attendance_answer_reports_the_real_rate()
    {
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection();
        $student = $this->makeStudent([], $class, $section);
        Attendance::create([
            'school_id' => $school->id, 'student_id' => $student->id,
            'type' => 'student', 'date' => Carbon::today()->toDateString(), 'status' => 'present',
        ]);

        $answer = $this->metrics()->assistantAnswers()['attendance'];

        $this->assertStringContainsString('1 of 1 students marked present today (100%)', $answer);
    }
}
