<?php

namespace App\Http\Controllers;

use App\Models\FeePayment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Services\Fees\FeeReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Fee reports and their CSV export. Needs fees.reports (accountants and admins).
 */
class ReportController extends Controller
{
    public function index(Request $request, FeeReportService $reports)
    {
        [$filters, $key] = $this->filters($request);
        $report = $reports->build($key, $filters);
        $payments = $reports->payments($filters);

        $cashierIds = DB::table('fee_payments')->whereNotNull('received_by')->distinct()->pluck('received_by');

        return view('fees.reports', [
            'school' => School::first(), 'key' => $key, 'report' => $report, 'reportNames' => FeeReportService::REPORTS,
            'from' => $filters['from'], 'to' => $filters['to'],
            'received' => round((float) $payments->sum('amount_paid'), 2), 'receiptCount' => $payments->count(),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'cashiers' => DB::table('users')->whereIn('id', $cashierIds)->orderBy('name')->get(['id', 'name']),
            'modes' => FeePayment::withVoided()->distinct()->orderBy('payment_method')->pluck('payment_method'),
            'query' => $request->only(['report', 'from', 'to', 'class_id', 'cashier_id', 'mode']),
        ]);
    }

    public function export(Request $request, string $key, FeeReportService $reports)
    {
        abort_unless(isset(FeeReportService::REPORTS[$key]), 404);
        [$filters] = $this->filters($request, $key);
        $report = $reports->build($key, $filters);

        $name = sprintf('fee-%s-%s-to-%s.csv', $key, $filters['from']->toDateString(), $filters['to']->toDateString());

        return response($reports->toCsv($report), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ]);
    }

    /** @return array{0: array{from: Carbon, to: Carbon, class_id: ?int, cashier_id: ?int, mode: ?string}, 1: string} */
    private function filters(Request $request, ?string $forcedKey = null): array
    {
        $data = $request->validate([
            'report' => 'nullable|string',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'class_id' => 'nullable|integer',
            'cashier_id' => 'nullable|integer',
            'mode' => 'nullable|string|max:50',
        ]);

        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->startOfDay() : now()->startOfDay();
        if ($from->diffInDays($to) > 400) {
            abort(422, 'Choose a period of at most 400 days.');
        }

        $key = $forcedKey ?? ($data['report'] ?? 'heads');
        if (!isset(FeeReportService::REPORTS[$key])) {
            $key = 'heads';
        }

        return [[
            'from' => $from, 'to' => $to,
            'class_id' => !empty($data['class_id']) ? (int) $data['class_id'] : null,
            'cashier_id' => !empty($data['cashier_id']) ? (int) $data['cashier_id'] : null,
            'mode' => $data['mode'] ?? null,
        ], $key];
    }
}
