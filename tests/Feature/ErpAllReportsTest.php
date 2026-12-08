<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Payroll;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Subject;
use App\Models\User;
use App\Services\Ai\ErpAiToolbox;
use App\Services\Ai\ErpReportService;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class ErpAllReportsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    public function test_admin_can_generate_and_download_all_11_erp_reports(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 6', 'A');
        $student = $this->makeStudent(['first_name' => 'Aryan', 'last_name' => 'Mehta'], $class, $section);

        [, $masters] = $this->makeFeeGroup(['Tuition' => 4000]);
        $this->allocate($student, $masters->first());

        FeePayment::create([
            'student_id' => $student->id,
            'invoice_no' => 'RCP-RPT-1',
            'amount_paid' => 1500,
            'payment_method' => 'Cash',
            'payment_date' => now()->toDateString(),
        ]);

        Expense::create([
            'school_id' => $school->id,
            'title' => 'Water Bill',
            'category' => 'Utilities',
            'amount' => 800,
            'date' => now()->toDateString(),
        ]);

        Attendance::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'type' => 'student',
            'date' => now()->toDateString(),
            'status' => 'absent',
        ]);

        $subj = Subject::create(['school_id' => $school->id, 'name' => 'English', 'code' => 'ENG']);
        $exam = Exam::create(['school_id' => $school->id, 'session_id' => $session->id, 'name' => 'Half Yearly 2026', 'type' => 'Term Exam']);
        $sch = ExamSchedule::create([
            'exam_id' => $exam->id, 'class_id' => $class->id, 'subject_id' => $subj->id,
            'exam_date' => now()->toDateString(), 'max_marks' => 100, 'pass_marks' => 35,
        ]);
        ExamMark::create(['exam_schedule_id' => $sch->id, 'student_id' => $student->id, 'marks_obtained' => 78, 'grade' => 'B1']);

        $staff = Staff::create([
            'school_id' => $school->id, 'employee_id' => 'EMP-99', 'first_name' => 'Kiran', 'last_name' => 'Joshi',
            'designation' => 'Teacher', 'status' => 'active',
        ]);
        StaffAttendance::create([
            'school_id' => $school->id, 'staff_id' => $staff->id, 'date' => now()->toDateString(), 'status' => 'P',
        ]);
        Payroll::create([
            'school_id' => $school->id, 'month_year' => 'December 2026', 'total_staff' => 1, 'gross_amount' => 30000, 'net_total' => 28000,
        ]);

        $cat = InventoryCategory::create(['name' => 'Stationery']);
        InventoryItem::create(['category_id' => $cat->id, 'name' => 'Chalk Box', 'stock_quantity' => 2, 'reorder_level' => 10]);

        $toolbox = app(ErpAiToolbox::class);
        foreach (array_keys(ErpReportService::TYPES) as $reportType) {
            $res = $toolbox->execute($admin, 'generate_erp_report', ['report_type' => $reportType]);
            $this->assertArrayNotHasKey('error', $res, "Report {$reportType} failed");
            $this->assertSame($reportType, $res['report_type']);
            $expectedSegment = $reportType === 'income'
                ? '/school/knowledge-base/chatbot/income-report'
                : '/school/knowledge-base/chatbot/report/' . $reportType;
            $this->assertStringContainsString($expectedSegment, $res['download_url']);

            $xlsx = $this->get($res['download_url']);
            $xlsx->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsx->headers->get('Content-Type'));
            $this->assertNotEmpty($xlsx->getContent());
        }

        // Direct unified route also serves income report
        $this->get(route('school.help-center.chatbot.report', ['type' => 'income']))->assertOk();

        // Offline fallback chatbot routes report queries to clickable Excel downloads
        config(['services.gemini.enabled' => false]);
        foreach ([
            'fee defaulters report banao' => 'fee_defaulters',
            'expense report excel me do' => 'expenses',
            'monthly attendance report banao' => 'student_attendance',
            'exam result report banao' => 'exam_results',
            'payroll report banao' => 'payroll',
        ] as $prompt => $expectedType) {
            $chat = $this->postJson(route('school.help-center.chatbot.message'), ['message' => $prompt]);
            $chat->assertOk();
            $this->assertStringContainsString('/school/knowledge-base/chatbot/report/' . $expectedType, $chat->json('reply'));
        }
    }

    public function test_reports_strictly_enforce_per_module_rbac(): void
    {
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'help_center' => ['view'],
            'academics' => ['view'],
        ]));

        $toolbox = app(ErpAiToolbox::class);
        $allowed = app(ErpReportService::class)->allowedTypesFor($teacher);

        $this->assertContains('student_attendance', $allowed);
        $this->assertNotContains('fee_defaulters', $allowed);
        $this->assertNotContains('expenses', $allowed);
        $this->assertNotContains('payroll', $allowed);
        $this->assertNotContains('income', $allowed);

        $this->assertArrayHasKey('error', $toolbox->execute($teacher, 'generate_erp_report', ['report_type' => 'fee_defaulters']));
        $this->assertArrayHasKey('error', $toolbox->execute($teacher, 'generate_erp_report', ['report_type' => 'payroll']));

        $this->actingAs($teacher)
            ->get(route('school.help-center.chatbot.report', ['type' => 'fee_defaulters']))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('school.help-center.chatbot.report', ['type' => 'student_attendance']))
            ->assertOk();
    }
}
