<?php

namespace App\Services\Ai;

use App\Models\AdmissionEnquiry;
use App\Models\Attendance;
use App\Models\CanteenOrder;
use App\Models\CanteenWallet;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\InventoryIssuedItem;
use App\Models\InventoryItem;
use App\Models\Lead;
use App\Models\Payroll;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\StaffPayslip;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\TransportRoute;
use App\Models\TransportStudentAssignment;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Unified generator for downloadable multi-sheet Excel (.xlsx) reports and
 * structured chat summaries across every ERP domain, with per-report RBAC.
 */
class ErpReportService
{
    public const TYPES = [
        'income' => 'Income Report',
        'fee_defaulters' => 'Fee Defaulters & Pending Dues Report',
        'expenses' => 'Expense & Outflow Report',
        'fee_collections' => 'Fee Collection & Payment Mode Report',
        'student_attendance' => 'Student Attendance & Low-Attendance (<75%) Report',
        'exam_results' => 'Exam Broadsheet & Class Result Report',
        'staff_attendance_leave' => 'Staff Attendance & Leave Report',
        'payroll' => 'Payroll & Salary Disbursement Report',
        'admission_leads' => 'Admission Enquiries & Lead Pipeline Report',
        'transport_hostel' => 'Transport Roster & Hostel Occupancy Report',
        'inventory_canteen' => 'Inventory Stock & Canteen Sales Report',
    ];

    public function isValidType(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    public function canGenerate(?User $user, string $type): bool
    {
        if (!$user || $user->isPortalUser() || !$this->isValidType($type)) {
            return false;
        }

        if (ModuleAccess::isUnrestricted($user)) {
            return true;
        }

        $canAccountsOrFees = ModuleAccess::allows($user, 'accounts', 'view')
            || (Permissions::roleAllows($user->role, 'fees.view') && ModuleAccess::allows($user, 'fees', 'view'));

        return match ($type) {
            'income', 'fee_defaulters', 'expenses', 'fee_collections' => $canAccountsOrFees,
            'student_attendance' => ModuleAccess::allows($user, 'academics', 'view') || ModuleAccess::allows($user, 'students', 'view'),
            'exam_results' => ModuleAccess::allows($user, 'exams', 'view'),
            'staff_attendance_leave' => ModuleAccess::allows($user, 'hr', 'view'),
            'payroll' => Permissions::roleAllows($user->role, 'payroll.view') && ModuleAccess::allows($user, 'hr', 'view'),
            'admission_leads' => ModuleAccess::allows($user, 'leads', 'view') || ModuleAccess::allows($user, 'front_office', 'view'),
            'transport_hostel' => ModuleAccess::allows($user, 'transport', 'view') || ModuleAccess::allows($user, 'hostel', 'view'),
            'inventory_canteen' => ModuleAccess::allows($user, 'inventory', 'view') || ModuleAccess::allows($user, 'canteen', 'view'),
            default => false,
        };
    }

    /**
     * @return list<string>
     */
    public function allowedTypesFor(?User $user): array
    {
        return array_values(array_filter(
            array_keys(self::TYPES),
            fn (string $type) => $this->canGenerate($user, $type)
        ));
    }

    /**
     * Build JSON summary + clickable .xlsx download link for chat tools.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildChatReport(?User $user, string $type, array $filters = []): array
    {
        if (!$this->canGenerate($user, $type)) {
            return ['error' => "Unauthorized to generate {$type} report."];
        }

        if ($type === 'income') {
            $res = app(IncomeReportService::class)->buildChatReport(
                $filters['date_from'] ?? null,
                $filters['date_to'] ?? null
            );
            $res['report_type'] = 'income';
            return $res;
        }

        $dataset = $this->collect($user, $type, $filters);
        $url = $this->downloadUrl($type, $filters);
        $title = self::TYPES[$type];

        return [
            'report_type' => $type,
            'title' => $title,
            'download_url' => $url,
            'markdown_link' => "[📥 Download {$title} (.xlsx)]({$url})",
            'summary' => $dataset['summary'],
            'highlights' => $dataset['highlights'] ?? [],
        ];
    }

    /**
     * Build downloadable multi-sheet Excel binary + filename.
     *
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, binary: string}
     */
    public function buildWorkbook(?User $user, string $type, array $filters = []): array
    {
        abort_unless($this->canGenerate($user, $type), 403, 'Unauthorized to download this report.');

        if ($type === 'income') {
            $incomeSvc = app(IncomeReportService::class);
            $period = $incomeSvc->resolvePeriod($filters['date_from'] ?? null, $filters['date_to'] ?? null);
            return [
                'filename' => "income_report_{$period['from']}_to_{$period['to']}.xlsx",
                'binary' => $incomeSvc->buildWorkbook($filters['date_from'] ?? null, $filters['date_to'] ?? null),
            ];
        }

        $dataset = $this->collect($user, $type, $filters);
        $slug = Str::slug($type, '_');

        return [
            'filename' => "{$slug}_" . now()->format('Y_m_d') . '.xlsx',
            'binary' => SimpleXlsx::build($dataset['sheets']),
        ];
    }

    /**
     * Offline / fallback readable summary with download button.
     *
     * @param  array<string, mixed>  $filters
     */
    public function formatAsMarkdown(?User $user, string $type, array $filters = []): string
    {
        if (!$this->canGenerate($user, $type)) {
            return '🚫 Aapko yeh report generate ya download karne ki permission nahi hai.';
        }

        if ($type === 'income') {
            return app(IncomeReportService::class)->formatAsMarkdown(
                $filters['date_from'] ?? null,
                $filters['date_to'] ?? null
            );
        }

        $report = $this->buildChatReport($user, $type, $filters);
        $lines = ["📊 **{$report['title']}**", ''];

        foreach ($report['summary'] as $k => $v) {
            $label = ucwords(str_replace('_', ' ', (string) $k));
            $val = is_float($v) ? number_format($v, 2) : (is_array($v) ? json_encode($v) : (string) $v);
            $lines[] = "- **{$label}:** {$val}";
        }

        $lines[] = '';
        $lines[] = $report['markdown_link'];

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function downloadUrl(string $type, array $filters): string
    {
        $query = array_filter([
            'from' => $filters['date_from'] ?? null,
            'to' => $filters['date_to'] ?? null,
            'class_name' => $filters['class_name'] ?? null,
            'exam_name' => $filters['exam_name'] ?? null,
            'scope' => $filters['scope'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return route('school.help-center.chatbot.report', ['type' => $type] + $query, false);
    }

    /**
     * Dispatch dataset + workbook sheets collection by report type.
     *
     * @param  array<string, mixed>  $filters
     * @return array{summary: array<string, mixed>, highlights?: array<int, mixed>, sheets: array<string, array<int, array<int, scalar|null>>>}
     */
    private function collect(?User $user, string $type, array $filters): array
    {
        return match ($type) {
            'fee_defaulters' => $this->collectFeeDefaulters($filters),
            'expenses' => $this->collectExpenses($filters),
            'fee_collections' => $this->collectFeeCollections($filters),
            'student_attendance' => $this->collectStudentAttendance($filters),
            'exam_results' => $this->collectExamResults($filters),
            'staff_attendance_leave' => $this->collectStaffAttendanceLeave($filters),
            'payroll' => $this->collectPayroll($filters),
            'admission_leads' => $this->collectAdmissionLeads($filters),
            'transport_hostel' => $this->collectTransportHostel($user, $filters),
            'inventory_canteen' => $this->collectInventoryCanteen($user, $filters),
            default => ['summary' => [], 'sheets' => ['Summary' => [['No data']]]],
        };
    }

    private function resolvePeriod(array $filters): array
    {
        $from = $this->parseDate($filters['date_from'] ?? null) ?? now()->startOfMonth();
        $to = $this->parseDate($filters['date_to'] ?? null) ?? now()->endOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        return ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'label' => $from->format('d M Y') . ' to ' . $to->format('d M Y')];
    }

    private function parseDate(?string $val): ?Carbon
    {
        $v = trim((string) $val);
        if ($v === '') {
            return null;
        }
        try {
            return Carbon::parse($v);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function collectFeeDefaulters(array $filters): array
    {
        $classFilter = strtolower(trim((string) ($filters['class_name'] ?? '')));
        $scope = strtolower(trim((string) ($filters['scope'] ?? 'all')));
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $allocs = Schema::hasTable('student_fee_allocations')
            ? StudentFeeAllocation::with(['student.guardian', 'student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'feeMaster.feeType'])
                ->outstanding()->get()
            : collect();

        $byStudent = [];
        $headRows = [['Admission No', 'Student Name', 'Class', 'Section', 'Fee Head', 'Due Date', 'Final Amount', 'Paid', 'Balance Due']];
        $totalDue = 0.0;

        foreach ($allocs as $a) {
            $st = $a->student;
            $bal = (float) $a->balance;
            if (!$st || $bal <= 0) {
                continue;
            }
            $enr = $st->latestEnrollment;
            $cName = (string) ($enr?->schoolClass?->name ?? 'Unassigned');
            if ($classFilter !== '' && !str_contains(strtolower($cName), $classFilter)) {
                continue;
            }
            $dueDate = $a->feeMaster?->due_date ? Carbon::parse($a->feeMaster->due_date)->toDateString() : '';
            if ($scope === 'this_month' && ($dueDate === '' || $dueDate < $monthStart || $dueDate > $monthEnd)) {
                continue;
            }

            $totalDue += $bal;
            $secName = (string) ($enr?->section?->name ?? '—');
            $headName = (string) ($a->feeMaster?->feeType?->name ?? 'Fee');

            $headRows[] = [$st->admission_no, trim($st->first_name . ' ' . $st->last_name), $cName, $secName, $headName, $dueDate ?: '—', (float) $a->final_amount, (float) $a->paid_amount, $bal];

            if (!isset($byStudent[$st->id])) {
                $byStudent[$st->id] = [
                    'admission_no' => $st->admission_no,
                    'student_name' => trim($st->first_name . ' ' . $st->last_name),
                    'class' => $cName,
                    'section' => $secName,
                    'guardian' => $st->guardian?->father_name ?? $st->guardian?->mother_name ?? '—',
                    'heads_count' => 0,
                    'due' => 0.0,
                ];
            }
            $byStudent[$st->id]['heads_count']++;
            $byStudent[$st->id]['due'] = round($byStudent[$st->id]['due'] + $bal, 2);
        }

        usort($byStudent, fn ($a, $b) => $b['due'] <=> $a['due']);
        $studentSheet = [['Admission No', 'Student Name', 'Class', 'Section', 'Guardian Name', 'Pending Heads', 'Total Due (INR)']];
        foreach ($byStudent as $row) {
            $studentSheet[] = [$row['admission_no'], $row['student_name'], $row['class'], $row['section'], $row['guardian'], $row['heads_count'], $row['due']];
        }

        return [
            'summary' => [
                'currency' => 'INR',
                'scope' => $scope === 'this_month' ? now()->format('F Y') : 'All Outstanding',
                'class_filter' => $filters['class_name'] ?? 'All Classes',
                'total_defaulters' => count($byStudent),
                'total_pending_amount' => round($totalDue, 2),
            ],
            'highlights' => array_slice(array_map(fn ($r) => [
                'student_name' => $r['student_name'],
                'class' => $r['class'],
                'due' => $r['due'],
            ], $byStudent), 0, 10),
            'sheets' => [
                'Summary' => [
                    ['Fee Defaulters Report', $filters['class_name'] ?? 'All Classes'],
                    ['Total Defaulter Students', count($byStudent)],
                    ['Total Pending Due (INR)', round($totalDue, 2)],
                ],
                'Defaulters By Student' => $studentSheet,
                'Unpaid Fee Heads' => $headRows,
            ],
        ];
    }

    private function collectExpenses(array $filters): array
    {
        $period = $this->resolvePeriod($filters);
        $expenses = Schema::hasTable('expenses')
            ? Expense::with('expenseHead')->whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->orderByDesc('date')->get()
            : collect();

        $total = round((float) $expenses->sum('amount'), 2);
        $byHead = $expenses->groupBy(fn ($e) => $e->expenseHead?->name ?? $e->category ?? 'General')
            ->map(fn ($grp, $head) => ['head' => $head, 'count' => $grp->count(), 'amount' => round((float) $grp->sum('amount'), 2)])
            ->sortByDesc('amount')->values()->all();

        $summarySheet = [['Expense Report Period', $period['label']], ['Total Entries', $expenses->count()], ['Total Expenses (INR)', $total], ['', ''], ['Expense Head / Category', 'Amount (INR)']];
        foreach ($byHead as $h) {
            $summarySheet[] = [$h['head'], $h['amount']];
        }

        $detailSheet = [['Date', 'Invoice No', 'Head / Category', 'Title', 'Amount (INR)']];
        foreach ($expenses as $e) {
            $detailSheet[] = [(string) $e->date, (string) ($e->invoice_no ?? $e->invoice_number ?? '—'), (string) ($e->expenseHead?->name ?? $e->category ?? 'General'), PiiSanitizer::scrub((string) ($e->title ?? $e->name ?? 'Expense')), round((float) $e->amount, 2)];
        }

        return [
            'summary' => ['currency' => 'INR', 'period' => $period['label'], 'entries_count' => $expenses->count(), 'total_expenses' => $total],
            'highlights' => $byHead,
            'sheets' => ['Summary' => $summarySheet, 'Expense Vouchers' => $detailSheet],
        ];
    }

    private function collectFeeCollections(array $filters): array
    {
        $period = $this->resolvePeriod($filters);
        $payments = Schema::hasTable('fee_payments')
            ? FeePayment::with('student')->whereDate('payment_date', '>=', $period['from'])->whereDate('payment_date', '<=', $period['to'])->orderByDesc('payment_date')->get()
            : collect();

        $total = round((float) $payments->sum('amount_paid'), 2);
        $byMode = $payments->groupBy(fn ($p) => $p->payment_method ?: 'Cash')
            ->map(fn ($grp, $mode) => ['mode' => $mode, 'count' => $grp->count(), 'amount' => round((float) $grp->sum('amount_paid'), 2)])
            ->sortByDesc('amount')->values()->all();

        $summarySheet = [['Fee Collection Report', $period['label']], ['Total Receipts', $payments->count()], ['Total Collected (INR)', $total], ['', ''], ['Payment Mode', 'Amount (INR)']];
        foreach ($byMode as $m) {
            $summarySheet[] = [$m['mode'], $m['amount']];
        }

        $receiptSheet = [['Date', 'Receipt No', 'Admission No', 'Student Name', 'Mode', 'Amount Paid (INR)']];
        foreach ($payments as $p) {
            $receiptSheet[] = [(string) $p->payment_date, (string) $p->invoice_no, (string) ($p->student?->admission_no ?? '—'), $p->student ? trim($p->student->first_name . ' ' . $p->student->last_name) : 'Student', (string) ($p->payment_method ?? 'Cash'), round((float) $p->amount_paid, 2)];
        }

        return [
            'summary' => ['currency' => 'INR', 'period' => $period['label'], 'receipts_count' => $payments->count(), 'total_collected' => $total],
            'highlights' => $byMode,
            'sheets' => ['Summary' => $summarySheet, 'Receipts' => $receiptSheet],
        ];
    }

    private function collectStudentAttendance(array $filters): array
    {
        $period = $this->resolvePeriod($filters);
        $classFilter = strtolower(trim((string) ($filters['class_name'] ?? '')));

        $students = Schema::hasTable('students')
            ? Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])->where('status', 'active')->orderBy('first_name')->get()
            : collect();

        if ($classFilter !== '') {
            $students = $students->filter(fn ($s) => str_contains(strtolower((string) ($s->latestEnrollment?->schoolClass?->name ?? '')), $classFilter));
        }

        $attByStudent = Schema::hasTable('attendances')
            ? Attendance::where('type', 'student')->whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->get()->groupBy('student_id')
            : collect();

        $registerRows = [['Admission No', 'Student Name', 'Class', 'Section', 'Marked Days', 'Present', 'Absent', 'Late', 'Attendance %']];
        $lowRows = [['Admission No', 'Student Name', 'Class', 'Present / Marked', 'Attendance %']];
        $lowCount = 0;

        foreach ($students as $st) {
            $rows = $attByStudent->get($st->id, collect());
            $marked = $rows->count();
            $present = $rows->filter(fn ($r) => in_array(strtolower((string) $r->status), ['present', 'late'], true))->count();
            $absent = $rows->filter(fn ($r) => strtolower((string) $r->status) === 'absent')->count();
            $late = $rows->filter(fn ($r) => strtolower((string) $r->status) === 'late')->count();
            $pct = $marked > 0 ? round(($present / $marked) * 100, 1) : null;

            $enr = $st->latestEnrollment;
            $cName = (string) ($enr?->schoolClass?->name ?? '—');
            $secName = (string) ($enr?->section?->name ?? '—');
            $fullName = trim($st->first_name . ' ' . $st->last_name);

            $registerRows[] = [$st->admission_no, $fullName, $cName, $secName, $marked, $present, $absent, $late, $pct !== null ? $pct . '%' : 'Not Marked'];
            if ($pct !== null && $pct < 75.0) {
                $lowCount++;
                $lowRows[] = [$st->admission_no, $fullName, $cName, "{$present}/{$marked}", $pct . '%'];
            }
        }

        return [
            'summary' => [
                'period' => $period['label'],
                'class_filter' => $filters['class_name'] ?? 'All Classes',
                'students_included' => $students->count(),
                'below_75_percent_count' => $lowCount,
            ],
            'sheets' => [
                'Summary' => [
                    ['Student Attendance Report', $period['label']],
                    ['Students Included', $students->count()],
                    ['Below 75% Attendance Alert Count', $lowCount],
                ],
                'Student Register' => $registerRows,
                'Below 75% Alert' => $lowRows,
            ],
        ];
    }

    private function collectExamResults(array $filters): array
    {
        $classFilter = strtolower(trim((string) ($filters['class_name'] ?? '')));
        $examFilter = trim((string) ($filters['exam_name'] ?? ''));

        $examQ = Schema::hasTable('exams') ? Exam::query()->latest('id') : null;
        $exam = $examQ ? ($examFilter !== '' ? $examQ->where('name', 'like', "%{$examFilter}%")->first() : $examQ->first()) : null;

        if (!$exam) {
            return [
                'summary' => ['exam_name' => 'None', 'students_evaluated' => 0],
                'sheets' => ['Summary' => [['No matching exam found']]],
            ];
        }

        $marks = ExamMark::with(['schedule.subject', 'schedule.schoolClass', 'student'])
            ->whereHas('schedule', fn ($q) => $q->where('exam_id', $exam->id))
            ->get();

        if ($classFilter !== '') {
            $marks = $marks->filter(fn ($m) => str_contains(strtolower((string) ($m->schedule?->schoolClass?->name ?? '')), $classFilter));
        }

        $byStudent = [];
        $byClass = [];
        $detailRows = [['Admission No', 'Student Name', 'Class', 'Subject', 'Marks Obtained', 'Max Marks', 'Pass Marks', 'Grade', 'Status']];

        foreach ($marks as $m) {
            if (!$m->student || !$m->schedule) {
                continue;
            }
            $cName = (string) ($m->schedule->schoolClass?->name ?? 'Class');
            $subName = (string) ($m->schedule->subject?->name ?? 'Subject');
            $obt = (float) $m->marks_obtained;
            $max = (float) ($m->schedule->max_marks ?? 100);
            $pass = (float) ($m->schedule->pass_marks ?? 35);
            $passed = $obt >= $pass;

            $detailRows[] = [$m->student->admission_no, trim($m->student->first_name . ' ' . $m->student->last_name), $cName, $subName, $obt, $max, $pass, (string) ($m->grade ?? '—'), $passed ? 'Pass' : 'Fail'];

            $sid = $m->student_id;
            if (!isset($byStudent[$sid])) {
                $byStudent[$sid] = ['admission_no' => $m->student->admission_no, 'name' => trim($m->student->first_name . ' ' . $m->student->last_name), 'class' => $cName, 'obtained' => 0.0, 'max' => 0.0, 'passed_all' => true];
            }
            $byStudent[$sid]['obtained'] += $obt;
            $byStudent[$sid]['max'] += $max;
            if (!$passed) {
                $byStudent[$sid]['passed_all'] = false;
            }

            if (!isset($byClass[$cName])) {
                $byClass[$cName] = ['students' => []];
            }
            $byClass[$cName]['students'][$sid] = true;
        }

        $broadsheet = [['Admission No', 'Student Name', 'Class', 'Total Obtained', 'Total Max', 'Percentage', 'Result']];
        $passedStudents = 0;
        $pctSum = 0.0;

        foreach ($byStudent as $st) {
            $pct = $st['max'] > 0 ? round(($st['obtained'] / $st['max']) * 100, 1) : 0.0;
            $pctSum += $pct;
            if ($st['passed_all']) {
                $passedStudents++;
            }
            $broadsheet[] = [$st['admission_no'], $st['name'], $st['class'], $st['obtained'], $st['max'], $pct . '%', $st['passed_all'] ? 'Pass' : 'Needs Support'];
        }

        $totalEval = count($byStudent);
        $avgPct = $totalEval > 0 ? round($pctSum / $totalEval, 1) : 0.0;
        $passPct = $totalEval > 0 ? round(($passedStudents / $totalEval) * 100, 1) : 0.0;

        return [
            'summary' => [
                'exam_name' => $exam->name,
                'class_filter' => $filters['class_name'] ?? 'All Classes',
                'students_evaluated' => $totalEval,
                'overall_average_percent' => $avgPct,
                'overall_pass_percent' => $passPct,
            ],
            'sheets' => [
                'Summary' => [
                    ['Exam Broadsheet Report', $exam->name],
                    ['Students Evaluated', $totalEval],
                    ['Average Percentage', $avgPct . '%'],
                    ['Pass Percentage', $passPct . '%'],
                ],
                'Broadsheet' => $broadsheet,
                'Subject Marks' => $detailRows,
            ],
        ];
    }

    private function collectStaffAttendanceLeave(array $filters): array
    {
        $period = $this->resolvePeriod($filters);
        $staffList = Schema::hasTable('staff') ? Staff::orderBy('first_name')->get() : collect();
        $att = Schema::hasTable('staff_attendances')
            ? StaffAttendance::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->get()->groupBy('staff_id')
            : collect();
        $leaves = Schema::hasTable('staff_leaves')
            ? StaffLeave::with(['staff', 'leaveType'])->whereDate('from_date', '<=', $period['to'])->whereDate('to_date', '>=', $period['from'])->orderByDesc('from_date')->get()
            : collect();

        $attRows = [['Employee ID', 'Name', 'Designation', 'Department', 'Present (P)', 'Late (L)', 'Absent (A)', 'Half Day (H)']];
        foreach ($staffList as $st) {
            $rows = $att->get($st->id, collect());
            $attRows[] = [
                $st->employee_id,
                trim($st->first_name . ' ' . $st->last_name),
                $st->designation,
                $st->department ?? '—',
                $rows->where('status', 'P')->count(),
                $rows->where('status', 'L')->count(),
                $rows->where('status', 'A')->count(),
                $rows->where('status', 'H')->count(),
            ];
        }

        $leaveRows = [['Employee ID', 'Staff Name', 'Leave Type', 'From Date', 'To Date', 'Days', 'Status']];
        foreach ($leaves as $l) {
            $leaveRows[] = [
                $l->staff?->employee_id ?? '—',
                $l->staff ? trim($l->staff->first_name . ' ' . $l->staff->last_name) : 'Staff',
                $l->leaveType?->name ?? 'Leave',
                $l->from_date?->toDateString() ?? '—',
                $l->to_date?->toDateString() ?? '—',
                (int) $l->days_count,
                $l->status,
            ];
        }

        $pendingCount = $leaves->filter(fn ($l) => strtolower((string) $l->status) === 'pending')->count();

        return [
            'summary' => [
                'period' => $period['label'],
                'total_staff' => $staffList->count(),
                'leave_applications_in_period' => $leaves->count(),
                'pending_leave_requests' => $pendingCount,
            ],
            'sheets' => [
                'Summary' => [
                    ['Staff Attendance & Leave Report', $period['label']],
                    ['Total Staff', $staffList->count()],
                    ['Leave Applications', $leaves->count()],
                    ['Pending Approvals', $pendingCount],
                ],
                'Staff Attendance' => $attRows,
                'Leave Applications' => $leaveRows,
            ],
        ];
    }

    private function collectPayroll(array $filters): array
    {
        $runs = Schema::hasTable('payrolls') ? Payroll::latest('id')->take(6)->get() : collect();
        $latest = $runs->first();
        $payslips = ($latest && Schema::hasTable('staff_payslips'))
            ? StaffPayslip::with('staff')->where('payroll_id', $latest->id)->get()
            : collect();

        $runSheet = [['Month / Year', 'Total Staff', 'Gross Amount (INR)', 'Deductions (INR)', 'Net Total (INR)', 'Status', 'Payment Date']];
        foreach ($runs as $r) {
            $runSheet[] = [$r->month_year, (int) $r->total_staff, (float) $r->gross_amount, (float) $r->total_deductions, (float) $r->net_total, $r->status, (string) ($r->payment_date ?? '—')];
        }

        $slipSheet = [['Employee ID', 'Staff Name', 'Designation', 'Basic Salary', 'Allowances', 'Deductions', 'Net Salary', 'Status']];
        foreach ($payslips as $ps) {
            $slipSheet[] = [
                $ps->staff?->employee_id ?? '—',
                $ps->staff ? trim($ps->staff->first_name . ' ' . $ps->staff->last_name) : 'Staff',
                $ps->staff?->designation ?? '—',
                (float) $ps->basic_salary,
                (float) $ps->allowances,
                (float) $ps->deductions,
                (float) $ps->net_salary,
                $ps->status,
            ];
        }

        return [
            'summary' => [
                'currency' => 'INR',
                'latest_payroll_month' => $latest?->month_year ?? 'None Generated',
                'latest_staff_count' => (int) ($latest?->total_staff ?? 0),
                'latest_net_total' => round((float) ($latest?->net_total ?? 0), 2),
                'latest_status' => $latest?->status ?? 'N/A',
            ],
            'sheets' => [
                'Summary' => [
                    ['Payroll Report'],
                    ['Latest Month', $latest?->month_year ?? 'None'],
                    ['Staff Count', (int) ($latest?->total_staff ?? 0)],
                    ['Net Salary Total (INR)', round((float) ($latest?->net_total ?? 0), 2)],
                ],
                'Payroll Runs' => $runSheet,
                'Latest Payslips' => $slipSheet,
            ],
        ];
    }

    private function collectAdmissionLeads(array $filters): array
    {
        $enquiries = Schema::hasTable('admission_enquiries') ? AdmissionEnquiry::latest()->get() : collect();
        $leads = Schema::hasTable('leads') ? Lead::latest()->get() : collect();

        $enqRows = [['Applicant Name', 'Class Applying For', 'Source', 'Status', 'Next Follow-up']];
        foreach ($enquiries as $e) {
            $enqRows[] = [$e->name, $e->class_applying_for ?? '—', $e->source, $e->status, (string) ($e->next_follow_up ?? '—')];
        }

        $leadRows = [['Student Name', 'Parent Name', 'Class', 'Source', 'Follow-up Date', 'Status']];
        foreach ($leads as $l) {
            $leadRows[] = [$l->student_name, $l->parent_name ?? '—', $l->class_name ?? '—', $l->source_name ?? '—', (string) ($l->follow_up_date ?? '—'), $l->status];
        }

        return [
            'summary' => [
                'total_admission_enquiries' => $enquiries->count(),
                'open_enquiries' => $enquiries->whereNotIn('status', ['Admitted', 'Closed'])->count(),
                'total_crm_leads' => $leads->count(),
                'converted_leads' => $leads->where('status', 'converted')->count(),
            ],
            'sheets' => [
                'Summary' => [
                    ['Admission Enquiries & Leads Report'],
                    ['Total Enquiries', $enquiries->count()],
                    ['Total CRM Leads', $leads->count()],
                    ['Converted Leads', $leads->where('status', 'converted')->count()],
                ],
                'Admission Enquiries' => $enqRows,
                'Lead Pipeline' => $leadRows,
            ],
        ];
    }

    private function collectTransportHostel(?User $user, array $filters): array
    {
        $canT = ModuleAccess::allows($user, 'transport', 'view');
        $canH = ModuleAccess::allows($user, 'hostel', 'view');

        $tRows = [['Route Title', 'Vehicle No', 'Fare (INR)', 'Assigned Students']];
        $assignedStudents = 0;
        if ($canT && Schema::hasTable('transport_routes')) {
            foreach (TransportRoute::with('vehicle')->get() as $r) {
                $cnt = Schema::hasTable('transport_student_assignments')
                    ? TransportStudentAssignment::where('transport_route_id', $r->id)->where('status', 'Active')->count()
                    : 0;
                $assignedStudents += $cnt;
                $tRows[] = [$r->route_title ?? $r->name, $r->vehicle?->vehicle_no ?? $r->vehicle?->vehicle_number ?? '—', (float) $r->fare, $cnt];
            }
        }

        $hRows = [['Hostel Name', 'Room Number', 'Capacity', 'Occupied', 'Vacant Beds']];
        $vacantBeds = 0;
        $occupiedTotal = 0;
        if ($canH && Schema::hasTable('hostel_rooms')) {
            $rooms = HostelRoom::with('hostel')->withCount(['allocations' => fn ($q) => $q->where('status', 'Active')])->get();
            foreach ($rooms as $rm) {
                $cap = (int) ($rm->capacity ?? $rm->bed_count ?? 1);
                $occ = (int) $rm->allocations_count;
                $vac = max(0, $cap - $occ);
                $occupiedTotal += $occ;
                $vacantBeds += $vac;
                $hRows[] = [$rm->hostel?->name ?? 'Hostel', $rm->room_number, $cap, $occ, $vac];
            }
        }

        return [
            'summary' => [
                'transport_assigned_students' => $assignedStudents,
                'hostel_occupied_beds' => $occupiedTotal,
                'hostel_vacant_beds' => $vacantBeds,
            ],
            'sheets' => [
                'Summary' => [
                    ['Transport & Hostel Occupancy Report'],
                    ['Students Using Transport', $assignedStudents],
                    ['Hostel Beds Occupied', $occupiedTotal],
                    ['Hostel Vacant Beds', $vacantBeds],
                ],
                'Transport Routes' => $tRows,
                'Hostel Rooms' => $hRows,
            ],
        ];
    }

    private function collectInventoryCanteen(?User $user, array $filters): array
    {
        $canInv = ModuleAccess::allows($user, 'inventory', 'view');
        $canCant = ModuleAccess::allows($user, 'canteen', 'view');

        $invRows = [['Item Name', 'Stock Quantity', 'Reorder Level', 'Unit Price (INR)', 'Stock Alert']];
        $lowStockCount = 0;
        if ($canInv && Schema::hasTable('inventory_items')) {
            foreach (InventoryItem::orderBy('name')->get() as $it) {
                $qty = (int) ($it->stock_quantity ?? 0);
                $reorder = (int) ($it->reorder_level ?? $it->minimum_stock_level ?? 5);
                $isLow = $qty <= $reorder;
                if ($isLow) {
                    $lowStockCount++;
                }
                $invRows[] = [$it->name, $qty, $reorder, (float) ($it->unit_price ?? 0), $isLow ? 'LOW STOCK' : 'OK'];
            }
        }

        $issuedRows = [['Item Name', 'Issued To', 'Type', 'Qty', 'Issue Date', 'Status']];
        $issuedCount = 0;
        if ($canInv && Schema::hasTable('inventory_issued_items')) {
            foreach (InventoryIssuedItem::with('item')->where('status', 'Issued')->get() as $iss) {
                $issuedCount++;
                $issuedRows[] = [$iss->item?->name ?? 'Item', $iss->issued_to_name, $iss->issued_to_type, (int) $iss->quantity, $iss->issue_date?->toDateString() ?? '—', $iss->status];
            }
        }

        $canteenSales = 0.0;
        $walletBalance = 0.0;
        $canteenRows = [['Order No', 'Payment Method', 'Net Total (INR)', 'Status']];
        if ($canCant && Schema::hasTable('canteen_orders')) {
            $orders = CanteenOrder::where('status', 'paid')->latest()->take(100)->get();
            $canteenSales = round((float) $orders->sum('net_total'), 2);
            foreach ($orders as $o) {
                $canteenRows[] = [$o->order_no, $o->payment_method, (float) $o->net_total, $o->status];
            }
        }
        if ($canCant && Schema::hasTable('canteen_wallets')) {
            $walletBalance = round((float) CanteenWallet::sum('balance'), 2);
        }

        return [
            'summary' => [
                'low_stock_items_count' => $lowStockCount,
                'unreturned_issued_items' => $issuedCount,
                'canteen_paid_sales_inr' => $canteenSales,
                'canteen_total_wallet_balance_inr' => $walletBalance,
            ],
            'sheets' => [
                'Summary' => [
                    ['Inventory & Canteen Report'],
                    ['Low Stock Inventory Items', $lowStockCount],
                    ['Unreturned Issued Items', $issuedCount],
                    ['Canteen Paid Sales (INR)', $canteenSales],
                    ['Canteen Wallet Balances (INR)', $walletBalance],
                ],
                'Inventory Stock' => $invRows,
                'Issued Items' => $issuedRows,
                'Canteen Sales' => $canteenRows,
            ],
        ];
    }
}
