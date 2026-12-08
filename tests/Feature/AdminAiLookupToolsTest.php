<?php

namespace Tests\Feature;

use App\Models\AdmissionEnquiry;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Complaint;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\GatePass;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\HostelRoomType;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\InventoryCategory;
use App\Models\InventoryIssuedItem;
use App\Models\InventoryItem;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Models\StaffLeave;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\TransportRoute;
use App\Models\TransportStudentAssignment;
use App\Models\User;
use App\Services\Ai\ErpAiToolbox;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AdminAiLookupToolsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function enableGemini(): void
    {
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'test-admin-tools-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.daily_user_token_limit' => 50000,
        ]);
    }

    public function test_chatbot_looks_up_student_parents_without_exposing_phone_pii(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 7', 'A');

        $rehan = $this->makeStudent([
            'first_name' => 'Rehan',
            'last_name' => 'Khan',
            'admission_no' => 'ADM-REHAN-01',
        ], $class, $section);

        $rehan->guardian->update([
            'father_name' => 'Salim Khan',
            'mother_name' => 'Amina Khan',
            'father_phone' => '9876543210',
        ]);

        // 1. Direct toolbox check
        $toolbox = app(ErpAiToolbox::class);
        $direct = $toolbox->execute($admin, 'search_student_profile', ['query' => 'rehan khan']);
        $this->assertSame(1, $direct['count']);
        $this->assertSame('Salim Khan', $direct['matches'][0]['father_name']);
        $this->assertSame('Amina Khan', $direct['matches'][0]['mother_name']);
        $this->assertArrayNotHasKey('father_phone', $direct['matches'][0]);

        // 2. End-to-end chatbot function calling loop
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'search_student_profile',
                                    'args' => ['query' => 'rehan khan'],
                                ],
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 15, 'totalTokenCount' => 55],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'text' => 'Rehan Khan (Class 7 - A) ke pita ka naam Salim Khan aur maa ka naam Amina Khan hai.',
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 70, 'candidatesTokenCount' => 25, 'totalTokenCount' => 95],
                ], 200),
        ]);

        $res = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'rehan khan ke parents ka naam kya hai',
        ]);

        $res->assertOk();
        $this->assertStringContainsString('Salim Khan', $res->json('reply'));
        $this->assertStringContainsString('Amina Khan', $res->json('reply'));

        // Teacher without students permission cannot look up student/guardian details
        ModuleAccess::flush();
        $restrictedTeacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($restrictedTeacher, Modules::expandGrants(['help_center' => ['view']]));
        $denied = $toolbox->execute($restrictedTeacher, 'search_student_profile', ['query' => 'rehan khan']);
        $this->assertArrayHasKey('error', $denied);
    }

    public function test_attendance_and_fee_lookup_tools_return_accurate_records_and_enforce_fee_rbac(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 9', 'A');

        $student = $this->makeStudent([
            'first_name' => 'Kabir',
            'last_name' => 'Verma',
            'admission_no' => 'ADM-KABIR-9',
        ], $class, $section);

        Attendance::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'type' => 'student',
            'date' => now()->toDateString(),
            'status' => 'absent',
            'remarks' => 'Fever',
        ]);

        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 5000]);
        $alloc = $this->allocate($student, $masters->first());

        FeePayment::create([
            'student_id' => $student->id,
            'allocation_id' => $alloc->id,
            'invoice_no' => 'INV-TEST-101',
            'amount_paid' => 2000,
            'payment_method' => 'UPI',
            'payment_date' => now()->toDateString(),
        ]);
        $alloc->update(['paid_amount' => 2000, 'status' => 'partial']);

        $toolbox = app(ErpAiToolbox::class);

        $absent = $toolbox->execute($admin, 'get_absent_students_today', ['class_name' => 'Class 9']);
        $this->assertSame(1, $absent['absent_count']);
        $this->assertSame('Kabir Verma', $absent['students'][0]['full_name']);

        $attSummary = $toolbox->execute($admin, 'get_student_attendance_summary', ['query' => 'Kabir']);
        $this->assertSame(1, $attSummary['matches'][0]['absent_days']);
        $this->assertSame(0.0, (float) $attSummary['matches'][0]['attendance_percent']);

        $dues = $toolbox->execute($admin, 'get_student_fee_dues', ['query' => 'Kabir']);
        $this->assertSame(3000.0, (float) $dues['matches'][0]['total_outstanding']);

        $defaulters = $toolbox->execute($admin, 'get_fee_defaulters_list', ['class_name' => 'Class 9']);
        $this->assertSame(1, $defaulters['total_defaulters']);
        $this->assertSame(3000.0, (float) $defaulters['defaulters'][0]['total_due']);

        $byMode = $toolbox->execute($admin, 'get_collection_by_mode', []);
        $this->assertSame(2000.0, (float) $byMode['total_collected']);
        $this->assertSame('UPI', $byMode['by_payment_method'][0]['mode']);

        // Teacher without fee permissions is blocked from all new fee lookup tools
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants(['academics' => ['view'], 'students' => ['view']]));

        $declaredNames = array_column($toolbox->declarationsFor($teacher), 'name');
        $this->assertNotContains('get_student_fee_dues', $declaredNames);
        $this->assertNotContains('get_fee_defaulters_list', $declaredNames);
        $this->assertNotContains('get_collection_by_mode', $declaredNames);
        $this->assertArrayHasKey('error', $toolbox->execute($teacher, 'get_student_fee_dues', ['query' => 'Kabir']));
    }

    public function test_hr_exam_front_office_transport_hostel_and_inventory_tools_work(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 10', 'A');

        $staff = Staff::create([
            'school_id' => $school->id,
            'employee_id' => 'EMP-501',
            'first_name' => 'Meera',
            'last_name' => 'Sharma',
            'designation' => 'Senior Physics Teacher',
            'department' => 'Science',
            'status' => 'active',
        ]);

        $leaveType = LeaveType::create([
            'school_id' => $school->id,
            'name' => 'Casual Leave',
            'type' => 'Paid',
        ]);

        StaffLeave::create([
            'school_id' => $school->id,
            'staff_id' => $staff->id,
            'leave_type_id' => $leaveType->id,
            'from_date' => now()->addDay()->toDateString(),
            'to_date' => now()->addDays(2)->toDateString(),
            'days_count' => 2,
            'reason' => 'Family function',
            'status' => 'Pending',
        ]);

        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Physics', 'code' => 'PHY']);
        $slot = TimeSlot::create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'start_time' => '08:00:00',
            'end_time' => '08:45:00',
        ]);
        Timetable::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'day_of_week' => 'Monday',
            'time_slot_id' => $slot->id,
            'subject_id' => $subject->id,
            'teacher_id' => $staff->id,
            'room_number' => '102',
        ]);

        $student = $this->makeStudent([
            'first_name' => 'Ananya',
            'last_name' => 'Rao',
            'admission_no' => 'ADM-ANA-10',
        ], $class, $section);

        $exam = Exam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'name' => 'Pre-Board 2026',
            'type' => 'Final Exam',
            'is_published' => true,
        ]);
        $schedule = ExamSchedule::create([
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->toDateString(),
            'max_marks' => 100,
            'pass_marks' => 35,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'marks_obtained' => 92,
            'grade' => 'A1',
        ]);

        AdmissionEnquiry::create([
            'school_id' => $school->id,
            'name' => 'Riya Prospect',
            'phone' => '9111222333',
            'class_applying_for' => 'Class 6',
            'status' => 'New',
        ]);
        Complaint::create([
            'school_id' => $school->id,
            'complaint_by' => 'Parent',
            'complaint_type' => 'Transport',
            'date' => now()->toDateString(),
            'description' => 'Bus delay on Route 2',
            'status' => 'Pending',
        ]);
        GatePass::create([
            'school_id' => $school->id,
            'pass_number' => 'GP-900',
            'visitor_name' => 'Suresh Visitor',
            'purpose' => 'Principal Meeting',
            'in_time' => now(),
            'status' => 'inside',
        ]);

        $route = TransportRoute::create([
            'route_title' => 'North City Express',
            'start_point' => 'Sector 10',
            'end_point' => 'School Gate',
            'fare' => 1200,
        ]);
        TransportStudentAssignment::create([
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
            'start_date' => now()->toDateString(),
            'status' => 'Active',
        ]);

        $hostel = Hostel::create(['name' => 'Boys & Girls Residency', 'type' => 'Mixed']);
        $roomType = HostelRoomType::create(['name' => 'Twin Sharing', 'fare' => 4000]);
        $room = HostelRoom::create(['hostel_id' => $hostel->id, 'room_type_id' => $roomType->id, 'room_number' => 'H-204', 'capacity' => 2]);
        HostelAllocation::create(['hostel_room_id' => $room->id, 'student_id' => $student->id, 'status' => 'Active']);

        $cat = InventoryCategory::create(['name' => 'Sports']);
        $item = InventoryItem::create(['category_id' => $cat->id, 'name' => 'Cricket Kit', 'stock_quantity' => 5]);
        InventoryIssuedItem::create([
            'inventory_item_id' => $item->id,
            'issued_to_type' => 'staff',
            'issued_to_name' => 'Meera Sharma',
            'quantity' => 1,
            'issue_date' => now()->toDateString(),
            'status' => 'Issued',
        ]);

        $toolbox = app(ErpAiToolbox::class);

        $staffRes = $toolbox->execute($admin, 'search_staff_profile', ['query' => 'Meera']);
        $this->assertSame('Senior Physics Teacher', $staffRes['matches'][0]['designation']);
        $this->assertContains('Physics', $staffRes['matches'][0]['assigned_subjects']);

        $leavesRes = $toolbox->execute($admin, 'get_pending_leave_requests', []);
        $this->assertSame(1, $leavesRes['pending_count']);
        $this->assertSame('Casual Leave', $leavesRes['requests'][0]['leave_type']);

        $ttRes = $toolbox->execute($admin, 'get_teacher_timetable_or_load', ['query' => 'Meera']);
        $this->assertSame(1, $ttRes['total_weekly_periods']);

        $marksRes = $toolbox->execute($admin, 'get_student_exam_marks', ['query' => 'Ananya']);
        $this->assertSame(92.0, (float) $marksRes['matches'][0]['exams'][0]['percentage']);

        $classRes = $toolbox->execute($admin, 'get_class_result_summary', ['class_name' => 'Class 10']);
        $this->assertSame(100.0, (float) $classRes['pass_percent']);
        $this->assertSame('Ananya Rao', $classRes['top_performers'][0]['student_name']);

        $frontRes = $toolbox->execute($admin, 'get_admission_enquiries_and_complaints', []);
        $this->assertSame('Riya Prospect', $frontRes['pending_admission_enquiries'][0]['name']);
        $this->assertSame('Suresh Visitor', $frontRes['visitors_inside_campus'][0]['visitor_name']);

        $thRes = $toolbox->execute($admin, 'get_student_transport_or_hostel', ['query' => 'Ananya']);
        $this->assertSame('North City Express', $thRes['student_matches'][0]['transport']['route_title']);
        $this->assertSame('H-204', $thRes['student_matches'][0]['hostel']['room_number']);

        $invRes = $toolbox->execute($admin, 'get_issued_inventory_and_lab_items', ['query' => 'Cricket']);
        $this->assertSame('Cricket Kit', $invRes['issued_inventory_items'][0]['item_name']);
    }

    public function test_four_hindi_admin_questions_have_exact_tool_support(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$classA, $secA] = $this->makeClassWithSection('Class 6', 'A');
        [$classB, $secB] = $this->makeClassWithSection('Class 8', 'A');

        $toolbox = app(ErpAiToolbox::class);

        // Q1: Absent students when unmarked vs marked
        $unmarked = $toolbox->execute($admin, 'get_absent_students_today', []);
        $this->assertFalse($unmarked['attendance_marked_today']);
        $this->assertSame(0, $unmarked['total_marked_today']);

        $stA = $this->makeStudent(['first_name' => 'Aman'], $classA, $secA);
        $stB = $this->makeStudent(['first_name' => 'Neha'], $classB, $secB);
        Attendance::create([
            'school_id' => $school->id,
            'student_id' => $stA->id,
            'type' => 'student',
            'date' => now()->toDateString(),
            'status' => 'absent',
        ]);
        $marked = $toolbox->execute($admin, 'get_absent_students_today', []);
        $this->assertTrue($marked['attendance_marked_today']);
        $this->assertSame(1, $marked['absent_count']);

        // Q2: Pending fee specifically for this month vs prior overdue
        [, $masters] = $this->makeFeeGroup(['Monthly Tuition' => 3500, 'Prev Month Fee' => 2000]);
        $masters[0]->update(['due_date' => now()->toDateString()]);
        $masters[1]->update(['due_date' => now()->subMonths(2)->toDateString()]);
        $this->allocate($stA, $masters[0]);
        $this->allocate($stB, $masters[1]);

        $feeRes = $toolbox->execute($admin, 'get_fee_summary', []);
        $this->assertSame(3500.0, (float) $feeRes['pending_fees_breakdown']['fees_due_this_month']);
        $this->assertSame(2000.0, (float) $feeRes['pending_fees_breakdown']['overdue_from_previous_months']);
        $this->assertSame(5500.0, (float) $feeRes['fees_due']);

        // Q3: Weakest class result when class_name is omitted
        $subj = Subject::create(['school_id' => $school->id, 'name' => 'Math', 'code' => 'MTH']);
        $exam = Exam::create(['school_id' => $school->id, 'session_id' => $session->id, 'name' => 'Unit Test 1', 'type' => 'Unit Test']);
        $schA = ExamSchedule::create([
            'exam_id' => $exam->id, 'class_id' => $classA->id, 'subject_id' => $subj->id,
            'exam_date' => now()->toDateString(), 'max_marks' => 100, 'pass_marks' => 35,
        ]);
        $schB = ExamSchedule::create([
            'exam_id' => $exam->id, 'class_id' => $classB->id, 'subject_id' => $subj->id,
            'exam_date' => now()->toDateString(), 'max_marks' => 100, 'pass_marks' => 35,
        ]);
        ExamMark::create(['exam_schedule_id' => $schA->id, 'student_id' => $stA->id, 'marks_obtained' => 30, 'grade' => 'F']);
        ExamMark::create(['exam_schedule_id' => $schB->id, 'student_id' => $stB->id, 'marks_obtained' => 85, 'grade' => 'A']);

        $rankRes = $toolbox->execute($admin, 'get_class_result_summary', []);
        $this->assertSame('Class 6', $rankRes['weakest_class']['class_name']);
        $this->assertSame('Class 8', $rankRes['strongest_class']['class_name']);

        // Q4: Specifically teachers on leave today vs non-teaching staff
        $teacher = Staff::create([
            'school_id' => $school->id, 'employee_id' => 'EMP-T1', 'first_name' => 'Ritu', 'last_name' => 'Verma',
            'designation' => 'Math Teacher', 'status' => 'active',
        ]);
        $clerk = Staff::create([
            'school_id' => $school->id, 'employee_id' => 'EMP-C1', 'first_name' => 'Mohan', 'last_name' => 'Das',
            'designation' => 'Office Clerk', 'status' => 'active',
        ]);
        $lt = LeaveType::create(['school_id' => $school->id, 'name' => 'Sick Leave', 'type' => 'Paid']);
        StaffLeave::create([
            'school_id' => $school->id, 'staff_id' => $teacher->id, 'leave_type_id' => $lt->id,
            'from_date' => now()->toDateString(), 'to_date' => now()->toDateString(),
            'days_count' => 1, 'reason' => 'Cold', 'status' => 'Approved',
        ]);
        StaffLeave::create([
            'school_id' => $school->id, 'staff_id' => $clerk->id, 'leave_type_id' => $lt->id,
            'from_date' => now()->toDateString(), 'to_date' => now()->toDateString(),
            'days_count' => 1, 'reason' => 'Personal', 'status' => 'Approved',
        ]);

        $leaveRes = $toolbox->execute($admin, 'get_staff_and_leave_summary', []);
        $this->assertSame(1, $leaveRes['leaves_today']['teachers_on_leave']);
        $this->assertSame(2, $leaveRes['leaves_today']['on_leave']);
        $this->assertSame(1, $leaveRes['leaves_today']['other_staff_on_leave']);
    }

    public function test_erp_manual_guides_student_id_card_printing_with_exact_19_modules_path(): void
    {
        $admin = $this->actingAsAdmin();
        $toolbox = app(ErpAiToolbox::class);

        $guide = $toolbox->execute($admin, 'get_erp_how_to_guide', [
            'topic' => 'students id card kaise print kar sakte hai',
        ]);

        $this->assertSame('id_cards', $guide['id']);
        $this->assertStringContainsString('MODULES (19)', $guide['sidebar_path']);
        $this->assertStringContainsString('ID Cards', $guide['sidebar_path']);
        $this->assertStringContainsString('Student ID Cards', $guide['sidebar_path']);
        $this->assertStringContainsString('Print Preview', implode(' ', $guide['steps']));
        $this->assertStringContainsString('Download PDF', implode(' ', $guide['steps']));

        // Verify rule-based / fallback chatbot also returns the exact ID Card path (not enrollment strength)
        config(['services.gemini.enabled' => false]);
        $chatRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'students id card kaise print kar sakte hai',
        ]);
        $chatRes->assertOk();
        $reply = $chatRes->json('reply');
        $this->assertStringContainsString('MODULES (19)', $reply);
        $this->assertStringContainsString('ID Cards', $reply);
        $this->assertStringContainsString('Student ID Cards', $reply);
    }

    public function test_income_report_tool_and_xlsx_download_avoid_double_counting_and_enforce_rbac(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection('Class 7', 'A');
        $student = $this->makeStudent(['first_name' => 'Zoya'], $class, $section);

        $head = IncomeHead::create(['school_id' => $school->id, 'name' => 'Donations']);
        Income::create([
            'school_id' => $school->id,
            'income_head_id' => $head->id,
            'name' => 'Alumni Donation',
            'invoice_no' => 'INC-1001',
            'date' => now()->toDateString(),
            'amount' => 15000,
            'payment_method' => 'Bank',
        ]);

        // Unposted fee receipt (counted in combined income)
        FeePayment::create([
            'student_id' => $student->id,
            'invoice_no' => 'FEE-UNPOSTED-1',
            'amount_paid' => 5000,
            'payment_method' => 'UPI',
            'payment_date' => now()->toDateString(),
        ]);

        // Already posted to Accounts (excluded from unposted add-on to prevent double counting)
        $postedFee = FeePayment::create([
            'student_id' => $student->id,
            'invoice_no' => 'FEE-POSTED-2',
            'amount_paid' => 2000,
            'payment_method' => 'Cash',
            'payment_date' => now()->toDateString(),
        ]);
        $postedFee->accounts_posted_at = now();
        $postedFee->save();

        Expense::create([
            'school_id' => $school->id,
            'title' => 'Electricity Bill',
            'category' => 'Utilities',
            'amount' => 3000,
            'date' => now()->toDateString(),
        ]);

        $toolbox = app(ErpAiToolbox::class);
        $report = $toolbox->execute($admin, 'generate_income_report', []);

        $this->assertSame(15000.0, (float) $report['summary']['accounts_income_total']);
        $this->assertSame(7000.0, (float) $report['summary']['fee_collection_total']);
        $this->assertSame(5000.0, (float) $report['summary']['unposted_fee_collection']);
        $this->assertSame(20000.0, (float) $report['summary']['combined_total_income']);
        $this->assertSame(3000.0, (float) $report['summary']['total_expenses']);
        $this->assertSame(17000.0, (float) $report['summary']['net_surplus']);
        $this->assertSame('Donations', $report['income_by_head'][0]['head']);
        $this->assertStringContainsString('/school/knowledge-base/chatbot/income-report', $report['download_url']);

        // Chatbot offline fallback also answers "income report banao" with summary + download link
        config(['services.gemini.enabled' => false]);
        $chatRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'income report banao',
        ]);
        $chatRes->assertOk();
        $this->assertStringContainsString('20,000.00', $chatRes->json('reply'));
        $this->assertStringContainsString('/school/knowledge-base/chatbot/income-report', $chatRes->json('reply'));

        // Even when Gemini calls generate_income_report and forgets markdown_link in prose, controller appends it
        $this->enableGemini();
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'generate_income_report',
                                    'args' => (object) [],
                                ],
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 15, 'totalTokenCount' => 55],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'text' => 'Is mahine ki combined income ₹20,000.00 aur net balance ₹17,000.00 hai.',
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 80, 'candidatesTokenCount' => 30, 'totalTokenCount' => 110],
                ], 200),
        ]);

        $aiRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'income report banao',
        ]);
        $aiRes->assertOk();
        $this->assertStringContainsString('Download Income Report (.xlsx)', $aiRes->json('reply'));
        $this->assertStringContainsString('/school/knowledge-base/chatbot/income-report', $aiRes->json('reply'));

        // Both chatbot & floating popup JS support &amp; (semicolon) in query-string download URLs
        $this->get(route('school.help-center.chatbot'))->assertOk()->assertSee('=&;%+]+', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('=&;%+]+', false);

        // Download .xlsx works for admin
        $xlsxRes = $this->get(route('school.help-center.chatbot.income-report'));
        $xlsxRes->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsxRes->headers->get('Content-Type'));
        $this->assertNotEmpty($xlsxRes->getContent());

        // Non-accounts, non-fee teacher is strictly blocked from tool & download
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants(['help_center' => ['view'], 'academics' => ['view']]));

        $this->assertNotContains('generate_income_report', array_column($toolbox->declarationsFor($teacher), 'name'));
        $this->assertArrayHasKey('error', $toolbox->execute($teacher, 'generate_income_report', []));
        $this->actingAs($teacher)->get(route('school.help-center.chatbot.income-report'))->assertForbidden();
    }

    public function test_directory_and_detail_tools_for_students_staff_classes_exams_and_library(): void
    {
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 8', 'A');

        $st1 = $this->makeStudent(['first_name' => 'Ayaan', 'last_name' => 'Malik', 'admission_no' => 'ADM-L1'], $class, $section);
        $st2 = $this->makeStudent(['first_name' => 'Diya', 'last_name' => 'Kapoor', 'admission_no' => 'ADM-L2'], $class, $section);

        $teacherStaff = Staff::create([
            'school_id' => $school->id,
            'employee_id' => 'EMP-L1',
            'first_name' => 'Nisha',
            'last_name' => 'Verma',
            'designation' => 'English Teacher',
            'department' => 'Humanities',
            'status' => 'active',
        ]);

        $subject = Subject::create(['school_id' => $school->id, 'name' => 'English Literature', 'code' => 'ENG-8']);
        ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacherStaff->id,
        ]);

        $exam = Exam::create(['school_id' => $school->id, 'session_id' => $session->id, 'name' => 'Annual 2026', 'type' => 'Final Exam']);
        ExamSchedule::create([
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->addDays(5)->toDateString(),
            'room_no' => 'Hall A',
            'max_marks' => 100,
            'pass_marks' => 35,
        ]);

        DB::table('library_books')->insert([
            'title' => 'NCERT Science Class 8',
            'author' => 'NCERT',
            'book_no' => 'LIB-101',
            'rack_no' => 'R-2',
            'quantity' => 10,
            'available_quantity' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $toolbox = app(ErpAiToolbox::class);

        $stList = $toolbox->execute($admin, 'list_students', ['class_name' => 'Class 8']);
        $this->assertSame(2, $stList['total_matching']);
        $this->assertSame('Ayaan Malik', $stList['students'][0]['full_name']);

        // Typo "stunedents ka naam batao" still lists students accurately in offline fallback
        config(['services.gemini.enabled' => false]);
        $chat = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'stunedents ka naam batao',
        ]);
        $chat->assertOk();
        $this->assertStringContainsString('Ayaan Malik', $chat->json('reply'));
        $this->assertStringContainsString('Diya Kapoor', $chat->json('reply'));

        $staffList = $toolbox->execute($admin, 'list_staff', ['teachers_only' => true]);
        $this->assertSame(1, $staffList['total_matching']);
        $this->assertSame('Nisha Verma', $staffList['staff'][0]['full_name']);

        $clsList = $toolbox->execute($admin, 'list_classes_and_subjects', ['class_name' => 'Class 8']);
        $this->assertSame(1, $clsList['total_classes']);
        $this->assertContains('English Literature', $clsList['classes'][0]['subjects']);
        $this->assertSame(2, $clsList['classes'][0]['total_students']);

        $sched = $toolbox->execute($admin, 'list_exam_schedules', ['class_name' => 'Class 8']);
        $this->assertSame(1, $sched['total_entries']);
        $this->assertSame('Hall A', $sched['schedules'][0]['room_no']);

        $lib = $toolbox->execute($admin, 'get_library_status', ['query' => 'NCERT']);
        $this->assertSame(10, $lib['total_copies']);
        $this->assertSame('NCERT Science Class 8', $lib['books_sample'][0]->title);

        $this->assertNotNull($st1);
        $this->assertNotNull($st2);
    }

    public function test_admin_only_parent_contact_number_hydrates_locally_without_sending_phone_to_gemini(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 7', 'A');

        $rehan = $this->makeStudent([
            'first_name' => 'Rehan',
            'last_name' => 'Khan',
            'admission_no' => 'ADM-RKN-99',
        ], $class, $section);
        $rehan->guardian->update([
            'father_name' => 'Salim Khan',
            'father_phone' => '9876543210',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'search_student_profile',
                                    'args' => ['query' => 'Rehan Khan'],
                                ],
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 35, 'candidatesTokenCount' => 15, 'totalTokenCount' => 50],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'text' => "Rehan Khan ke father Salim Khan ka contact number [[PHONE_TOKEN_F_{$rehan->id}]] hai.",
                            ]],
                        ],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 60, 'candidatesTokenCount' => 25, 'totalTokenCount' => 85],
                ], 200),
        ]);

        $res = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'Rehan Khan ke father contact number kya hai',
        ]);

        $res->assertOk();
        // Browser receives the real father phone number locally hydrated for Admin
        $this->assertStringContainsString('9876543210', $res->json('reply'));
        $this->assertStringNotContainsString('[[PHONE_TOKEN_', $res->json('reply'));

        // External Gemini requests NEVER received the raw phone number
        Http::assertSent(function (HttpClientRequest $req) {
            return !str_contains($req->body(), '9876543210');
        });

        // Non-admin teacher WITH students view still CANNOT obtain phone tokens or numbers
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'help_center' => ['view', 'create', 'edit'],
            'students' => ['view'],
        ]));

        $toolbox = app(ErpAiToolbox::class);
        $teacherLookup = $toolbox->execute($teacher, 'search_student_profile', ['query' => 'Rehan Khan']);
        $this->assertArrayNotHasKey('father_phone', $teacherLookup['matches'][0]);
        $this->assertArrayNotHasKey('father_phone_token', $teacherLookup['matches'][0]);

        config(['services.gemini.enabled' => false]);
        $teacherFallback = $this->actingAs($teacher)->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'Rehan Khan ke father contact number kya hai',
        ]);
        $teacherFallback->assertOk();
        $this->assertStringNotContainsString('9876543210', $teacherFallback->json('reply'));
        $this->assertStringContainsString('Superadmin ya School Admin', $teacherFallback->json('reply'));

        // Admin offline fallback ALSO returns father phone + profile link locally
        $this->actingAs($admin);
        $adminFallback = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'Rehan Khan ke father contact number kya hai',
        ]);
        $adminFallback->assertOk();
        $this->assertStringContainsString('9876543210', $adminFallback->json('reply'));
    }

    public function test_profile_history_icon_and_conversations_index_endpoint(): void
    {
        $admin = $this->actingAsAdmin();

        $conv = \App\Models\AiChatConversation::create([
            'title' => 'Fee collection query',
            'last_message' => 'Total fee collected this month',
            'messages_json' => [
                ['role' => 'user', 'content' => 'Fee collection summary'],
                ['role' => 'assistant', 'content' => 'Total fee collected this month'],
            ],
        ]);

        $res = $this->actingAs($admin)->getJson(route('school.help-center.chatbot.conversations'));
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'id' => $conv->id,
                'title' => 'Fee collection query',
                'last_message' => 'Total fee collected this month',
                'message_count' => 2,
            ]);

        $this->assertFileExists(public_path('images/ai-chat-header-bg.jpg'));

        $dash = $this->actingAs($admin)->get(route('dashboard'));
        $dash->assertOk();
        $dash->assertSee('erp-floating-history-btn', false);
        $dash->assertSee('erp-floating-history-panel', false);
        $dash->assertSee('toggleErpFloatingHistory', false);
        $dash->assertSee('setFloatingWelcomeVisible(false)', false);
        $dash->assertSee('images/ai-chat-header-bg.jpg', false);

        $bot = $this->actingAs($admin)->get(route('school.help-center.chatbot'));
        $bot->assertOk();
        $bot->assertSee('kb-history-btn', false);
        $bot->assertSee('kb-history-panel', false);
        $bot->assertSee('toggleKbHistoryPanel', false);
        $bot->assertSee('setKbWelcomeVisible(false)', false);
        $bot->assertSee('images/ai-chat-header-bg.jpg', false);
    }
}
