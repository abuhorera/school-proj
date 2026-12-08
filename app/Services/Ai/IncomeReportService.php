<?php

namespace App\Services\Ai;

use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\Income;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Generates live School ERP Income Reports (Accounts Income + Fee Collections - Expenses)
 * for AI chat summaries and multi-sheet Excel (.xlsx) downloads.
 *
 * Strictly enforces Accounts / Fee RBAC and matches DashboardMetrics' no-double-counting
 * rule using fee_payments.accounts_posted_at.
 */
class IncomeReportService
{
    public function canGenerate(?User $user): bool
    {
        if (!$user || $user->isPortalUser()) {
            return false;
        }

        if (ModuleAccess::isUnrestricted($user)) {
            return true;
        }

        $canAccounts = ModuleAccess::allows($user, 'accounts', 'view');
        $canFees = Permissions::roleAllows($user->role, 'fees.view')
            && ModuleAccess::allows($user, 'fees', 'view');

        return $canAccounts || $canFees;
    }

    /**
     * Resolve validated YYYY-MM-DD date window (defaults to current calendar month).
     *
     * @return array{from: string, to: string, label: string}
     */
    public function resolvePeriod(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $fromCarbon = $this->parseDate($dateFrom) ?? now()->startOfMonth();
        $toCarbon = $this->parseDate($dateTo) ?? ($dateFrom ? $fromCarbon->copy()->endOfMonth() : now()->endOfMonth());

        if ($fromCarbon->gt($toCarbon)) {
            [$fromCarbon, $toCarbon] = [$toCarbon, $fromCarbon];
        }

        return [
            'from' => $fromCarbon->toDateString(),
            'to' => $toCarbon->toDateString(),
            'label' => $fromCarbon->format('d M Y') . ' to ' . $toCarbon->format('d M Y'),
        ];
    }

    /**
     * Build sanitized JSON report summary for Gemini tool execution & chat rendering.
     *
     * @return array<string, mixed>
     */
    public function buildChatReport(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $dataset = $this->collectDataset($dateFrom, $dateTo);
        $period = $dataset['period'];

        $downloadUrl = route('school.help-center.chatbot.income-report', [
            'from' => $period['from'],
            'to' => $period['to'],
        ], false);

        return [
            'currency' => 'INR',
            'period' => $period,
            'download_url' => $downloadUrl,
            'markdown_link' => '[📥 Download Income Report (.xlsx)](' . $downloadUrl . ')',
            'summary' => $dataset['summary'],
            'income_by_head' => $dataset['income_by_head'],
            'fee_by_method' => $dataset['fee_by_method'],
            'expense_by_head' => $dataset['expense_by_head'],
            'recent_income_entries' => $dataset['income_entries']->take(10)->map(fn (array $row) => [
                'date' => $row['date'],
                'head' => $row['head'],
                'title' => $row['title'],
                'payment_method' => $row['payment_method'],
                'amount' => $row['amount'],
            ])->values()->all(),
        ];
    }

    /**
     * Build a 4-sheet Excel (.xlsx) workbook for local admin download.
     */
    public function buildWorkbook(?string $dateFrom = null, ?string $dateTo = null): string
    {
        $dataset = $this->collectDataset($dateFrom, $dateTo);
        $period = $dataset['period'];
        $s = $dataset['summary'];

        $summaryRows = [
            ['School ERP — Income Report', '', ''],
            ['Period', $period['label'], $period['from'] . ' .. ' . $period['to']],
            ['Generated At', now()->format('Y-m-d H:i:s'), ''],
            ['', '', ''],
            ['Metric', 'Amount (INR)', 'Notes'],
            ['Accounts Direct/Posted Income', $s['accounts_income_total'], $s['income_entries_count'] . ' entries'],
            ['Total Fee Collections (All Receipts)', $s['fee_collection_total'], $s['fee_receipts_count'] . ' receipts'],
            ['Unposted Fee Receipts Added', $s['unposted_fee_collection'], 'Excludes receipts already posted to Accounts'],
            ['Combined Total Income', $s['combined_total_income'], 'Accounts Income + Unposted Fee Collections'],
            ['Total Expenses', $s['total_expenses'], $s['expense_entries_count'] . ' entries'],
            ['Net Surplus / (Deficit)', $s['net_surplus'], 'Combined Income - Expenses'],
            ['', '', ''],
            ['Income By Head', 'Entries', 'Amount (INR)'],
        ];

        foreach ($dataset['income_by_head'] as $row) {
            $summaryRows[] = [$row['head'], $row['count'], $row['amount']];
        }

        $summaryRows[] = ['', '', ''];
        $summaryRows[] = ['Fee Collection By Method', 'Receipts', 'Amount (INR)'];
        foreach ($dataset['fee_by_method'] as $row) {
            $summaryRows[] = [$row['mode'], $row['count'], $row['amount']];
        }

        $summaryRows[] = ['', '', ''];
        $summaryRows[] = ['Expenses By Head / Category', 'Entries', 'Amount (INR)'];
        foreach ($dataset['expense_by_head'] as $row) {
            $summaryRows[] = [$row['head'], $row['count'], $row['amount']];
        }

        $incomeSheet = [
            ['Date', 'Invoice No', 'Income Head', 'Title', 'Payment Method', 'Amount (INR)'],
        ];
        foreach ($dataset['income_entries'] as $row) {
            $incomeSheet[] = [
                $row['date'],
                $row['invoice_no'],
                $row['head'],
                $row['title'],
                $row['payment_method'],
                $row['amount'],
            ];
        }

        $feeSheet = [
            ['Payment Date', 'Invoice / Receipt No', 'Admission No', 'Student Name', 'Payment Method', 'Posted To Accounts', 'Amount Paid (INR)'],
        ];
        foreach ($dataset['fee_entries'] as $row) {
            $feeSheet[] = [
                $row['payment_date'],
                $row['invoice_no'],
                $row['admission_no'],
                $row['student_name'],
                $row['payment_method'],
                $row['accounts_posted'],
                $row['amount_paid'],
            ];
        }

        $expenseSheet = [
            ['Date', 'Invoice No', 'Expense Head / Category', 'Title', 'Amount (INR)'],
        ];
        foreach ($dataset['expense_entries'] as $row) {
            $expenseSheet[] = [
                $row['date'],
                $row['invoice_no'],
                $row['head'],
                $row['title'],
                $row['amount'],
            ];
        }

        return SimpleXlsx::build([
            'Summary' => $summaryRows,
            'Accounts Income' => $incomeSheet,
            'Fee Receipts' => $feeSheet,
            'Expenses' => $expenseSheet,
        ]);
    }

    /**
     * Format chat-friendly Markdown report when AI fallback runs offline.
     */
    public function formatAsMarkdown(?string $dateFrom = null, ?string $dateTo = null): string
    {
        $report = $this->buildChatReport($dateFrom, $dateTo);
        $s = $report['summary'];
        $p = $report['period'];

        $lines = [
            "💰 **Income Report ({$p['label']})**",
            '',
            '- **Combined Total Income:** ₹' . number_format((float) $s['combined_total_income'], 2),
            '  - Accounts Income Entries: ₹' . number_format((float) $s['accounts_income_total'], 2) . " ({$s['income_entries_count']})",
            '  - Fee Collections Total: ₹' . number_format((float) $s['fee_collection_total'], 2) . " ({$s['fee_receipts_count']} receipts)",
            '- **Total Expenses:** ₹' . number_format((float) $s['total_expenses'], 2) . " ({$s['expense_entries_count']})",
            '- **Net Balance:** ₹' . number_format((float) $s['net_surplus'], 2),
        ];

        if (!empty($report['income_by_head'])) {
            $lines[] = '';
            $lines[] = '**Income Heads:**';
            foreach (array_slice($report['income_by_head'], 0, 8) as $h) {
                $lines[] = "- {$h['head']}: ₹" . number_format((float) $h['amount'], 2);
            }
        }

        if (!empty($report['fee_by_method'])) {
            $lines[] = '';
            $lines[] = '**Fee Collection by Mode:**';
            foreach ($report['fee_by_method'] as $m) {
                $lines[] = "- {$m['mode']}: ₹" . number_format((float) $m['amount'], 2) . " ({$m['count']})";
            }
        }

        $lines[] = '';
        $lines[] = $report['markdown_link'];

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectDataset(?string $dateFrom, ?string $dateTo): array
    {
        $period = $this->resolvePeriod($dateFrom, $dateTo);
        $from = $period['from'];
        $to = $period['to'];

        $incomes = Schema::hasTable('incomes')
            ? Income::with('incomeHead')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->orderByDesc('date')
                ->get()
            : collect();

        $hasPostedCol = Schema::hasTable('fee_payments') && Schema::hasColumn('fee_payments', 'accounts_posted_at');
        $payments = Schema::hasTable('fee_payments')
            ? FeePayment::with('student')
                ->whereDate('payment_date', '>=', $from)
                ->whereDate('payment_date', '<=', $to)
                ->orderByDesc('payment_date')
                ->get()
            : collect();

        $expenses = Schema::hasTable('expenses')
            ? Expense::with('expenseHead')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->orderByDesc('date')
                ->get()
            : collect();

        $incomeEntries = $incomes->map(fn (Income $inc) => [
            'date' => (string) $inc->date,
            'invoice_no' => (string) ($inc->invoice_no ?? $inc->invoice_number ?? '—'),
            'head' => (string) ($inc->incomeHead?->name ?? 'General Income'),
            'title' => PiiSanitizer::scrub((string) ($inc->name ?? 'Income')),
            'payment_method' => (string) ($inc->payment_method ?? 'Cash'),
            'amount' => round((float) $inc->amount, 2),
        ]);

        $feeEntries = $payments->map(fn (FeePayment $p) => [
            'payment_date' => (string) $p->payment_date,
            'invoice_no' => (string) ($p->invoice_no ?? '—'),
            'admission_no' => (string) ($p->student?->admission_no ?? '—'),
            'student_name' => $p->student ? trim($p->student->first_name . ' ' . $p->student->last_name) : 'Student',
            'payment_method' => (string) ($p->payment_method ?? 'Cash'),
            'accounts_posted' => ($hasPostedCol && !empty($p->accounts_posted_at)) ? 'Yes' : 'No',
            'amount_paid' => round((float) $p->amount_paid, 2),
        ]);

        $expenseEntries = $expenses->map(fn (Expense $e) => [
            'date' => (string) $e->date,
            'invoice_no' => (string) ($e->invoice_no ?? $e->invoice_number ?? '—'),
            'head' => (string) ($e->expenseHead?->name ?? $e->category ?? 'General Expense'),
            'title' => PiiSanitizer::scrub((string) ($e->title ?? $e->name ?? 'Expense')),
            'amount' => round((float) $e->amount, 2),
        ]);

        $accountsIncomeTotal = round((float) $incomeEntries->sum('amount'), 2);
        $feeCollectionTotal = round((float) $payments->sum('amount_paid'), 2);
        $unpostedFeeTotal = $hasPostedCol
            ? round((float) $payments->filter(fn ($p) => empty($p->accounts_posted_at))->sum('amount_paid'), 2)
            : $feeCollectionTotal;
        $combinedTotalIncome = round($accountsIncomeTotal + $unpostedFeeTotal, 2);
        $totalExpenses = round((float) $expenseEntries->sum('amount'), 2);

        $incomeByHead = $incomeEntries->groupBy('head')->map(fn ($grp, $head) => [
            'head' => $head,
            'count' => $grp->count(),
            'amount' => round((float) $grp->sum('amount'), 2),
        ])->sortByDesc('amount')->values()->all();

        $feeByMethod = $payments->groupBy(fn ($p) => $p->payment_method ?: 'Cash')->map(fn ($grp, $mode) => [
            'mode' => $mode,
            'count' => $grp->count(),
            'amount' => round((float) $grp->sum('amount_paid'), 2),
        ])->sortByDesc('amount')->values()->all();

        $expenseByHead = $expenseEntries->groupBy('head')->map(fn ($grp, $head) => [
            'head' => $head,
            'count' => $grp->count(),
            'amount' => round((float) $grp->sum('amount'), 2),
        ])->sortByDesc('amount')->values()->all();

        return [
            'period' => $period,
            'summary' => [
                'accounts_income_total' => $accountsIncomeTotal,
                'income_entries_count' => $incomeEntries->count(),
                'fee_collection_total' => $feeCollectionTotal,
                'fee_receipts_count' => $payments->count(),
                'unposted_fee_collection' => $unpostedFeeTotal,
                'combined_total_income' => $combinedTotalIncome,
                'total_expenses' => $totalExpenses,
                'expense_entries_count' => $expenseEntries->count(),
                'net_surplus' => round($combinedTotalIncome - $totalExpenses, 2),
            ],
            'income_by_head' => $incomeByHead,
            'fee_by_method' => $feeByMethod,
            'expense_by_head' => $expenseByHead,
            'income_entries' => $incomeEntries,
            'fee_entries' => $feeEntries,
            'expense_entries' => $expenseEntries,
        ];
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
}
