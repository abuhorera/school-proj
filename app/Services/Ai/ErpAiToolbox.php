<?php

namespace App\Services\Ai;

use App\Models\AcademicSession;
use App\Models\AdmissionEnquiry;
use App\Models\Attendance;
use App\Models\Complaint;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\GatePass;
use App\Models\Guardian;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\InventoryIssuedItem;
use App\Models\KbArticle;
use App\Models\LabIssue;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffLeave;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAllocation;
use App\Models\Timetable;
use App\Models\TransportRoute;
use App\Models\TransportStudentAssignment;
use App\Models\TransportVehicle;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Support\ModuleAccess;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Exposes safe, read-only, RBAC-filtered ERP lookup tools to Gemini function calling.
 *
 * Financial metrics are only declared or executed for roles with fee visibility.
 */
class ErpAiToolbox
{
    public function __construct(private DashboardMetrics $metrics)
    {
    }

    /**
     * Tool declarations filtered by the authenticated user's role and module grants.
     *
     * @return array<int, array<string, mixed>>
     */
    public function declarationsFor(?User $user): array
    {
        $tools = [];

        if (ModuleAccess::isUnrestricted($user)) {
            $tools[] = [
                'name' => 'get_morning_briefing',
                'description' => 'Get the Principal Daily Morning Briefing live snapshot combining students, staff, leaves, attendance, visitors, upcoming events, notices, and fee totals.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        if ($this->canViewModule($user, 'academics')) {
            $tools[] = [
                'name' => 'get_attendance_today',
                'description' => 'Get today\'s live student attendance summary (marked, present, absent, rate percentage) and 7-day trend.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'get_absent_students_today',
                'description' => 'List students marked absent today, optionally filtered by class name.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter such as "Class 5" or "Grade 10".',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewFees($user)) {
            $tools[] = [
                'name' => 'get_fee_summary',
                'description' => 'Get live school fee collection today, monthly income/expense/net, total outstanding dues, and recent fee payments.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'get_student_fee_dues',
                'description' => 'Look up a specific student\'s pending fee dues, outstanding heads count, and recent fee payments by student name or admission number.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Student full/partial name or admission number.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
            $tools[] = [
                'name' => 'get_fee_defaulters_list',
                'description' => 'List top students with unpaid/partial fee dues, optionally filtered by class name.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter.',
                        ],
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Maximum defaulters to return (default 10, max 20).',
                        ],
                    ],
                ],
            ];
            $tools[] = [
                'name' => 'get_collection_by_mode',
                'description' => 'Get fee collection totals broken down by payment method (Cash, UPI, Card, NetBanking) and expenses for today or a date range.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'date_from' => [
                            'type' => 'STRING',
                            'description' => 'Optional start date in YYYY-MM-DD format (defaults to today).',
                        ],
                        'date_to' => [
                            'type' => 'STRING',
                            'description' => 'Optional end date in YYYY-MM-DD format (defaults to today).',
                        ],
                    ],
                ],
            ];
        }

        if (app(IncomeReportService::class)->canGenerate($user)) {
            $tools[] = [
                'name' => 'generate_income_report',
                'description' => 'Generate a complete School Income Report combining Accounts Income (by Income Head), Fee Collections (by Payment Mode, without double-counting posted receipts), Expenses (by Head), Net Surplus, and a downloadable multi-sheet Excel (.xlsx) report link.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'date_from' => [
                            'type' => 'STRING',
                            'description' => 'Optional start date in YYYY-MM-DD format (defaults to start of current month).',
                        ],
                        'date_to' => [
                            'type' => 'STRING',
                            'description' => 'Optional end date in YYYY-MM-DD format (defaults to end of current month).',
                        ],
                    ],
                ],
            ];
        }

        $allowedReports = app(ErpReportService::class)->allowedTypesFor($user);
        if (!empty($allowedReports)) {
            $tools[] = [
                'name' => 'generate_erp_report',
                'description' => 'Generate ANY School ERP report summary + downloadable multi-sheet Excel (.xlsx) link. Permitted report_type values for this user: ' . implode(', ', $allowedReports) . '.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'report_type' => [
                            'type' => 'STRING',
                            'description' => 'One of: ' . implode(', ', $allowedReports) . '.',
                        ],
                        'date_from' => [
                            'type' => 'STRING',
                            'description' => 'Optional start date YYYY-MM-DD.',
                        ],
                        'date_to' => [
                            'type' => 'STRING',
                            'description' => 'Optional end date YYYY-MM-DD.',
                        ],
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter (for fee_defaulters, student_attendance, exam_results).',
                        ],
                        'exam_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional exam name filter (for exam_results).',
                        ],
                        'scope' => [
                            'type' => 'STRING',
                            'description' => 'Optional "this_month" or "all" (for fee_defaulters).',
                        ],
                    ],
                    'required' => ['report_type'],
                ],
            ];
        }

        if ($this->canViewModule($user, 'students')) {
            $tools[] = [
                'name' => 'get_student_strength',
                'description' => 'Get active student enrollment count, boys/girls split, class-wise counts, campus seat capacity, and today\'s student birthdays.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'list_students',
                'description' => 'List student names, admission numbers, classes, sections, and father names when asked "students ka naam batao" or for a class/section student roster. All parameters are optional.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter (e.g. "Class 7").',
                        ],
                        'section_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional section filter (e.g. "A").',
                        ],
                        'status' => [
                            'type' => 'STRING',
                            'description' => 'Filter status: active (default), inactive, or all.',
                        ],
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Maximum student records to return (default 20, max 50).',
                        ],
                    ],
                ],
            ];
            $tools[] = [
                'name' => 'search_student_profile',
                'description' => 'Look up a specific student by name, admission number, or roll number to get their class, section, status, father name, mother name, guardian name, and profile link.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Student name (e.g. "Rehan Khan"), admission number, or roll number.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
            $tools[] = [
                'name' => 'get_student_attendance_summary',
                'description' => 'Get a specific student\'s attendance summary (present, absent, late counts, rate %, recent absent dates) by student name or admission number.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Student name or admission number.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
        }

        if ($this->canViewModule($user, 'hr')) {
            $tools[] = [
                'name' => 'get_staff_and_leave_summary',
                'description' => 'Get active staff/teacher count, staff on approved leave today, and pending staff leave requests.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'list_staff',
                'description' => 'List teacher and staff names with employee ID, designation, department, and edit links. Can filter to teachers_only or by department/designation.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'department' => [
                            'type' => 'STRING',
                            'description' => 'Optional department filter.',
                        ],
                        'designation' => [
                            'type' => 'STRING',
                            'description' => 'Optional designation filter.',
                        ],
                        'teachers_only' => [
                            'type' => 'BOOLEAN',
                            'description' => 'Set true to return only teaching staff.',
                        ],
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Maximum staff records to return (default 20, max 50).',
                        ],
                    ],
                ],
            ];
            $tools[] = [
                'name' => 'search_staff_profile',
                'description' => 'Look up a specific teacher or staff member by name, employee ID, designation, or department.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Staff or teacher name, employee ID, or designation.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
            $tools[] = [
                'name' => 'get_pending_leave_requests',
                'description' => 'List pending staff leave requests awaiting approval with dates, days count, and leave type.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Max pending leave items to return (default 10, max 20).',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'academics')) {
            $tools[] = [
                'name' => 'list_classes_and_subjects',
                'description' => 'List all school classes, sections, seat capacities, enrolled student counts, and assigned subjects.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter.',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'academics') || $this->canViewModule($user, 'hr')) {
            $tools[] = [
                'name' => 'get_teacher_timetable_or_load',
                'description' => 'Get a teacher\'s scheduled classes/periods by teacher name, or overall teaching workload summary when no name is given.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Optional teacher name or employee ID.',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'front_office') || $this->canViewModule($user, 'leads')) {
            $tools[] = [
                'name' => 'get_front_office_summary',
                'description' => 'Get admission enquiries count, visitors currently inside campus, and open complaints count.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'get_admission_enquiries_and_complaints',
                'description' => 'List recent pending admission enquiries with follow-up dates, open complaints, and active gate-pass visitors.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        if ($this->canViewModule($user, 'exams')) {
            $tools[] = [
                'name' => 'get_exam_overview',
                'description' => 'Get recent and upcoming school exams list.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
            $tools[] = [
                'name' => 'get_student_exam_marks',
                'description' => 'Look up a specific student\'s exam marks, grades, and percentage across subjects.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Student name or admission number.',
                        ],
                        'exam_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional exam name filter.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
            $tools[] = [
                'name' => 'get_class_result_summary',
                'description' => 'Get exam pass percentage, average score, and top performers for a specific class, OR omit class_name to compare ALL classes and find which class has the weakest or strongest result.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name (e.g. "Class 10"). Omit or leave empty to compare all classes and find weakest/strongest class.',
                        ],
                        'exam_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional exam name.',
                        ],
                    ],
                ],
            ];
            $tools[] = [
                'name' => 'list_exam_schedules',
                'description' => 'List detailed exam datesheet/schedule (exam dates, timings, room numbers, subjects, max/pass marks).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'exam_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional exam name filter.',
                        ],
                        'class_name' => [
                            'type' => 'STRING',
                            'description' => 'Optional class name filter.',
                        ],
                    ],
                ],
            ];
        }

        $tools[] = [
            'name' => 'get_upcoming_events',
            'description' => 'Get upcoming school holidays, calendar events, and recently published notices.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'limit' => [
                        'type' => 'INTEGER',
                        'description' => 'Maximum number of upcoming events to fetch (1 to 10).',
                    ],
                ],
            ],
        ];

        if ($this->canViewModule($user, 'transport')) {
            $tools[] = [
                'name' => 'get_transport_status',
                'description' => 'Get total configured school transport routes and vehicles.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        if ($this->canViewModule($user, 'hostel')) {
            $tools[] = [
                'name' => 'get_hostel_status',
                'description' => 'Get configured hostel rooms and current student hostel allocations.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        if ($this->canViewModule($user, 'transport') || $this->canViewModule($user, 'hostel')) {
            $tools[] = [
                'name' => 'get_student_transport_or_hostel',
                'description' => 'Look up a student\'s assigned bus route/stop or hostel room allocation, or check available hostel beds and transport routes.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Optional student name or admission number.',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'inventory') || $this->canViewModule($user, 'labs')) {
            $tools[] = [
                'name' => 'get_issued_inventory_and_lab_items',
                'description' => 'List currently unreturned or overdue inventory items and lab equipment issues.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Optional person or item name filter.',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'library')) {
            $tools[] = [
                'name' => 'get_library_status',
                'description' => 'Get library books catalog summary, available copies, active issued books, and overdue book issues.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Optional book title, author, or member name filter.',
                        ],
                    ],
                ],
            ];
        }

        if ($this->canViewModule($user, 'help_center')) {
            $tools[] = [
                'name' => 'search_kb_articles',
                'description' => 'Search school Help Center knowledge base articles by keyword.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Search keyword or topic.',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ];
        }

        if (ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'students', 'create')) {
            $tools[] = [
                'name' => 'prepare_student_import_excel',
                'description' => 'Generate a downloadable Student Import Excel (.xlsx) template link and list required columns when the user wants to import students using Excel.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        if (ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'hr', 'create')) {
            $tools[] = [
                'name' => 'prepare_staff_import_excel',
                'description' => 'Generate a downloadable Staff/Teacher Import Excel (.xlsx) template link and list required columns when the user wants to import staff or teachers using Excel.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ];
        }

        $tools[] = [
            'name' => 'get_erp_how_to_guide',
            'description' => 'Look up the official School ERP Navigation & Feature Manual for ANY module, sidebar menu, sub-option, button, or workflow (including ID Cards / Student ID Cards, Certificates, Student Admission, Finance & Fees, Offline/Online Exams, HR & Payroll, Attendance, Timetable, Transport, Hostel, Inventory, Library, Labs, Canteen, Courses, Settings, Teacher Access, or Staff Capacity Limit). Always pass the user topic or question keywords.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'topic' => [
                        'type' => 'STRING',
                        'description' => 'Module name, feature, or user how-to question (e.g. "student id card", "certificate", "fee collection", "student_admission", "biometric", "teacher capacity").',
                    ],
                ],
                'required' => ['topic'],
            ],
        ];

        return $tools;
    }

    /**
     * Execute a requested tool only if the current user is authorized to access it.
     *
     * @return array<string, mixed>
     */
    public function execute(?User $user, string $name, array $args = []): array
    {
        return match ($name) {
            'get_attendance_today' => $this->canViewModule($user, 'academics')
                ? $this->metrics->attendanceToday() + [
                    'date' => date('d M Y'),
                    'last_7_days' => $this->metrics->attendanceTrend(7),
                ]
                : ['error' => 'Unauthorized to view attendance data.'],

            'get_absent_students_today' => ($this->canViewModule($user, 'academics') || $this->canViewModule($user, 'students'))
                ? $this->absentStudentsToday((string) ($args['class_name'] ?? ''))
                : ['error' => 'Unauthorized to view absent student list.'],

            'get_fee_summary' => $this->canViewFees($user)
                ? [
                    'collected_today' => $this->metrics->collectedToday(),
                    'fee_collected_today' => $this->metrics->feeCollectedToday(),
                    'month' => $this->metrics->netIncomeThisMonth(),
                    'fees_due' => $this->metrics->feesDue(),
                    'pending_fees_breakdown' => $this->monthlyPendingFeeStats(),
                    'recent_payments' => $this->metrics->recentPayments(5)->map(fn ($p) => [
                        'receipt_no' => $p->receipt_no ?? $p->invoice_no,
                        'amount' => (float) $p->amount_paid,
                        'mode' => $p->payment_method ?? $p->payment_mode ?? 'Cash',
                        'date' => (string) $p->payment_date,
                    ])->values()->all(),
                    'currency' => 'INR',
                ]
                : ['error' => 'Unauthorized to view financial or fee data.'],

            'get_student_fee_dues' => $this->canViewFees($user)
                ? $this->studentFeeDues((string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view student fee dues.'],

            'get_fee_defaulters_list' => $this->canViewFees($user)
                ? $this->feeDefaultersList((string) ($args['class_name'] ?? ''), (int) ($args['limit'] ?? 10))
                : ['error' => 'Unauthorized to view fee defaulters.'],

            'get_collection_by_mode' => $this->canViewFees($user)
                ? $this->collectionByMode($args['date_from'] ?? null, $args['date_to'] ?? null)
                : ['error' => 'Unauthorized to view collection breakdown.'],

            'generate_income_report' => app(IncomeReportService::class)->canGenerate($user)
                ? app(IncomeReportService::class)->buildChatReport($args['date_from'] ?? null, $args['date_to'] ?? null)
                : ['error' => 'Unauthorized to generate or view income reports.'],

            'generate_erp_report' => app(ErpReportService::class)->buildChatReport(
                $user,
                (string) ($args['report_type'] ?? ''),
                [
                    'date_from' => $args['date_from'] ?? null,
                    'date_to' => $args['date_to'] ?? null,
                    'class_name' => $args['class_name'] ?? null,
                    'exam_name' => $args['exam_name'] ?? null,
                    'scope' => $args['scope'] ?? null,
                ]
            ),

            'get_student_strength' => $this->canViewModule($user, 'students')
                ? [
                    'total_active_students' => Student::where('status', 'active')->count(),
                    'boys' => Student::where('status', 'active')->whereRaw('LOWER(gender) = ?', ['male'])->count(),
                    'girls' => Student::where('status', 'active')->whereRaw('LOWER(gender) = ?', ['female'])->count(),
                    'active_staff' => $this->metrics->totalStaff(),
                    'current_session' => AcademicSession::currentName(),
                    'capacity' => $this->metrics->capacity(),
                    'class_wise_counts' => $this->classWiseStudentCounts(),
                    'birthdays_today' => $this->metrics->birthdaysToday(5)->map(fn ($s) => trim($s->first_name . ' ' . $s->last_name))->values()->all(),
                ]
                : ['error' => 'Unauthorized to view student enrollment data.'],

            'list_students' => $this->canViewModule($user, 'students')
                ? $this->listStudents($args)
                : ['error' => 'Unauthorized to view student list.'],

            'search_student_profile' => $this->canViewModule($user, 'students')
                ? $this->searchStudentProfile((string) ($args['query'] ?? ''), $user)
                : ['error' => 'Unauthorized to view student profiles or guardian details.'],

            'get_student_attendance_summary' => ($this->canViewModule($user, 'students') || $this->canViewModule($user, 'academics'))
                ? $this->studentAttendanceSummary((string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view student attendance.'],

            'get_staff_and_leave_summary' => $this->canViewModule($user, 'hr')
                ? $this->staffAndLeaveTodaySummary()
                : ['error' => 'Unauthorized to view HR / staff data.'],

            'list_staff' => $this->canViewModule($user, 'hr')
                ? $this->listStaff($args)
                : ['error' => 'Unauthorized to view staff directory.'],

            'search_staff_profile' => $this->canViewModule($user, 'hr')
                ? $this->searchStaffProfile((string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to search staff profiles.'],

            'list_classes_and_subjects' => $this->canViewModule($user, 'academics')
                ? $this->listClassesAndSubjects((string) ($args['class_name'] ?? ''))
                : ['error' => 'Unauthorized to view classes and subjects.'],

            'get_pending_leave_requests' => $this->canViewModule($user, 'hr')
                ? $this->pendingLeaveRequests((int) ($args['limit'] ?? 10))
                : ['error' => 'Unauthorized to view leave requests.'],

            'get_teacher_timetable_or_load' => ($this->canViewModule($user, 'academics') || $this->canViewModule($user, 'hr'))
                ? $this->teacherTimetableOrLoad((string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view teacher timetable or load.'],

            'get_front_office_summary' => ($this->canViewModule($user, 'front_office') || $this->canViewModule($user, 'leads'))
                ? [
                    'visitors_inside' => $this->metrics->visitorsInside(),
                    'admission_enquiries' => Schema::hasTable('admission_enquiries') ? DB::table('admission_enquiries')->count() : 0,
                    'open_complaints' => Schema::hasTable('complaints') ? DB::table('complaints')->where('status', '!=', 'Resolved')->count() : 0,
                ]
                : ['error' => 'Unauthorized to view front office data.'],

            'get_admission_enquiries_and_complaints' => ($this->canViewModule($user, 'front_office') || $this->canViewModule($user, 'leads'))
                ? $this->admissionEnquiriesAndComplaints()
                : ['error' => 'Unauthorized to view enquiries and complaints.'],

            'get_exam_overview' => $this->canViewModule($user, 'exams')
                ? [
                    'total_exams' => Schema::hasTable('exams') ? Exam::count() : 0,
                    'recent_exams' => Schema::hasTable('exams')
                        ? Exam::latest()->take(5)->get(['id', 'name', 'type', 'start_date', 'end_date'])->toArray()
                        : [],
                ]
                : ['error' => 'Unauthorized to view exam data.'],

            'get_student_exam_marks' => $this->canViewModule($user, 'exams')
                ? $this->studentExamMarks((string) ($args['query'] ?? ''), (string) ($args['exam_name'] ?? ''))
                : ['error' => 'Unauthorized to view student exam marks.'],

            'get_class_result_summary' => $this->canViewModule($user, 'exams')
                ? $this->classResultSummary((string) ($args['class_name'] ?? ''), (string) ($args['exam_name'] ?? ''))
                : ['error' => 'Unauthorized to view class exam results.'],

            'list_exam_schedules' => $this->canViewModule($user, 'exams')
                ? $this->listExamSchedules((string) ($args['exam_name'] ?? ''), (string) ($args['class_name'] ?? ''))
                : ['error' => 'Unauthorized to view exam schedules.'],

            'get_upcoming_events' => [
                'events' => $this->metrics->upcomingEvents(max(1, min(10, (int) ($args['limit'] ?? 5))))
                    ->map(fn ($e) => [
                        'title' => $e->title,
                        'date' => Carbon::parse($e->event_date)->format('d F Y'),
                    ])->values()->all(),
                'notices' => $this->metrics->notices(5)->map(fn ($n) => [
                    'title' => $n->title,
                    'published_date' => (string) $n->published_date,
                ])->values()->all(),
            ],

            'get_transport_status' => $this->canViewModule($user, 'transport')
                ? [
                    'routes' => TransportRoute::count(),
                    'vehicles' => TransportVehicle::count(),
                ]
                : ['error' => 'Unauthorized to view transport data.'],

            'get_hostel_status' => $this->canViewModule($user, 'hostel')
                ? [
                    'configured_rooms' => HostelRoom::count(),
                    'current_allocations' => HostelAllocation::count(),
                ]
                : ['error' => 'Unauthorized to view hostel data.'],

            'get_student_transport_or_hostel' => ($this->canViewModule($user, 'transport') || $this->canViewModule($user, 'hostel'))
                ? $this->studentTransportOrHostel($user, (string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view transport or hostel records.'],

            'get_issued_inventory_and_lab_items' => ($this->canViewModule($user, 'inventory') || $this->canViewModule($user, 'labs'))
                ? $this->issuedInventoryAndLabItems($user, (string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view inventory or lab issues.'],

            'get_library_status' => $this->canViewModule($user, 'library')
                ? $this->libraryStatus((string) ($args['query'] ?? ''))
                : ['error' => 'Unauthorized to view library records.'],

            'search_kb_articles' => $this->searchKb((string) ($args['query'] ?? '')),

            'get_erp_how_to_guide' => $this->erpHowToGuide((string) ($args['topic'] ?? '')),

            'prepare_student_import_excel' => (ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'students', 'create'))
                ? [
                    'download_url' => route('school.help-center.chatbot.student-template', [], false),
                    'markdown_link' => '[📥 Download Student Import Excel (.xlsx)](' . route('school.help-center.chatbot.student-template', [], false) . ')',
                    'required_columns' => StudentExcelImportService::REQUIRED_COLUMNS,
                    'optional_columns' => ['last_name', 'admission_no', 'mother_name', 'parent_email', 'address'],
                    'available_classes' => $this->classWiseStudentCounts(),
                    'next_step' => 'Fill the required columns and upload the Excel file directly using the attach button in this chat box.',
                ]
                : ['error' => 'Unauthorized to import students.'],

            'prepare_staff_import_excel' => (ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'hr', 'create'))
                ? [
                    'download_url' => route('school.help-center.chatbot.staff-template', [], false),
                    'markdown_link' => '[📥 Download Staff/Teacher Import Excel (.xlsx)](' . route('school.help-center.chatbot.staff-template', [], false) . ')',
                    'required_columns' => StaffExcelImportService::REQUIRED_COLUMNS,
                    'optional_columns' => ['last_name', 'employee_id', 'phone', 'qualification', 'joining_date', 'basic_salary', 'create_login'],
                    'next_step' => 'Fill the required columns and upload the Excel file directly using the attach button in this chat box.',
                ]
                : ['error' => 'Unauthorized to import staff.'],

            'get_morning_briefing' => ModuleAccess::isUnrestricted($user)
                ? [
                    'date' => date('l, d F Y'),
                    'total_students' => $this->metrics->totalStudents(),
                    'total_staff' => $this->metrics->totalStaff(),
                    'attendance_today' => $this->metrics->attendanceToday(),
                    'leaves_today' => $this->metrics->leaveToday(),
                    'visitors_inside' => $this->metrics->visitorsInside(),
                    'capacity' => $this->metrics->capacity(),
                    'financials' => [
                        'currency' => 'INR',
                        'collected_today' => $this->metrics->collectedToday(),
                        'fees_due' => $this->metrics->feesDue(),
                        'month' => $this->metrics->netIncomeThisMonth(),
                    ],
                    'upcoming_events' => $this->metrics->upcomingEvents(5)->map(fn ($e) => [
                        'title' => $e->title,
                        'date' => Carbon::parse($e->event_date)->format('d F Y'),
                    ])->values()->all(),
                    'notices' => $this->metrics->notices(5)->map(fn ($n) => [
                        'title' => $n->title,
                        'published_date' => (string) $n->published_date,
                    ])->values()->all(),
                ]
                : ['error' => 'Morning briefing is restricted to school leadership roles.'],

            default => ['error' => "Unknown tool: {$name}"],
        };
    }

    /**
     * @return list<array{class_name: string, students: int}>
     */
    private function classWiseStudentCounts(): array
    {
        if (!Schema::hasTable('classes') || !Schema::hasTable('student_enrollments')) {
            return [];
        }

        $session = AcademicSession::where('is_current', true)->first();

        $query = DB::table('classes')
            ->leftJoin('student_enrollments', function ($join) use ($session) {
                $join->on('classes.id', '=', 'student_enrollments.class_id');
                if ($session) {
                    $join->where('student_enrollments.session_id', '=', $session->id);
                }
            })
            ->leftJoin('students', function ($join) {
                $join->on('student_enrollments.student_id', '=', 'students.id')
                    ->where('students.status', '=', 'active')
                    ->whereNull('students.deleted_at');
            })
            ->select('classes.name as class_name', DB::raw('COUNT(DISTINCT students.id) as students'))
            ->groupBy('classes.id', 'classes.name')
            ->orderBy('classes.name')
            ->limit(25)
            ->get();

        return $query->map(fn ($r) => [
            'class_name' => (string) $r->class_name,
            'students' => (int) $r->students,
        ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function erpHowToGuide(string $topic): array
    {
        return ErpFeatureManual::lookup($topic);
    }

    private function searchKb(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return ['articles' => []];
        }

        $matches = KbArticle::where('title', 'like', "%{$q}%")
            ->orWhere('content', 'like', "%{$q}%")
            ->orWhere('tags', 'like', "%{$q}%")
            ->take(3)
            ->get(['id', 'title', 'excerpt', 'content']);

        return [
            'articles' => $matches->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'summary' => Str::limit(strip_tags((string) ($a->excerpt ?: $a->content)), 300),
            ])->values()->all(),
        ];
    }

    /**
     * Find students matching a free-text query across name tokens, admission no, or roll no.
     *
     * @return \Illuminate\Support\Collection<int, Student>
     */
    private function findMatchingStudents(string $query, int $limit = 8)
    {
        $q = trim($query);
        if ($q === '' || !Schema::hasTable('students')) {
            return collect();
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', $q) ?: [], fn ($t) => $t !== ''));

        $builder = Student::with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section']);
        foreach ($tokens as $tok) {
            $like = '%' . $tok . '%';
            $builder->where(function ($sub) use ($like) {
                $sub->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('admission_no', 'like', $like)
                    ->orWhere('roll_no', 'like', $like);
            });
        }

        return $builder->orderBy('first_name')->take(max(1, $limit))->get();
    }

    /**
     * Find staff/teachers matching name tokens, employee ID, designation, or department.
     *
     * @return \Illuminate\Support\Collection<int, Staff>
     */
    private function findMatchingStaff(string $query, int $limit = 8)
    {
        $q = trim($query);
        if ($q === '' || !Schema::hasTable('staff')) {
            return collect();
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', $q) ?: [], fn ($t) => $t !== ''));

        $builder = Staff::query();
        foreach ($tokens as $tok) {
            $like = '%' . $tok . '%';
            $builder->where(function ($sub) use ($like) {
                $sub->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('employee_id', 'like', $like)
                    ->orWhere('designation', 'like', $like)
                    ->orWhere('department', 'like', $like);
            });
        }

        return $builder->orderBy('first_name')->take(max(1, $limit))->get();
    }

    public static function isSchoolAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array(Permissions::normaliseRole($user->role), ['SUPERADMIN', 'SCHOOL_ADMIN'], true);
    }

    /**
     * Locally replace opaque [[PHONE_TOKEN_F|M|E_<studentId>]] placeholders ONLY for School Admins.
     * Raw phone numbers are never sent to external LLM endpoints.
     */
    public function hydrateAdminPhoneTokens(string $text, ?User $user): string
    {
        if (!str_contains($text, '[[PHONE_TOKEN_')) {
            return $text;
        }

        if (!self::isSchoolAdmin($user)) {
            return preg_replace('/\[\[PHONE_TOKEN_[FME]_\d+\]\]/', '[Restricted to School Admin]', $text) ?? $text;
        }

        return preg_replace_callback('/\[\[PHONE_TOKEN_([FME])_(\d+)\]\]/', function (array $m) {
            $kind = $m[1];
            $studentId = (int) $m[2];
            $guardian = Guardian::where('student_id', $studentId)->first();
            if (!$guardian) {
                return 'Not recorded';
            }

            $val = match ($kind) {
                'F' => $guardian->father_phone,
                'M' => $guardian->mother_phone,
                'E' => $guardian->emergency_contact,
                default => null,
            };

            return trim((string) ($val ?? '')) !== '' ? trim((string) $val) : 'Not recorded';
        }, $text) ?? $text;
    }

    private function searchStudentProfile(string $query, ?User $user = null): array
    {
        $normalized = strtolower(trim($query));
        if (in_array($normalized, ['', 'all', 'students', 'student', 'list', '*'], true)) {
            return $this->listStudents([]);
        }

        $students = $this->findMatchingStudents($query, 8);
        if ($students->isEmpty()) {
            return ['matches' => [], 'message' => "No student found matching '{$query}'."];
        }

        $isAdmin = self::isSchoolAdmin($user);

        return [
            'count' => $students->count(),
            'matches' => $students->map(function (Student $s) use ($isAdmin) {
                $enr = $s->latestEnrollment;
                $g = $s->guardian;
                $entry = [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'roll_no' => $s->roll_no,
                    'class' => $enr?->schoolClass?->name ?? 'Unassigned',
                    'section' => $enr?->section?->name ?? '—',
                    'status' => $s->status,
                    'gender' => $s->gender,
                    'father_name' => $g?->father_name ?: null,
                    'mother_name' => $g?->mother_name ?: null,
                    'guardian_name' => $g?->guardian_name ?? null,
                    'profile_url' => route('students.show', $s->id, false),
                    'markdown_link' => '[View Student Profile](' . route('students.show', $s->id, false) . ')',
                ];

                if ($isAdmin && $g) {
                    if (!empty($g->father_phone)) {
                        $entry['father_phone_token'] = "[[PHONE_TOKEN_F_{$s->id}]]";
                    }
                    if (!empty($g->mother_phone)) {
                        $entry['mother_phone_token'] = "[[PHONE_TOKEN_M_{$s->id}]]";
                    }
                    if (!empty($g->emergency_contact)) {
                        $entry['emergency_contact_token'] = "[[PHONE_TOKEN_E_{$s->id}]]";
                    }
                }

                return $entry;
            })->values()->all(),
            'contact_policy' => $isAdmin
                ? 'School Admin verified: if asked for father/mother/emergency contact number, include the exact [[PHONE_TOKEN_...]] placeholder verbatim; the server replaces it locally without exposing the number externally.'
                : 'Contact phone numbers are restricted to School Admin only; provide the Student Profile link instead.',
        ];
    }

    private function absentStudentsToday(string $className = ''): array
    {
        if (!Schema::hasTable('attendances')) {
            return ['date' => date('d M Y'), 'absent_count' => 0, 'students' => []];
        }

        $today = now()->toDateString();
        $rows = Attendance::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section'])
            ->where('type', 'student')
            ->whereDate('date', $today)
            ->whereRaw('LOWER(status) = ?', ['absent'])
            ->get();

        $filter = strtolower(trim($className));
        if ($filter !== '') {
            $rows = $rows->filter(function ($r) use ($filter) {
                $cname = strtolower((string) ($r->student?->latestEnrollment?->schoolClass?->name ?? ''));
                return str_contains($cname, $filter);
            });
        }

        $students = $rows->take(25)->map(function ($r) {
            $s = $r->student;
            $enr = $s?->latestEnrollment;
            return [
                'full_name' => $s ? trim($s->first_name . ' ' . $s->last_name) : 'Unknown',
                'admission_no' => $s?->admission_no,
                'class' => $enr?->schoolClass?->name ?? '—',
                'section' => $enr?->section?->name ?? '—',
                'remarks' => $r->remarks,
                'profile_url' => $s ? route('students.show', $s->id, false) : null,
            ];
        })->values()->all();

        $todaySummary = $this->metrics->attendanceToday();

        return [
            'date' => date('d M Y'),
            'class_filter' => $className !== '' ? $className : 'All Classes',
            'attendance_marked_today' => $todaySummary['marked'] > 0,
            'total_marked_today' => $todaySummary['marked'],
            'absent_count' => $rows->count(),
            'students' => $students,
        ];
    }

    private function studentAttendanceSummary(string $query): array
    {
        $students = $this->findMatchingStudents($query, 3);
        if ($students->isEmpty()) {
            return ['matches' => [], 'message' => "No student found matching '{$query}'."];
        }

        return [
            'matches' => $students->map(function (Student $s) {
                $rows = Attendance::where('student_id', $s->id)->where('type', 'student')->orderByDesc('date')->get(['date', 'status', 'remarks']);
                $total = $rows->count();
                $present = $rows->filter(fn ($r) => in_array(strtolower((string) $r->status), ['present', 'late'], true))->count();
                $absentRows = $rows->filter(fn ($r) => strtolower((string) $r->status) === 'absent');
                $late = $rows->filter(fn ($r) => strtolower((string) $r->status) === 'late')->count();
                $enr = $s->latestEnrollment;

                return [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'class' => $enr?->schoolClass?->name ?? '—',
                    'section' => $enr?->section?->name ?? '—',
                    'total_marked_days' => $total,
                    'present_days' => $present,
                    'absent_days' => $absentRows->count(),
                    'late_days' => $late,
                    'attendance_percent' => $total > 0 ? round(($present / $total) * 100, 1) : null,
                    'recent_absent_dates' => $absentRows->take(5)->pluck('date')->map(fn ($d) => (string) $d)->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    private function studentFeeDues(string $query): array
    {
        $students = $this->findMatchingStudents($query, 5);
        if ($students->isEmpty()) {
            return ['matches' => [], 'message' => "No student found matching '{$query}'."];
        }

        $collectUrl = route('fees.collect', [], false);

        return [
            'currency' => 'INR',
            'collect_fee_url' => $collectUrl,
            'matches' => $students->map(function (Student $s) {
                $outstanding = StudentFeeAllocation::where('student_id', $s->id)->outstanding()->get();
                $totalDue = round((float) $outstanding->sum('balance'), 2);
                $payments = FeePayment::where('student_id', $s->id)->orderByDesc('payment_date')->take(3)->get();
                $enr = $s->latestEnrollment;

                return [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'class' => $enr?->schoolClass?->name ?? '—',
                    'total_outstanding' => $totalDue,
                    'outstanding_heads_count' => $outstanding->count(),
                    'recent_payments' => $payments->map(fn ($p) => [
                        'invoice_no' => $p->invoice_no,
                        'amount_paid' => (float) $p->amount_paid,
                        'payment_method' => $p->payment_method,
                        'payment_date' => (string) $p->payment_date,
                    ])->values()->all(),
                    'profile_url' => route('students.show', $s->id, false),
                ];
            })->values()->all(),
        ];
    }

    private function feeDefaultersList(string $className = '', int $limit = 10): array
    {
        $limit = max(1, min(20, $limit));
        $outstanding = StudentFeeAllocation::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section'])
            ->outstanding()
            ->get();

        $filter = strtolower(trim($className));
        $grouped = [];

        foreach ($outstanding as $alloc) {
            $s = $alloc->student;
            if (!$s) {
                continue;
            }
            $enr = $s->latestEnrollment;
            $cName = (string) ($enr?->schoolClass?->name ?? 'Unassigned');
            if ($filter !== '' && !str_contains(strtolower($cName), $filter)) {
                continue;
            }
            $bal = (float) $alloc->balance;
            if ($bal <= 0) {
                continue;
            }
            if (!isset($grouped[$s->id])) {
                $grouped[$s->id] = [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'class' => $cName,
                    'section' => $enr?->section?->name ?? '—',
                    'total_due' => 0.0,
                    'profile_url' => route('students.show', $s->id, false),
                ];
            }
            $grouped[$s->id]['total_due'] = round($grouped[$s->id]['total_due'] + $bal, 2);
        }

        usort($grouped, fn ($a, $b) => $b['total_due'] <=> $a['total_due']);
        $top = array_slice($grouped, 0, $limit);

        return [
            'currency' => 'INR',
            'class_filter' => $className !== '' ? $className : 'All Classes',
            'total_defaulters' => count($grouped),
            'defaulters' => $top,
        ];
    }

    private function collectionByMode(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $today = now()->toDateString();
        $from = $dateFrom ? Carbon::parse($dateFrom)->toDateString() : $today;
        $to = $dateTo ? Carbon::parse($dateTo)->toDateString() : $today;

        $payments = FeePayment::whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->get(['amount_paid', 'payment_method']);

        $byMode = $payments->groupBy(fn ($p) => $p->payment_method ?: 'Cash')
            ->map(fn ($grp, $mode) => [
                'mode' => $mode,
                'receipts_count' => $grp->count(),
                'amount' => round((float) $grp->sum('amount_paid'), 2),
            ])->values()->all();

        $totalCollected = round((float) $payments->sum('amount_paid'), 2);
        $totalExpense = Schema::hasTable('expenses')
            ? round((float) Expense::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount'), 2)
            : 0.0;

        return [
            'currency' => 'INR',
            'date_from' => $from,
            'date_to' => $to,
            'receipts_count' => $payments->count(),
            'total_collected' => $totalCollected,
            'by_payment_method' => $byMode,
            'total_expenses' => $totalExpense,
            'net_cashflow' => round($totalCollected - $totalExpense, 2),
        ];
    }

    private function monthlyPendingFeeStats(): array
    {
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        $outstanding = StudentFeeAllocation::with('feeMaster')->outstanding()->get();
        $dueThisMonth = 0.0;
        $overduePrior = 0.0;

        foreach ($outstanding as $alloc) {
            $bal = (float) $alloc->balance;
            if ($bal <= 0) {
                continue;
            }
            $dueDate = $alloc->feeMaster?->due_date ? Carbon::parse($alloc->feeMaster->due_date)->toDateString() : null;
            if ($dueDate !== null && $dueDate >= $start && $dueDate <= $end) {
                $dueThisMonth += $bal;
            } elseif ($dueDate !== null && $dueDate < $start) {
                $overduePrior += $bal;
            }
        }

        return [
            'month_label' => now()->format('F Y'),
            'fees_due_this_month' => round($dueThisMonth, 2),
            'overdue_from_previous_months' => round($overduePrior, 2),
            'total_fees_due_all_sessions' => $this->metrics->feesDue(),
        ];
    }

    private function staffAndLeaveTodaySummary(): array
    {
        $leaveStats = $this->metrics->leaveToday();
        $today = now()->toDateString();

        $activeStaff = Schema::hasTable('staff')
            ? Staff::with('user')->where('status', 'active')->get()
            : collect();

        $isTeacher = fn (?Staff $s): bool => $s !== null && (
            str_contains(strtolower((string) $s->designation), 'teacher')
            || strtoupper((string) ($s->user?->role ?? '')) === 'TEACHER'
        );

        $onLeaveRows = Schema::hasTable('staff_leaves')
            ? StaffLeave::with(['staff.user', 'leaveType'])
                ->whereRaw('LOWER(status) = ?', ['approved'])
                ->whereDate('from_date', '<=', $today)
                ->whereDate('to_date', '>=', $today)
                ->get()
                ->unique('staff_id')
            : collect();

        $teachersOnLeave = $onLeaveRows->filter(fn ($l) => $isTeacher($l->staff));

        return [
            'date' => date('d M Y'),
            'active_staff' => $this->metrics->totalStaff(),
            'active_teachers' => $activeStaff->filter($isTeacher)->count(),
            'leaves_today' => $leaveStats + [
                'teachers_on_leave' => $teachersOnLeave->count(),
                'other_staff_on_leave' => max(0, $onLeaveRows->count() - $teachersOnLeave->count()),
            ],
            'staff_on_leave_today' => $onLeaveRows->take(15)->map(fn (StaffLeave $l) => [
                'name' => $l->staff ? trim($l->staff->first_name . ' ' . $l->staff->last_name) : 'Staff',
                'designation' => $l->staff?->designation,
                'is_teacher' => $isTeacher($l->staff),
                'leave_type' => $l->leaveType?->name ?? 'Leave',
                'to_date' => $l->to_date?->toDateString(),
            ])->values()->all(),
        ];
    }

    private function searchStaffProfile(string $query): array
    {
        $staffList = $this->findMatchingStaff($query, 8);
        if ($staffList->isEmpty()) {
            return ['matches' => [], 'message' => "No staff member found matching '{$query}'."];
        }

        return [
            'count' => $staffList->count(),
            'matches' => $staffList->map(function (Staff $st) {
                $subjects = Schema::hasTable('timetables')
                    ? Timetable::with('subject')->where('teacher_id', $st->id)->get()
                        ->pluck('subject.name')->filter()->unique()->values()->all()
                    : [];

                return [
                    'full_name' => trim($st->first_name . ' ' . $st->last_name),
                    'employee_id' => $st->employee_id,
                    'designation' => $st->designation,
                    'department' => $st->department,
                    'qualification' => $st->qualification,
                    'joining_date' => $st->joining_date ? (string) $st->joining_date : null,
                    'status' => $st->status,
                    'assigned_subjects' => $subjects,
                    'edit_url' => route('staff.edit', $st->id, false),
                ];
            })->values()->all(),
        ];
    }

    private function pendingLeaveRequests(int $limit = 10): array
    {
        if (!Schema::hasTable('staff_leaves')) {
            return ['pending_count' => 0, 'requests' => []];
        }

        $limit = max(1, min(20, $limit));
        $rows = StaffLeave::with(['staff', 'leaveType'])
            ->whereRaw('LOWER(status) = ?', ['pending'])
            ->orderBy('from_date')
            ->get();

        return [
            'pending_count' => $rows->count(),
            'requests' => $rows->take($limit)->map(function (StaffLeave $l) {
                return [
                    'staff_name' => $l->staff ? trim($l->staff->first_name . ' ' . $l->staff->last_name) : 'Staff',
                    'employee_id' => $l->staff?->employee_id,
                    'leave_type' => $l->leaveType?->name ?? 'Leave',
                    'from_date' => $l->from_date?->toDateString(),
                    'to_date' => $l->to_date?->toDateString(),
                    'days_count' => (int) $l->days_count,
                    'reason' => Str::limit((string) $l->reason, 120),
                ];
            })->values()->all(),
        ];
    }

    private function teacherTimetableOrLoad(string $query = ''): array
    {
        if (!Schema::hasTable('timetables')) {
            return ['periods' => [], 'message' => 'Timetable records are not configured yet.'];
        }

        $q = trim($query);
        if ($q !== '') {
            $teachers = $this->findMatchingStaff($q, 2);
            if ($teachers->isEmpty()) {
                return ['periods' => [], 'message' => "No teacher found matching '{$query}'."];
            }

            $teacher = $teachers->first();
            $slots = Timetable::with(['schoolClass', 'section', 'subject', 'timeSlot'])
                ->where('teacher_id', $teacher->id)
                ->get();

            return [
                'teacher_name' => trim($teacher->first_name . ' ' . $teacher->last_name),
                'employee_id' => $teacher->employee_id,
                'total_weekly_periods' => $slots->count(),
                'periods' => $slots->take(25)->map(fn (Timetable $t) => [
                    'day' => $t->day_of_week,
                    'slot' => $t->timeSlot?->name ?? ($t->timeSlot?->start_time . ' - ' . $t->timeSlot?->end_time),
                    'class' => $t->schoolClass?->name ?? '—',
                    'section' => $t->section?->name ?? '—',
                    'subject' => $t->subject?->name ?? '—',
                    'room' => $t->room_number,
                ])->values()->all(),
            ];
        }

        $summary = Timetable::with('teacher')
            ->whereNotNull('teacher_id')
            ->get()
            ->groupBy('teacher_id')
            ->map(function ($grp) {
                $t = $grp->first()->teacher;
                return [
                    'teacher_name' => $t ? trim($t->first_name . ' ' . $t->last_name) : 'Staff',
                    'weekly_periods' => $grp->count(),
                ];
            })->sortByDesc('weekly_periods')->take(15)->values()->all();

        return ['teacher_workload_summary' => $summary];
    }

    private function studentExamMarks(string $query, string $examName = ''): array
    {
        $students = $this->findMatchingStudents($query, 3);
        if ($students->isEmpty()) {
            return ['matches' => [], 'message' => "No student found matching '{$query}'."];
        }

        $examFilter = strtolower(trim($examName));

        return [
            'matches' => $students->map(function (Student $s) use ($examFilter) {
                $marks = ExamMark::with(['schedule.exam', 'schedule.subject'])
                    ->where('student_id', $s->id)
                    ->get()
                    ->filter(function (ExamMark $m) use ($examFilter) {
                        if (!$m->schedule || !$m->schedule->exam) {
                            return false;
                        }
                        if ($examFilter === '') {
                            return true;
                        }
                        return str_contains(strtolower((string) $m->schedule->exam->name), $examFilter);
                    });

                $byExam = $marks->groupBy(fn (ExamMark $m) => $m->schedule->exam->name)->map(function ($grp, $eName) {
                    $obtained = (float) $grp->sum('marks_obtained');
                    $max = (float) $grp->sum(fn ($m) => (float) ($m->schedule->max_marks ?? 100));
                    return [
                        'exam_name' => $eName,
                        'total_obtained' => round($obtained, 2),
                        'total_max' => round($max, 2),
                        'percentage' => $max > 0 ? round(($obtained / $max) * 100, 1) : null,
                        'subjects' => $grp->map(fn (ExamMark $m) => [
                            'subject' => $m->schedule?->subject?->name ?? 'Subject',
                            'marks_obtained' => (float) $m->marks_obtained,
                            'max_marks' => (float) ($m->schedule?->max_marks ?? 100),
                            'grade' => $m->grade,
                            'remarks' => $m->remarks,
                        ])->values()->all(),
                    ];
                })->values()->all();

                return [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'class' => $s->latestEnrollment?->schoolClass?->name ?? '—',
                    'exams' => $byExam,
                ];
            })->values()->all(),
        ];
    }

    private function classResultSummary(string $className = '', string $examName = ''): array
    {
        if (!Schema::hasTable('classes') || !Schema::hasTable('exams')) {
            return ['message' => 'Exam or class tables are not available.'];
        }

        $examQuery = Exam::query()->latest('id');
        if (trim($examName) !== '') {
            $examQuery->where('name', 'like', '%' . trim($examName) . '%');
        }
        $exam = $examQuery->first();
        if (!$exam) {
            return ['message' => 'No matching exam found.'];
        }

        if (trim($className) === '') {
            $classes = SchoolClass::orderBy('id')->get();
            $ranked = [];
            foreach ($classes as $cls) {
                $summary = $this->summarizeClassExam($cls, $exam);
                if ($summary['students_evaluated'] > 0) {
                    $ranked[] = $summary;
                }
            }

            if (empty($ranked)) {
                return [
                    'exam_name' => $exam->name,
                    'classes_evaluated' => 0,
                    'message' => 'No exam marks have been recorded across any class for this exam yet.',
                ];
            }

            usort($ranked, fn ($a, $b) => [$a['average_percent'], $a['pass_percent']] <=> [$b['average_percent'], $b['pass_percent']]);

            return [
                'exam_name' => $exam->name,
                'classes_evaluated' => count($ranked),
                'weakest_class' => $ranked[0],
                'strongest_class' => $ranked[count($ranked) - 1],
                'classes_ranked_weakest_first' => $ranked,
            ];
        }

        $cls = SchoolClass::where('name', 'like', '%' . trim($className) . '%')->first();
        if (!$cls) {
            return ['message' => "No class found matching '{$className}'."];
        }

        $summary = $this->summarizeClassExam($cls, $exam, true);
        if ($summary['students_evaluated'] === 0) {
            $summary['message'] = 'No exam marks recorded yet for this class and exam.';
        }

        return $summary;
    }

    /**
     * Summarize exam performance for a single class & exam.
     *
     * @return array<string, mixed>
     */
    private function summarizeClassExam(SchoolClass $cls, Exam $exam, bool $includeTopPerformers = false): array
    {
        $marks = ExamMark::with(['schedule', 'student'])
            ->whereHas('schedule', fn ($q) => $q->where('class_id', $cls->id)->where('exam_id', $exam->id))
            ->get();

        if ($marks->isEmpty()) {
            return [
                'class_name' => $cls->name,
                'exam_name' => $exam->name,
                'students_evaluated' => 0,
                'average_percent' => null,
                'pass_percent' => null,
            ];
        }

        $perStudent = [];
        foreach ($marks as $m) {
            if (!$m->student || !$m->schedule) {
                continue;
            }
            $sid = $m->student_id;
            if (!isset($perStudent[$sid])) {
                $perStudent[$sid] = [
                    'student_name' => trim($m->student->first_name . ' ' . $m->student->last_name),
                    'admission_no' => $m->student->admission_no,
                    'obtained' => 0.0,
                    'max' => 0.0,
                    'passed_all' => true,
                ];
            }
            $perStudent[$sid]['obtained'] += (float) $m->marks_obtained;
            $perStudent[$sid]['max'] += (float) ($m->schedule->max_marks ?? 100);
            if ((float) $m->marks_obtained < (float) ($m->schedule->pass_marks ?? 35)) {
                $perStudent[$sid]['passed_all'] = false;
            }
        }

        $rows = array_map(function ($st) {
            $pct = $st['max'] > 0 ? round(($st['obtained'] / $st['max']) * 100, 1) : 0.0;
            return [
                'student_name' => $st['student_name'],
                'admission_no' => $st['admission_no'],
                'percentage' => $pct,
                'passed_all' => $st['passed_all'],
            ];
        }, array_values($perStudent));

        usort($rows, fn ($a, $b) => $b['percentage'] <=> $a['percentage']);
        $totalEval = count($rows);
        $passedCount = count(array_filter($rows, fn ($r) => $r['passed_all']));
        $avgPct = $totalEval > 0 ? round(array_sum(array_column($rows, 'percentage')) / $totalEval, 1) : 0.0;

        $summary = [
            'class_name' => $cls->name,
            'exam_name' => $exam->name,
            'students_evaluated' => $totalEval,
            'average_percent' => $avgPct,
            'pass_percent' => $totalEval > 0 ? round(($passedCount / $totalEval) * 100, 1) : 0.0,
        ];

        if ($includeTopPerformers) {
            $summary['top_performers'] = array_slice(array_map(fn ($r) => [
                'student_name' => $r['student_name'],
                'admission_no' => $r['admission_no'],
                'percentage' => $r['percentage'],
            ], $rows), 0, 5);
        }

        return $summary;
    }

    private function admissionEnquiriesAndComplaints(): array
    {
        $enquiries = Schema::hasTable('admission_enquiries')
            ? AdmissionEnquiry::whereNotIn('status', ['Admitted', 'Closed'])
                ->latest()->take(5)->get(['name', 'class_applying_for', 'source', 'status', 'next_follow_up'])
                ->map(fn ($e) => [
                    'name' => $e->name,
                    'class_applying_for' => $e->class_applying_for,
                    'source' => $e->source,
                    'status' => $e->status,
                    'next_follow_up' => (string) $e->next_follow_up,
                ])->values()->all()
            : [];

        $complaints = Schema::hasTable('complaints')
            ? Complaint::where('status', '!=', 'Resolved')
                ->latest()->take(5)->get(['complaint_by', 'complaint_type', 'date', 'status', 'description'])
                ->map(fn ($c) => [
                    'complaint_by' => $c->complaint_by,
                    'complaint_type' => $c->complaint_type,
                    'date' => (string) $c->date,
                    'status' => $c->status,
                    'summary' => Str::limit((string) $c->description, 120),
                ])->values()->all()
            : [];

        $visitors = Schema::hasTable('gate_passes')
            ? $this->metrics->gatePasses(5)->map(fn (GatePass $g) => [
                'pass_number' => $g->pass_number,
                'visitor_name' => $g->visitor_name,
                'purpose' => $g->purpose,
                'person_to_meet' => $g->person_to_meet,
            ])->values()->all()
            : [];

        return [
            'pending_admission_enquiries' => $enquiries,
            'open_complaints' => $complaints,
            'visitors_inside_campus' => $visitors,
        ];
    }

    private function studentTransportOrHostel(?User $user, string $query = ''): array
    {
        $canTransport = $this->canViewModule($user, 'transport');
        $canHostel = $this->canViewModule($user, 'hostel');
        $result = [];

        if (trim($query) !== '') {
            $students = $this->findMatchingStudents($query, 3);
            $result['student_matches'] = $students->map(function (Student $s) use ($canTransport, $canHostel) {
                $row = [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                ];
                if ($canTransport && Schema::hasTable('transport_student_assignments')) {
                    $ta = TransportStudentAssignment::with(['route.vehicle', 'stop'])
                        ->where('student_id', $s->id)->where('status', 'Active')->first();
                    $row['transport'] = $ta ? [
                        'route_title' => $ta->route?->route_title ?? $ta->route?->name,
                        'stop_name' => $ta->stop?->stop_name ?? null,
                        'vehicle' => $ta->route?->vehicle?->vehicle_no ?? $ta->route?->vehicle?->vehicle_number ?? null,
                        'fee_status' => $ta->fee_status,
                    ] : null;
                }
                if ($canHostel && Schema::hasTable('hostel_allocations')) {
                    $ha = HostelAllocation::with('room.hostel')
                        ->where('student_id', $s->id)->where('status', 'Active')->first();
                    $row['hostel'] = $ha ? [
                        'hostel_name' => $ha->room?->hostel?->name ?? 'Hostel',
                        'room_number' => $ha->room?->room_number,
                    ] : null;
                }
                return $row;
            })->values()->all();

            return $result;
        }

        if ($canTransport && Schema::hasTable('transport_routes')) {
            $result['transport_routes'] = TransportRoute::with('vehicle')->take(10)->get()->map(fn ($r) => [
                'route_title' => $r->route_title ?? $r->name,
                'fare' => (float) $r->fare,
                'start_point' => $r->start_point,
                'end_point' => $r->end_point,
                'vehicle' => $r->vehicle?->vehicle_no ?? $r->vehicle?->vehicle_number ?? null,
            ])->values()->all();
        }

        if ($canHostel && Schema::hasTable('hostel_rooms')) {
            $rooms = HostelRoom::with('hostel')->withCount([
                'allocations' => fn ($q) => $q->where('status', 'Active'),
            ])->get();
            $result['hostel_rooms_summary'] = $rooms->map(fn ($rm) => [
                'hostel' => $rm->hostel?->name ?? 'Hostel',
                'room_number' => $rm->room_number,
                'capacity' => (int) ($rm->capacity ?? $rm->bed_count ?? 1),
                'occupied' => (int) $rm->allocations_count,
                'vacant_beds' => max(0, (int) ($rm->capacity ?? $rm->bed_count ?? 1) - (int) $rm->allocations_count),
            ])->filter(fn ($rm) => $rm['vacant_beds'] > 0)->take(10)->values()->all();
        }

        return $result;
    }

    private function issuedInventoryAndLabItems(?User $user, string $query = ''): array
    {
        $filter = trim($query);
        $data = [];

        if ($this->canViewModule($user, 'inventory') && Schema::hasTable('inventory_issued_items')) {
            $inv = InventoryIssuedItem::with('item')->where('status', 'Issued');
            if ($filter !== '') {
                $like = '%' . $filter . '%';
                $inv->where(fn ($q) => $q->where('issued_to_name', 'like', $like)
                    ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', $like)));
            }
            $data['issued_inventory_items'] = $inv->latest('issue_date')->take(10)->get()->map(fn ($i) => [
                'item_name' => $i->item?->name ?? 'Item',
                'issued_to' => $i->issued_to_name,
                'issued_to_type' => $i->issued_to_type,
                'quantity' => (int) $i->quantity,
                'issue_date' => $i->issue_date?->toDateString(),
            ])->values()->all();
        }

        if ($this->canViewModule($user, 'labs') && Schema::hasTable('lab_issues')) {
            $labs = LabIssue::with(['labItem', 'student', 'staff'])->whereNull('settled_at');
            $data['pending_lab_issues'] = $labs->latest('issued_at')->take(10)->get()->map(fn ($l) => [
                'slip_no' => $l->slip_no,
                'item_name' => $l->labItem?->name ?? 'Lab Item',
                'student_name' => $l->student ? trim($l->student->first_name . ' ' . $l->student->last_name) : null,
                'staff_name' => $l->staff ? trim($l->staff->first_name . ' ' . $l->staff->last_name) : null,
                'due_back_on' => $l->due_back_on?->toDateString(),
            ])->values()->all();
        }

        return $data;
    }

    private function canViewFees(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (ModuleAccess::isUnrestricted($user)) {
            return true;
        }

        return Permissions::roleAllows($user->role, 'fees.view')
            && ModuleAccess::allows($user, 'fees', 'view');
    }

    private function canViewModule(?User $user, string $module): bool
    {
        if (!$user) {
            return false;
        }

        return ModuleAccess::allows($user, $module, 'view');
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listStudents(array $args): array
    {
        if (!Schema::hasTable('students')) {
            return ['total_matching' => 0, 'showing_count' => 0, 'students' => []];
        }

        $status = strtolower(trim((string) ($args['status'] ?? 'active')));
        $classFilter = strtolower(trim((string) ($args['class_name'] ?? '')));
        $sectionFilter = strtolower(trim((string) ($args['section_name'] ?? '')));
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));

        $query = Student::with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section']);
        if ($status !== 'all') {
            $query->whereRaw('LOWER(status) = ?', [$status ?: 'active']);
        }

        $all = $query->orderBy('first_name')->orderBy('last_name')->get();

        if ($classFilter !== '') {
            $all = $all->filter(fn (Student $s) => str_contains(
                strtolower((string) ($s->latestEnrollment?->schoolClass?->name ?? '')),
                $classFilter
            ));
        }
        if ($sectionFilter !== '') {
            $all = $all->filter(fn (Student $s) => str_contains(
                strtolower((string) ($s->latestEnrollment?->section?->name ?? '')),
                $sectionFilter
            ));
        }

        $total = $all->count();
        $listUrl = route('students.index', [], false);

        return [
            'total_matching' => $total,
            'showing_count' => min($total, $limit),
            'has_more' => $total > $limit,
            'directory_url' => $listUrl,
            'markdown_link' => "[👥 View Full Student List]({$listUrl})",
            'students' => $all->take($limit)->values()->map(function (Student $s) {
                $enr = $s->latestEnrollment;
                return [
                    'full_name' => trim($s->first_name . ' ' . $s->last_name),
                    'admission_no' => $s->admission_no,
                    'roll_no' => $s->roll_no,
                    'class' => $enr?->schoolClass?->name ?? 'Unassigned',
                    'section' => $enr?->section?->name ?? '—',
                    'gender' => $s->gender,
                    'status' => $s->status,
                    'father_name' => $s->guardian?->father_name ?: null,
                    'profile_url' => route('students.show', $s->id, false),
                ];
            })->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listStaff(array $args): array
    {
        if (!Schema::hasTable('staff')) {
            return ['total_matching' => 0, 'showing_count' => 0, 'staff' => []];
        }

        $deptFilter = strtolower(trim((string) ($args['department'] ?? '')));
        $desigFilter = strtolower(trim((string) ($args['designation'] ?? '')));
        $teachersOnly = !empty($args['teachers_only']);
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));

        $all = Staff::with('user')->whereRaw('LOWER(status) = ?', ['active'])->orderBy('first_name')->get();

        if ($teachersOnly) {
            $all = $all->filter(fn (Staff $s) => str_contains(strtolower((string) $s->designation), 'teacher')
                || strtoupper((string) ($s->user?->role ?? '')) === 'TEACHER');
        }
        if ($deptFilter !== '') {
            $all = $all->filter(fn (Staff $s) => str_contains(strtolower((string) $s->department), $deptFilter));
        }
        if ($desigFilter !== '') {
            $all = $all->filter(fn (Staff $s) => str_contains(strtolower((string) $s->designation), $desigFilter));
        }

        $total = $all->count();
        $listUrl = route('staff.index', [], false);

        return [
            'total_matching' => $total,
            'showing_count' => min($total, $limit),
            'has_more' => $total > $limit,
            'directory_url' => $listUrl,
            'markdown_link' => "[👩‍🏫 View Staff Directory]({$listUrl})",
            'staff' => $all->take($limit)->values()->map(fn (Staff $s) => [
                'full_name' => trim($s->first_name . ' ' . $s->last_name),
                'employee_id' => $s->employee_id,
                'designation' => $s->designation,
                'department' => $s->department,
                'qualification' => $s->qualification,
                'status' => $s->status,
                'edit_url' => route('staff.edit', $s->id, false),
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listClassesAndSubjects(string $className = ''): array
    {
        if (!Schema::hasTable('classes')) {
            return ['classes' => []];
        }

        $q = SchoolClass::with(['sections', 'subjects'])->orderBy('id');
        if (trim($className) !== '') {
            $q->where('name', 'like', '%' . trim($className) . '%');
        }

        $enrolledBySection = Schema::hasTable('student_enrollments')
            ? StudentEnrollment::selectRaw('section_id, COUNT(*) as cnt')->groupBy('section_id')->pluck('cnt', 'section_id')
            : collect();

        $classes = $q->get()->map(function (SchoolClass $c) use ($enrolledBySection) {
            $sections = $c->sections->map(fn (Section $sec) => [
                'section_name' => $sec->name,
                'capacity' => (int) ($sec->capacity ?? 0),
                'enrolled_students' => (int) ($enrolledBySection[$sec->id] ?? 0),
            ])->values()->all();

            return [
                'class_name' => $c->name,
                'sections' => $sections,
                'subjects' => $c->subjects->pluck('name')->unique()->values()->all(),
                'total_students' => array_sum(array_column($sections, 'enrolled_students')),
            ];
        })->values()->all();

        return ['total_classes' => count($classes), 'classes' => $classes];
    }

    /**
     * @return array<string, mixed>
     */
    private function listExamSchedules(string $examName = '', string $className = ''): array
    {
        if (!Schema::hasTable('exam_schedules')) {
            return ['schedules' => []];
        }

        $query = ExamSchedule::with(['exam', 'schoolClass', 'subject'])->orderBy('exam_date');
        if (trim($examName) !== '') {
            $filter = trim($examName);
            $query->whereHas('exam', fn ($q) => $q->where('name', 'like', "%{$filter}%"));
        }
        if (trim($className) !== '') {
            $cFilter = trim($className);
            $query->whereHas('schoolClass', fn ($q) => $q->where('name', 'like', "%{$cFilter}%"));
        }

        $rows = $query->take(30)->get()->map(fn (ExamSchedule $s) => [
            'exam_name' => $s->exam?->name ?? 'Exam',
            'class' => $s->schoolClass?->name ?? '—',
            'subject' => $s->subject?->name ?? '—',
            'exam_date' => (string) $s->exam_date,
            'start_time' => $s->start_time,
            'end_time' => $s->end_time,
            'room_no' => $s->room_no,
            'max_marks' => (float) $s->max_marks,
            'pass_marks' => (float) $s->pass_marks,
        ])->values()->all();

        return ['total_entries' => count($rows), 'schedules' => $rows];
    }

    /**
     * @return array<string, mixed>
     */
    private function libraryStatus(string $query = ''): array
    {
        $hasBooks = Schema::hasTable('library_books');
        $hasIssues = Schema::hasTable('book_issues');
        if (!$hasBooks && !$hasIssues) {
            return ['message' => 'Library tables are not available.'];
        }

        $q = trim($query);
        $booksQ = $hasBooks ? DB::table('library_books') : null;
        if ($booksQ && $q !== '') {
            $like = "%{$q}%";
            $booksQ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('author', 'like', $like)->orWhere('book_no', 'like', $like));
        }

        $books = $booksQ ? $booksQ->take(15)->get(['title', 'author', 'book_no', 'rack_no', 'quantity', 'available_quantity']) : collect();

        $issues = $hasIssues
            ? DB::table('book_issues')
                ->whereIn('status', ['Issued', 'Overdue'])
                ->when($q !== '', fn ($sub) => $sub->where('member_name', 'like', "%{$q}%"))
                ->orderBy('due_date')
                ->take(15)
                ->get(['book_id', 'member_type', 'member_name', 'issue_date', 'due_date', 'status', 'fine_amount'])
            : collect();

        return [
            'total_book_titles' => $hasBooks ? DB::table('library_books')->count() : 0,
            'total_copies' => $hasBooks ? (int) DB::table('library_books')->sum('quantity') : 0,
            'available_copies' => $hasBooks ? (int) DB::table('library_books')->sum('available_quantity') : 0,
            'active_issued_count' => $hasIssues ? DB::table('book_issues')->whereIn('status', ['Issued', 'Overdue'])->count() : 0,
            'overdue_count' => $hasIssues ? DB::table('book_issues')->where('status', 'Overdue')->count() : 0,
            'books_sample' => $books->toArray(),
            'active_issues' => $issues->toArray(),
        ];
    }
}
