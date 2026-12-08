<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\FeeMaster;
use App\Models\StudentFeeAllocation;
use App\Models\FeePayment;
use App\Models\FeeDiscount;
use App\Models\FeeFineWaiver;
use App\Services\Fees\FeeAdjustmentService;
use App\Services\Fees\FeeCollectionService;
use App\Services\Fees\LateFineCalculator;
use App\Services\Fees\FeeStructureService;
use App\Services\Fees\DueService;
use App\Services\Fees\ReminderQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class FeeController extends Controller
{
    // =========================================================================
    // 1. FEES DASHBOARD (/school/fees-dashboard)
    // =========================================================================
    public function dashboard()
    {
        $school = School::first();
        $totalCollected = FeePayment::sum('amount_paid');
        $totalAllocations = StudentFeeAllocation::sum('final_amount');
        $totalDue = StudentFeeAllocation::outstanding()->sum(DB::raw(StudentFeeAllocation::balanceSql()));
        $totalDiscounts = DB::table('student_fee_allocations')->sum('discount_amount');
        // Gateway / bank money that arrived but has not become a receipt yet (it is not in Collected or Due).
        $onlineWaiting = (float) \App\Models\OnlinePayment::awaitingPosting()->sum('amount') + (float) \App\Models\FeeChallan::awaitingPosting()->sum('amount');
        $onlineWaitingCount = \App\Models\OnlinePayment::awaitingPosting()->count() + \App\Models\FeeChallan::awaitingPosting()->count();

        $today = Carbon::today()->format('Y-m-d');
        $collectedToday = FeePayment::whereDate('payment_date', $today)->sum('amount_paid');

        // Top defaulters: largest amount owed first, with the oldest unpaid due date
        $owed = StudentFeeAllocation::outstanding()
            ->whereHas('student')
            ->join('fee_masters', 'fee_masters.id', '=', 'student_fee_allocations.fee_master_id')
            ->groupBy('student_fee_allocations.student_id')
            ->selectRaw('student_fee_allocations.student_id, SUM(' . StudentFeeAllocation::balanceSql() . ') as due, MIN(fee_masters.due_date) as oldest_due')
            ->havingRaw('SUM(' . StudentFeeAllocation::balanceSql() . ') > 0')
            ->orderByDesc('due')
            ->limit(10)
            ->get()
            ->keyBy('student_id');
        $defaulters = Student::with(['latestEnrollment.schoolClass'])
            ->whereIn('id', $owed->keys())
            ->get()
            ->each(function ($st) use ($owed) {
                $st->setAttribute('fee_due', (float) $owed[$st->id]->due);
                $st->setAttribute('oldest_due', $owed[$st->id]->oldest_due ? Carbon::parse($owed[$st->id]->oldest_due) : null);
            })
            ->sortByDesc('fee_due')
            ->values();

        // Recent 5 payments
        $recentPayments = FeePayment::with(['student.latestEnrollment.schoolClass'])
            ->latest('payment_date')
            ->take(5)
            ->get();

        // Collections per day for the last 15 days (voided receipts excluded)
        $from = Carbon::today()->subDays(14);
        $perDay = FeePayment::whereDate('payment_date', '>=', $from->toDateString())
            ->selectRaw('DATE(payment_date) as d, SUM(amount_paid) as total')
            ->groupBy('d')
            ->pluck('total', 'd');
        $trend = collect(range(0, 14))->map(function ($i) use ($from, $perDay) {
            $day = $from->copy()->addDays($i);
            return ['label' => $day->format('d M'), 'amount' => round((float) ($perDay[$day->toDateString()] ?? 0), 2)];
        });

        $modeSplit = $this->collectionByMode();

        return view('fees.dashboard', compact(
            'school', 'totalCollected', 'totalDue', 'collectedToday',
            'totalAllocations', 'totalDiscounts', 'onlineWaiting', 'onlineWaitingCount', 'defaulters', 'recentPayments',
            'trend', 'modeSplit'
        ));
    }

    /**
     * Money collected per payment mode (all time, voids excluded). Split
     * payments are counted through their individual tenders.
     *
     * @return array<string, array{amount: float, pct: float}>
     */
    private function collectionByMode(): array
    {
        $bucket = function (?string $method): string {
            $m = strtolower((string) $method);
            return match (true) {
                str_contains($m, 'cash') => 'Cash',
                str_contains($m, 'upi') || str_contains($m, 'qr') => 'UPI',
                str_contains($m, 'card') || str_contains($m, 'pos') => 'Card',
                str_contains($m, 'bank') || str_contains($m, 'cheque') || str_contains($m, 'neft') => 'Bank / Cheque',
                default => 'Other',
            };
        };

        $totals = ['Cash' => 0.0, 'UPI' => 0.0, 'Card' => 0.0, 'Bank / Cheque' => 0.0, 'Other' => 0.0];

        $direct = FeePayment::whereNotIn('payment_method', [\App\Services\Fees\FeeCollectionService::SPLIT_MODE, 'Split Tender'])
            ->selectRaw('payment_method, SUM(amount_paid) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');
        foreach ($direct as $method => $total) {
            $totals[$bucket($method)] += (float) $total;
        }

        $splits = DB::table('fee_payment_splits')
            ->join('fee_payments', 'fee_payments.id', '=', 'fee_payment_splits.fee_payment_id')
            ->where('fee_payments.status', '!=', FeePayment::STATUS_VOIDED)
            ->selectRaw('fee_payment_splits.tender_mode, SUM(fee_payment_splits.amount) as total')
            ->groupBy('fee_payment_splits.tender_mode')
            ->pluck('total', 'tender_mode');
        foreach ($splits as $mode => $total) {
            $totals[$bucket($mode)] += (float) $total;
        }

        $sum = array_sum($totals);

        return collect($totals)
            ->map(fn ($amount) => ['amount' => round($amount, 2), 'pct' => $sum > 0 ? round($amount / $sum * 100, 1) : 0.0])
            ->all();
    }

    // =========================================================================
    // 2. COLLECT FEES (POS Counter) (/school/collect-fees)
    // =========================================================================
    public function collect(Request $request, LateFineCalculator $fines, \App\Services\Fees\CounterStudentFinder $finder)
    {
        $school = School::first();
        $classes = SchoolClass::orderBy('name')->get();

        // Every way of finding a student obeys the chosen class / section (see CounterStudentFinder).
        $found = $finder->resolve($request->only(['class_id', 'section_id', 'search', 'admission_no', 'student_id', 'due_only']));
        $selectedStudent = $found['student_id']
            ? Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'feeAllocations.feeMaster.feeType.feeGroup', 'feePayments'])->find($found['student_id'])
            : null;
        $filteredStudents = $found['list'] ?? collect();
        $sections = $finder->sectionsFor($found['class_id']);

        // If a student is selected, prepare financial data and fee groups
        $groupedAllocations = collect();
        $paymentHistory = collect();
        $totalAssigned = 0;
        $totalPaid = 0;
        $totalConcession = 0;
        $totalFine = 0;
        $balanceDue = 0;
        $discounts = FeeDiscount::where('is_active', true)->orderBy('name')->get()->filter->isUsable()->values();
        $bankAccounts = DB::table('bank_accounts')->get();
        $fineDue = [];
        $pendingConcessions = collect();

        if ($selectedStudent) {
            $pendingConcessions = \App\Models\FeeConcessionRequest::with(['discount', 'requester'])
                ->where('student_id', $selectedStudent->id)->where('status', \App\Models\FeeConcessionRequest::PENDING)
                ->latest('id')->get();

            // Get allocations with masters, fee types, and groups
            // "This session" shows only fee items priced in the current session.
            $allocations = StudentFeeAllocation::with(['feeMaster.feeType.feeGroup', 'payments'])
                ->where('student_id', $selectedStudent->id)
                ->when($request->input('fees_scope') === 'session', fn ($q) => $q->whereHas('feeMaster', fn ($m) => $m->where('session_id', \App\Models\AcademicSession::currentId())))
                ->get();

            // Group by fee group name
            $groupedAllocations = $allocations->groupBy(function($item) {
                return $item->feeMaster?->feeType?->feeGroup?->name ?? 'General Fees';
            });

            // Financial metrics — all derived from the allocations so they always agree
            $totalAssigned = $allocations->sum(fn ($a) => $a->gross_amount);
            $totalConcession = $allocations->sum(fn ($a) => (float) $a->discount_amount);
            $totalPaid = $allocations->sum(fn ($a) => (float) $a->paid_amount);
            $balanceDue = $allocations->sum(fn ($a) => $a->balance);

            // Late fines still due on each head, as of today
            foreach ($allocations as $a) {
                $fineDue[$a->id] = $fines->due($a);
            }
            $totalFine = array_sum($fineDue);

            // Payment history (reverted receipts stay listed, marked VOID)
            $paymentHistory = FeePayment::withVoided()->with(['allocation.feeMaster.feeType.feeGroup', 'items.allocation.feeMaster.feeType.feeGroup', 'voidedBy'])
                ->where('student_id', $selectedStudent->id)
                ->orderBy('payment_date', 'desc')
                ->orderByDesc('id')
                ->get();
        }

        $activeShift = DB::table('cashier_shifts')->where('status', 'open')->where('user_id', $request->user()->id)->latest('id')->first();
        $creditBalance = $selectedStudent ? app(\App\Services\Fees\FeeCredit::class)->balance($selectedStudent->id) : 0.0;
        $creditEntries = $selectedStudent
            ? DB::table('fee_credit_entries')->where('student_id', $selectedStudent->id)->orderByDesc('id')->take(8)->get() : collect();
        $idempotencyKey = (string) \Illuminate\Support\Str::uuid();

        // Siblings: same father or mother phone number (exact). Names are never matched — too many false hits.
        $detectedSiblings = $selectedStudent ? $this->siblingsOf($selectedStudent, 3) : collect();
        $siblingDiscount = $this->siblingDiscount();

        return view('fees.collect', compact(
            'school', 'classes', 'sections', 'found', 'selectedStudent', 'filteredStudents',
            'groupedAllocations', 'paymentHistory', 'totalAssigned', 'totalPaid',
            'totalConcession', 'totalFine', 'balanceDue',
            'discounts', 'bankAccounts', 'activeShift', 'detectedSiblings', 'fineDue',
            'siblingDiscount', 'pendingConcessions', 'idempotencyKey', 'creditBalance', 'creditEntries'
        ));
    }

    public function storePayment(\App\Http\Requests\Fees\StoreFeePaymentRequest $request, FeeCollectionService $collector)
    {
        $student = Student::findOrFail($request->student_id);

        $items = [];
        foreach ($request->input('fees', []) as $row) {
            $id = $row['item_id'];
            $items[$id]['amount'] = ($items[$id]['amount'] ?? 0) + (float) ($row['amount'] ?? 0);
            $items[$id]['fine'] = ($items[$id]['fine'] ?? 0) + (float) ($row['fine'] ?? 0);
        }

        $tenders = [];
        // Split amounts count only when the split switch is on; the inputs stay in
        // the form (hidden) and may hold stale values otherwise.
        if ($request->boolean('is_split_tender')) {
            foreach (array_keys(FeeCollectionService::TENDERS) as $key) {
                $tenders[$key] = [
                    'amount' => $request->input("tender_{$key}"),
                    'reference' => $request->input("tender_{$key}_ref"),
                ];
            }
        }

        $payment = $collector->collect($student, $items, [
            'payment_date' => $request->payment_date,
            'payment_mode' => $request->payment_mode ?? 'Cash',
            'transaction_id' => $request->transaction_id,
            'remarks' => $request->special_note,
            'manual_receipt_no' => $request->school_receipt_no,
            'tenders' => $tenders,
            'fine_waiver_reason' => $request->fine_waiver_reason,
            'fine_waiver_note' => $request->fine_waiver_note,
            'send_whatsapp' => $request->boolean('send_whatsapp'),
            'received_by' => $request->user()->id,
            'idempotency_key' => $request->input('idempotency_key'),
            // Paid over the fee lines and kept for this student as fee credit, on this
            // same receipt — one cash handover, one receipt number.
            'advance' => $request->input('advance'),
        ]);

        $amount = number_format((float) $payment->amount_paid, 2);
        $kept = (float) $payment->advance_amount > 0
            ? ' ₹' . number_format((float) $payment->advance_amount, 2) . ' of it is held as fee credit.'
            : '';

        if (!$payment->wasRecentlyCreated) {
            // The same form was sent twice: show the receipt that already exists.
            $target = $request->input('action') === 'save_print'
                ? route('fees.receipt', $payment->id)
                : route('fees.collect', ['admission_no' => $student->admission_no]);

            return redirect($target)->with('success', "This payment was already recorded as Receipt {$payment->invoice_no} (₹{$amount}). Nothing was charged twice.");
        }

        if ($request->input('action') === 'save_print') {
            return redirect()->route('fees.receipt', $payment->id)
                ->with('success', "Payment of ₹{$amount} recorded. Receipt {$payment->invoice_no} ready to print.{$kept}");
        }

        return redirect()->route('fees.collect', ['admission_no' => $student->admission_no])
            ->with('success', "Payment of ₹{$amount} recorded successfully with Receipt No: {$payment->invoice_no}.{$kept}");
    }

    public function applyDiscount(\App\Http\Requests\Fees\ApplyFeeDiscountRequest $request, \App\Services\Fees\ConcessionService $concessions)
    {
        // Selected items, or else every head in the same fee group as student_fee_id
        $ids = array_filter((array) $request->input('item_ids', []));
        if (empty($ids) && $request->filled('student_fee_id')) {
            $anchor = StudentFeeAllocation::with('feeMaster.feeType')->findOrFail($request->student_fee_id);
            $groupId = $anchor->feeMaster?->feeType?->fee_group_id;
            $ids = $groupId !== null
                ? StudentFeeAllocation::where('student_id', $anchor->student_id)
                    ->whereHas('feeMaster.feeType', fn ($q) => $q->where('fee_group_id', $groupId))
                    ->pluck('id')
                    ->all()
                : [$anchor->id];
        }

        $discount = FeeDiscount::findOrFail($request->fee_discount_id);
        $result = $concessions->give($discount, $ids, $request->input('reason'), $request->user());
        $skipped = $result['skipped'] ? " {$result['skipped']} item(s) skipped — {$discount->name} only applies to {$discount->scope_label}." : '';
        $amount = number_format((float) $result['request']->amount, 2);

        if ($result['status'] === 'pending') {
            return redirect()->back()->with('success', "Concession request sent for approval: {$discount->name}, ₹{$amount}. It is applied once an approver accepts it.{$skipped}");
        }

        return redirect()->back()->with('success', "{$discount->name} applied: ₹{$amount} concession.{$skipped}");
    }

    public function approveConcession(Request $request, $id, \App\Services\Fees\ConcessionService $concessions)
    {
        $request->validate(['decision_note' => 'nullable|string|max:500']);
        $req = $concessions->approve(\App\Models\FeeConcessionRequest::findOrFail($id), $request->user(), $request->input('decision_note'));

        return back()->with('success', 'Concession approved and applied: ₹' . number_format((float) $req->amount, 2) . '.');
    }

    public function rejectConcession(Request $request, $id, \App\Services\Fees\ConcessionService $concessions)
    {
        $request->validate(['decision_note' => 'required|string|min:3|max:500'], ['decision_note.required' => 'Write why the request is rejected.']);
        $concessions->reject(\App\Models\FeeConcessionRequest::findOrFail($id), $request->user(), $request->input('decision_note'));

        return back()->with('success', 'Concession request rejected.');
    }

    public function cancelConcession(Request $request, $id, \App\Services\Fees\ConcessionService $concessions)
    {
        $concessions->cancel(\App\Models\FeeConcessionRequest::findOrFail($id), $request->user());

        return back()->with('success', 'Concession request withdrawn.');
    }

    public function waiveFine(\App\Http\Requests\Fees\WaiveFineRequest $request, FeeAdjustmentService $adjustments)
    {
        $allocation = StudentFeeAllocation::findOrFail($request->student_fee_item_id);
        $waiver = $adjustments->waiveFine($allocation, (float) $request->amount, $request->reason, $request->note, $request->user()->id);

        $reason = FeeFineWaiver::REASONS[$waiver->reason];

        return redirect()->back()->with('success', 'Late fine of ₹' . number_format((float) $waiver->amount, 2) . " waived ({$reason}).");
    }

    public function revertPayment($id, \App\Http\Requests\Fees\RevertFeePaymentRequest $request, FeeCollectionService $collector)
    {
        $payment = FeePayment::withVoided()->findOrFail($id);
        $collector->void($payment, $request->revert_reason, $request->revert_note, $request->user()->id);

        return redirect()->back()->with('success', "Receipt {$payment->invoice_no} reverted. It stays on record marked VOID, and the dues have been restored.");
    }

    /** Late fine due per fee head of a student, as of a date (for the payment form). */
    public function fineQuote(Request $request, LateFineCalculator $fines)
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'date' => 'nullable|date',
        ]);

        $asOf = $request->filled('date') ? Carbon::parse($request->date) : now();
        $quote = StudentFeeAllocation::with('feeMaster')
            ->where('student_id', $request->student_id)
            ->get()
            ->mapWithKeys(fn ($a) => [$a->id => $fines->due($a, $asOf)])
            ->filter(fn ($v) => $v > 0);

        return response()->json([
            'status' => 'success',
            'date' => $asOf->toDateString(),
            'fines' => $quote->isEmpty() ? new \stdClass() : $quote,
        ]);
    }

    public function studentSuggestions(Request $request, \App\Services\Fees\CounterStudentFinder $finder)
    {
        $students = $finder->suggest((string) $request->input('q', ''), $request->integer('class_id') ?: null, $request->integer('section_id') ?: null);
        if ($students instanceof \Illuminate\Database\Eloquent\Collection) {
            $students->load('feeAllocations');
        }

        return response()->json($students->map(fn ($s) => [
            'id' => $s->admission_no,
            'text' => "{$s->first_name} {$s->last_name} ({$s->admission_no})",
            'name' => trim("{$s->first_name} {$s->last_name}"),
            'admission_no' => $s->admission_no,
            'class' => $s->latestEnrollment?->schoolClass?->name,
            'section' => $s->latestEnrollment?->section?->name,
            'due' => round((float) $s->feeAllocations->sum(fn ($a) => $a->balance), 2),
        ])->values());
    }

    public function getSections($class_id)
    {
        $sections = Section::where('class_id', $class_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($sections);
    }

    public function collectFeesData(Request $request, \App\Services\Fees\CounterStudentFinder $finder)
    {
        $found = ['message' => null];
        $list = $finder->activeList($request->input('class_id'), $request->input('section_id'), $request->boolean('due_only'));

        $data = collect($list instanceof \Illuminate\Pagination\AbstractPaginator ? $list->items() : $list)->map(fn ($st) => [
            'admission_no' => $st->admission_no,
            'student_name' => trim("{$st->first_name} {$st->last_name}"),
            'class_section' => $st->latestEnrollment?->schoolClass?->name
                ? $st->latestEnrollment->schoolClass->name . ($st->latestEnrollment->section ? ' (' . $st->latestEnrollment->section->name . ')' : '')
                : '—',
            'total_due' => '₹' . number_format($st->feeAllocations->sum(fn ($a) => $a->balance), 2),
            'collect_url' => route('fees.collect', ['admission_no' => $st->admission_no]),
        ]);

        return response()->json([
            'draw' => intval($request->input('draw', 1)),
            'recordsTotal' => $list instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $list->total() : $data->count(),
            'recordsFiltered' => $list instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $list->total() : $data->count(),
            'message' => $found['message'],
            'data' => $data,
        ]);
    }

    public function sendWhatsAppReceipt($id, Request $request)
    {
        $payment = FeePayment::with(['student.guardian'])->findOrFail($id);
        $phone = $payment->student?->guardian?->father_phone ?: $payment->student?->guardian?->mother_phone;

        if (!$phone) {
            $msg = 'No parent mobile number on file for this student.';
            return ($request->wantsJson() || $request->ajax())
                ? response()->json(['status' => 'error', 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        // No WhatsApp provider is connected yet: the receipt is queued, not sent.
        DB::table('fee_receipt_deliveries')->insert([
            'fee_payment_id' => $payment->id,
            'recipient_phone' => $phone,
            'channel' => 'whatsapp',
            'status' => 'queued',
            'message_id' => null,
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msg = "WhatsApp receipt {$payment->invoice_no} queued for +91 {$phone}. It will go out once a WhatsApp provider is connected.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'queued',
                'message' => $msg,
                'phone' => $phone,
                'receipt_no' => $payment->invoice_no,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function siblingSuggestions($student_id)
    {
        $student = Student::with('guardian')->findOrFail($student_id);
        $siblings = $this->siblingsOf($student, 5);
        $discount = $this->siblingDiscount();

        return response()->json([
            'status' => 'success',
            'has_siblings' => $siblings->count() > 0,
            'count' => $siblings->count(),
            'siblings' => $siblings->map(fn ($s) => [
                'id' => $s->id,
                'name' => "{$s->first_name} {$s->last_name}",
                'admission_no' => $s->admission_no,
                'class' => trim(($s->latestEnrollment?->schoolClass?->name ?? '') . ' ' . ($s->latestEnrollment?->section?->name ? '(' . $s->latestEnrollment->section->name . ')' : '')),
                'suggested_discount' => $discount?->label,
                'discount_id' => $discount?->id,
            ])->values(),
        ]);
    }

    /** Active students sharing the father's or mother's phone number (exact match). */
    private function siblingsOf(Student $student, int $limit)
    {
        $phones = collect([$student->guardian?->father_phone, $student->guardian?->mother_phone])
            ->map(fn ($p) => trim((string) $p))->filter(fn ($p) => strlen(preg_replace('/\D+/', '', $p)) >= 7)->unique()->values();
        if ($phones->isEmpty()) {
            return collect();
        }

        return Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->where('id', '!=', $student->id)
            ->where('status', 'active')
            ->whereHas('guardian', fn ($q) => $q->where(fn ($w) => $w->whereIn('father_phone', $phones)->orWhereIn('mother_phone', $phones)))
            ->take($limit)
            ->get();
    }

    /** The school's sibling discount type, if one exists and is usable today. */
    private function siblingDiscount(): ?FeeDiscount
    {
        return FeeDiscount::where('is_active', true)
            ->where(fn ($q) => $q->where('code', 'like', '%SIBLING%')->orWhere('name', 'like', '%sibling%'))
            ->orderBy('id')->get()->first->isUsable();
    }

    public function shiftRegister(Request $request)
    {
        $school = School::first();
        $activeShift = DB::table('cashier_shifts')->where('status', 'open')->where('user_id', $request->user()->id)->latest('id')->first();
        $otherOpenShifts = DB::table('cashier_shifts')->where('status', 'open')->where('user_id', '!=', $request->user()->id)->get();
        $canForceClose = Gate::allows('fees.shift.force');
        $pastShifts = DB::table('cashier_shifts')->where('status', 'closed')->latest('id')->paginate(20)->withQueryString();
        return view('fees.shifts', compact('school', 'activeShift', 'otherOpenShifts', 'pastShifts', 'canForceClose'));
    }

    public function openShift(Request $request)
    {
        $request->validate(['opening_float' => 'nullable|numeric|min:0']);
        $user = $request->user();

        $result = DB::transaction(function () use ($request, $user) {
            $existing = DB::table('cashier_shifts')->where('status', 'open')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existing) {
                return ['error' => "You already have shift #{$existing->id} open. Close it before opening another."];
            }

            $id = DB::table('cashier_shifts')->insertGetId([
                'school_id' => School::first()->id ?? 1,
                'user_id' => $user->id,
                'cashier_name' => $user->name,
                'opened_at' => now(),
                'opening_float' => (float) $request->input('opening_float', 0),
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['id' => $id];
        });

        if (!empty($result['error'])) {
            return redirect()->route('fees.shifts')->with('error', $result['error']);
        }

        return redirect()->route('fees.shifts')->with('success', "Shift #{$result['id']} opened. Payments you take now count towards this drawer.");
    }

    public function closeShift($id, Request $request)
    {
        $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $shift = DB::table('cashier_shifts')->where('id', $id)->first();
        if (!$shift) {
            return redirect()->back()->with('error', 'Shift not found.');
        }
        if ((int) $shift->user_id !== (int) $request->user()->id) {
            return redirect()->back()->with('error', "Shift #{$id} belongs to {$shift->cashier_name}; only they can close it" . (Gate::allows('fees.shift.force') ? ' (use Force close).' : '.'));
        }

        return $this->finishShift((int) $id, $request, false);
    }

    /** A supervisor closes a shift whose cashier is absent. The reason is mandatory and kept on the shift. */
    public function forceCloseShift($id, Request $request)
    {
        $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'required|string|min:5|max:1000',
        ], ['notes.required' => 'Write why the shift is being closed for the cashier.']);

        return $this->finishShift((int) $id, $request, true);
    }

    private function finishShift(int $id, Request $request, bool $forced)
    {
        $error = DB::transaction(function () use ($id, $request, $forced) {
            // Locked so a payment being saved at this moment is either in the totals or on the next shift.
            $shift = DB::table('cashier_shifts')->where('id', $id)->lockForUpdate()->first();
            if (!$shift) {
                return 'Shift not found.';
            }
            if ($shift->status !== 'open') {
                return "Shift #{$id} is already closed.";
            }

            // Cash in the drawer should be the opening float plus cash taken.
            $expectedDrawer = (float) $shift->opening_float + (float) $shift->expected_cash;
            $actualCash = (float) $request->input('actual_cash');
            $note = $request->input('notes') ?: 'Shift closed at counter handover.';

            DB::table('cashier_shifts')->where('id', $id)->update([
                'actual_cash' => $actualCash,
                'variance' => round($actualCash - $expectedDrawer, 2),
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $request->user()->id,
                'force_closed' => $forced,
                'notes' => $forced ? "Closed by {$request->user()->name} for {$shift->cashier_name}: {$note}" : $note,
                'updated_at' => now(),
            ]);

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('fees.shifts.z-report', $id)->with('success', "Shift #{$id} closed. Day-end Z-Report generated.");
    }

    public function zReport($id)
    {
        $school = School::first();
        $shift = DB::table('cashier_shifts')->where('id', $id)->first();
        if (!$shift) abort(404, 'Shift not found');

        // Corrections made after this shift closed (reverted receipts), and receipts back-dated into it.
        $adjustments = DB::table('fee_shift_adjustments')
            ->join('fee_payments', 'fee_payments.id', '=', 'fee_shift_adjustments.fee_payment_id')
            ->where(fn ($q) => $q->where('original_shift_id', $id)->orWhere('applied_shift_id', $id))
            ->select('fee_shift_adjustments.*', 'fee_payments.invoice_no')
            ->get();
        $backdated = FeePayment::where('cashier_shift_id', $id)
            ->whereDate('payment_date', '<', \Carbon\Carbon::parse($shift->opened_at)->toDateString())
            ->get(['id', 'invoice_no', 'payment_date', 'amount_paid']);
        $refunds = \Illuminate\Support\Facades\Schema::hasTable('fee_refunds')
            ? DB::table('fee_refunds')->join('students', 'students.id', '=', 'fee_refunds.student_id')
                ->where('fee_refunds.cashier_shift_id', $id)->where('fee_refunds.status', 'approved')
                ->select('fee_refunds.id', 'fee_refunds.amount', 'fee_refunds.mode', 'students.first_name', 'students.last_name', 'students.admission_no')
                ->get()
            : collect();

        return view('fees.z_report', compact('school', 'shift', 'adjustments', 'backdated', 'refunds'));
    }

    // =========================================================================
    // 3. SEARCH DUE FEES (/school/due-fees)
    // =========================================================================
    public function dueFees(Request $request, LateFineCalculator $fines, DueService $dues)
    {
        $school = School::first();
        $classes = SchoolClass::all();
        $feeGroups = FeeGroup::all();

        $sections = Section::with('schoolClass')->orderBy('class_id')->orderBy('name')->get();

        // With a fee group / session / ageing bucket chosen, amounts on each row are for those items only.
        $groupId = $request->filled('fee_group_id') ? (int) $request->fee_group_id : null;
        $filterSession = $request->filled('session_id') ? (int) $request->session_id : null;
        $bucket = array_key_exists((string) $request->input('ageing'), DueService::BUCKETS) ? $request->input('ageing') : null;
        $includeLeft = $request->boolean('include_left');

        $inBase = function ($q) use ($groupId, $filterSession) {
            if ($groupId) {
                $q->whereHas('feeMaster.feeType', fn ($t) => $t->where('fee_group_id', $groupId));
            }
            if ($filterSession) {
                $q->whereHas('feeMaster', fn ($m) => $m->where('session_id', $filterSession));
            }
            return $q;
        };
        $inGroup = function ($q) use ($inBase, $bucket) {
            $inBase($q);
            if ($bucket) {
                DueService::whereInBucket($q, $bucket);
            }
            return $q;
        };
        $sessions = \App\Models\AcademicSession::orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name']);

        $dueStudentsQuery = Student::with([
                'latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian',
                'feeAllocations' => fn ($q) => $inGroup($q->whereIn('status', StudentFeeAllocation::OUTSTANDING)),
                'feeAllocations.feeMaster.feeType.feeGroup',
            ])
            ->whereHas('feeAllocations', function ($q) use ($inGroup) {
                $inGroup($q->whereIn('status', StudentFeeAllocation::OUTSTANDING));
            });

        // Students who left (transferred, inactive) still owe, but are kept apart from the working list.
        if (!$includeLeft) {
            $dueStudentsQuery->where('status', 'active');
        }
        if ($request->filled('class_id')) {
            $dueStudentsQuery->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }
        if ($request->filled('section_id')) {
            $dueStudentsQuery->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('section_id', $request->section_id);
            });
        }
        if ($request->filled('search')) {
            $term = trim($request->search);
            $dueStudentsQuery->where(fn ($q) => $q->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")->orWhere('admission_no', 'like', "%{$term}%"));
        }

        // Ageing summary over the whole filtered cohort (excluding bucket filter so sibling cards stay informative).
        $baseIdsQuery = Student::query()
            ->whereHas('feeAllocations', fn ($q) => $inBase($q->whereIn('status', StudentFeeAllocation::OUTSTANDING)));
        if (!$includeLeft) {
            $baseIdsQuery->where('status', 'active');
        }
        if ($request->filled('class_id')) {
            $baseIdsQuery->whereHas('latestEnrollment', fn ($q) => $q->where('class_id', $request->class_id));
        }
        if ($request->filled('section_id')) {
            $baseIdsQuery->whereHas('latestEnrollment', fn ($q) => $q->where('section_id', $request->section_id));
        }
        if ($request->filled('search')) {
            $term = trim($request->search);
            $baseIdsQuery->where(fn ($q) => $q->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")->orWhere('admission_no', 'like', "%{$term}%"));
        }
        $ageing = $dues->ageing(
            StudentFeeAllocation::with('feeMaster:id,due_date')
                ->whereIn('student_id', $baseIdsQuery->pluck('students.id'))
                ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
                ->when($groupId || $filterSession, fn ($q) => $inBase($q))
                ->get(),
        );
        $leftCount = $includeLeft ? 0 : Student::where('status', '!=', 'active')
            ->whereHas('feeAllocations', fn ($q) => $q->whereIn('status', StudentFeeAllocation::OUTSTANDING))->count();

        $dueStudents = $dueStudentsQuery->orderBy('first_name')->orderBy('id')->paginate(25)->withQueryString();
        $fineByStudent = $dueStudents->getCollection()->mapWithKeys(fn ($st) => [
            $st->id => $st->feeAllocations->sum(fn ($a) => $fines->due($a)),
        ]);

        return view('fees.due_fees', compact('school', 'classes', 'sections', 'feeGroups', 'dueStudents', 'fineByStudent', 'sessions', 'ageing', 'bucket', 'includeLeft', 'leftCount'));
    }

    /** Queue payment reminders for the chosen students (nothing is sent until a provider is connected). */
    public function sendReminders(Request $request, ReminderQueue $reminders)
    {
        $request->validate(['student_ids' => 'required|array|min:1|max:500', 'student_ids.*' => 'integer'], ['student_ids.required' => 'Tick at least one student.']);

        $students = Student::with(['guardian', 'feeAllocations' => fn ($q) => $q->whereIn('status', StudentFeeAllocation::OUTSTANDING), 'feeAllocations.feeMaster.feeType'])
            ->whereIn('id', $request->student_ids)->get();

        return back()->with('success', ReminderQueue::summary($reminders->queue($students, $request->user()->id)));
    }

    /** Printable account statement of one student. */
    public function studentStatement($id, LateFineCalculator $fines)
    {
        $school = School::first();
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])->findOrFail($id);
        $allocations = StudentFeeAllocation::with(['feeMaster.feeType.feeGroup', 'feeMaster.session'])->where('student_id', $student->id)->get()
            ->sortBy(fn ($a) => [$a->feeMaster?->due_date ?? '9999', $a->id])->values();

        $rows = $allocations->map(function ($a) use ($fines) {
            $fineDue = $fines->due($a);
            return [
                'allocation' => $a,
                'gross' => $a->gross_amount,
                'concession' => (float) $a->discount_amount,
                // Unpaid fee moved to Arrears or written off: what was payable before less what is payable now.
                'cleared' => max(0.0, round($a->gross_amount - (float) $a->discount_amount - (float) $a->final_amount, 2)),
                'fine' => $fines->accrued($a),
                'fine_waived' => (float) $a->fine_waived,
                'paid' => (float) $a->paid_amount + (float) $a->fine_paid,
                'fine_due' => $fineDue,
                'balance' => $a->balance + $fineDue,
            ];
        });
        $totals = [
            'gross' => $rows->sum('gross'), 'concession' => $rows->sum('concession'), 'cleared' => $rows->sum('cleared'), 'fine' => $rows->sum('fine'),
            'fine_waived' => $rows->sum('fine_waived'), 'paid' => $rows->sum('paid'), 'balance' => $rows->sum('balance'),
        ];
        $receipts = FeePayment::withVoided()->where('student_id', $student->id)->orderBy('payment_date')->orderBy('id')->get();

        // Account activity from the ledger, oldest first, with the running amount owed.
        $activity = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('fee_ledger_entries')) {
            $names = $allocations->mapWithKeys(fn ($a) => [$a->id => $a->feeMaster?->feeType?->name ?? 'Fee']);
            $running = 0.0;
            $activity = \App\Models\FeeLedgerEntry::where('student_id', $student->id)->orderBy('created_at')->orderBy('id')->get()
                ->map(function ($e) use (&$running, $names) {
                    $running = round($running + $e->owedChange(), 2);
                    return ['entry' => $e, 'fee' => $names[$e->allocation_id] ?? "Removed fee #{$e->allocation_id}", 'running' => $running];
                });
        }

        $creditBalance = app(\App\Services\Fees\FeeCredit::class)->balance($student->id);

        return view('fees.statement', compact('school', 'student', 'rows', 'totals', 'receipts', 'activity', 'creditBalance'));
    }

    // =========================================================================
    // 4. ALL TRANSACTIONS (/school/transactions)
    // =========================================================================
    public function transactions(Request $request)
    {
        $school = School::first();
        $paymentsQuery = FeePayment::withVoided()
            ->with(['student' => fn ($q) => $q->withTrashed()->with('latestEnrollment.schoolClass'), 'allocation.feeMaster.feeType'])
            ->latest('payment_date')
            ->orderByDesc('id');

        if ($request->filled('mode')) {
            $mode = $request->mode;
            if (in_array($mode, ['UPI', 'QR / UPI'], true)) {
                $paymentsQuery->whereIn('payment_method', ['UPI', 'QR / UPI']);
            } else {
                $paymentsQuery->where('payment_method', $mode);
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $paymentsQuery->where(function ($q) use ($s) {
                $q->whereHas('student', function ($sq) use ($s) {
                    $sq->withTrashed()->where(function ($nq) use ($s) {
                        $nq->where('first_name', 'like', "%{$s}%")
                           ->orWhere('last_name', 'like', "%{$s}%")
                           ->orWhere('admission_no', 'like', "%{$s}%");
                    });
                })->orWhere('invoice_no', 'like', "%{$s}%")
                  ->orWhere('manual_receipt_no', 'like', "%{$s}%")
                  ->orWhere('transaction_id', 'like', "%{$s}%");
            });
        }

        $totalAmount = (clone $paymentsQuery)->where('status', '!=', FeePayment::STATUS_VOIDED)->sum('amount_paid');
        $payments = $paymentsQuery->paginate(20)->withQueryString();

        return view('fees.transactions', compact('school', 'payments', 'totalAmount'));
    }

    // =========================================================================
    // 5. ONLINE TRANSACTIONS (/school/online-payments)
    // =========================================================================
    public function onlinePayments(Request $request)
    {
        $school = School::first();
        $onlinePayments = \App\Models\OnlinePayment::with(['student', 'receipt'])->orderByDesc('payment_date')->orderByDesc('id')->get();

        $successCount = $onlinePayments->where('status', 'Success')->count();
        $failedCount = $onlinePayments->where('status', 'Failed')->count();
        $totalOnline = $onlinePayments->where('status', 'Success')->sum('amount');
        $waiting = $onlinePayments->filter->needsPosting();
        $waitingAmount = $waiting->sum('amount');
        $unmatchedEvents = DB::table('gateway_events')->where('result', 'like', 'unmatched%')->latest('id')->take(10)->get();
        $gatewayConfigured = (bool) config('fees.gateway.webhook_secret');

        return view('fees.online_payments', compact('school', 'onlinePayments', 'successCount', 'failedCount', 'totalOnline', 'waiting', 'waitingAmount', 'unmatchedEvents', 'gatewayConfigured'));
    }

    // =========================================================================
    // 6. FEE CHALLANS (/school/fee-challans)
    // =========================================================================
    public function challans(Request $request, \App\Services\Fees\ChallanService $challanService)
    {
        $school = School::first();
        $challanService->expireOverdue();
        $challans = \App\Models\FeeChallan::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'receipt'])->orderByDesc('id')->get();
        $bankReady = !empty(config('fees.challan_bank.name')) && !empty(config('fees.challan_bank.account'));
        $waitingCount = $challans->filter->needsPosting()->count();

        return view('fees.challans', compact('school', 'challans', 'bankReady', 'waitingCount'));
    }

    // =========================================================================
    // 7. ASSIGN FEES (/school/assign-fees)
    // =========================================================================
    public function assignFees(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $feeGroups = FeeGroup::with(['feeTypes.feeMasters.schoolClass', 'session'])->orderByDesc('session_id')->orderBy('name')->get();

        $selectedGroupId = $request->input('fee_group_id', $feeGroups->first()?->id);
        $selectedGroup = $feeGroups->firstWhere('id', $selectedGroupId) ?? $feeGroups->first();

        $studentsQuery = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'feeAllocations'])
            ->where('status', 'active');

        if ($request->filled('class_id')) {
            $studentsQuery->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }
        if ($request->filled('section')) {
            $studentsQuery->whereHas('latestEnrollment.section', function ($q) use ($request) {
                $q->where('name', $request->section);
            });
        }
        if ($request->filled('gender') && in_array(strtolower($request->gender), ['male', 'female', 'boys', 'girls'])) {
            $g = (str_starts_with(strtolower($request->gender), 'b') || strtolower($request->gender) === 'male') ? 'Male' : 'Female';
            $studentsQuery->where('gender', $g);
        }

        $students = $studentsQuery->take(100)->get();

        return view('fees.assign_fees', compact('school', 'classes', 'feeGroups', 'students', 'selectedGroup'));
    }

    public function storeAssignFees(Request $request, FeeStructureService $structure)
    {
        $request->validate([
            'fee_group_id' => 'required|exists:fee_groups,id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ], ['student_ids.required' => 'Select at least one student.']);

        $group = FeeGroup::with(['feeTypes.feeMasters'])->findOrFail($request->fee_group_id);
        $students = Student::with('latestEnrollment')->whereIn('id', $request->student_ids)->get();
        $r = $structure->assign($group, $students, $request->boolean('skip_past_due'));

        return redirect()->route('fees.assign', ['fee_group_id' => $group->id])->with('success', $this->assignSummary($group, $r));
    }

    // =========================================================================
    // 8. FEES CARRY FORWARD (/school/fees-carry-forward)
    // =========================================================================
    public function carryForward(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::all();
        $students = Student::with('latestEnrollment.schoolClass')->take(10)->get();

        return view('fees.carry_forward', compact('school', 'classes', 'students'));
    }

    // =========================================================================
    // 9. FEE GROUPS (/school/fee-groups)
    // =========================================================================
    public function feeGroups(Request $request)
    {
        $school = School::first();
        $sessions = \App\Models\AcademicSession::orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'is_current']);
        $currentSessionId = \App\Models\AcademicSession::currentId();
        $sessionId = $request->input('session_id', $currentSessionId);

        $groups = FeeGroup::with(['feeTypes.feeMasters.schoolClass', 'session'])
            ->when($sessionId !== 'all', fn ($q) => $q->where('session_id', $sessionId))
            ->orderBy('name')
            ->get();
        $classes = SchoolClass::with('sections')->orderBy('id')->get();
        $allFeeTypes = \App\Models\FeeHead::where('is_active', true)->orderBy('name')->pluck('name');
        $students = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->where('status', 'active')
            ->orderBy('first_name')
            ->take(200)
            ->get();
        $extraCurrent = \App\Models\AcademicSession::extraCurrent();

        return view('fees.fee_groups', compact('school', 'groups', 'classes', 'allFeeTypes', 'students', 'sessions', 'sessionId', 'currentSessionId', 'extraCurrent'));
    }

    public function storeFeeGroup(Request $request, FeeStructureService $structure)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            'fees' => 'required|array|min:1',
            'fees.*.fee_type_name' => 'nullable|string|max:120',
            'fees.*.class_id' => 'nullable|integer|exists:classes,id',
        ], ['fees.required' => 'Add at least one fee head.']);

        $group = $structure->saveGroup($request->only('name', 'description', 'session_id', 'fees'));
        $heads = $group->feeTypes->flatMap->feeMasters->count();
        $msg = "Fee Group '{$group->name}' created with {$heads} price(s).";

        return $request->wantsJson()
            ? response()->json(['status' => 'success', 'message' => $msg, 'group' => $group])
            : redirect()->route('fees.groups', ['session_id' => $group->session_id])->with('success', $msg);
    }

    public function getFeeGroupData($id)
    {
        $group = FeeGroup::with(['feeTypes.feeMasters'])->findOrFail($id);
        $assigned = StudentFeeAllocation::whereIn('fee_master_id', $group->feeTypes->flatMap->feeMasters->pluck('id'))
            ->selectRaw('fee_master_id, COUNT(*) as n')->groupBy('fee_master_id')->pluck('n', 'fee_master_id');

        // One row per price (a head priced per class has one row per class).
        $rows = $group->feeTypes->flatMap(fn ($ft) => $ft->feeMasters->map(fn ($m) => [
            'fee_master_id' => $m->id,
            'name' => $ft->name,
            'class_id' => $m->class_id,
            'amount' => (float) $m->amount,
            'due_date' => $m->due_date,
            'fine_amount' => (float) $m->fine_amount,
            'assigned' => (int) ($assigned[$m->id] ?? 0),
        ]))->values();

        return response()->json([
            'status' => 'success',
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'session_id' => $group->session_id,
                'total_amount' => $group->total_amount,
                'assigned_students_count' => $group->assigned_students_count,
                'fee_heads' => $rows,
            ],
        ]);
    }

    public function updateFeeGroup(Request $request, $id, FeeStructureService $structure)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            'fees' => 'required|array|min:1',
            'fees.*.fee_type_name' => 'nullable|string|max:120',
            'fees.*.class_id' => 'nullable|integer|exists:classes,id',
        ], ['fees.required' => 'A group needs at least one fee head.']);

        $group = FeeGroup::findOrFail($id);
        $group = $structure->saveGroup($request->only('name', 'description', 'session_id', 'fees'), $group);
        $msg = "Fee Group '{$group->name}' updated.";

        return $request->wantsJson()
            ? response()->json(['status' => 'success', 'message' => $msg, 'group' => $group])
            : redirect()->route('fees.groups', ['session_id' => $group->session_id])->with('success', $msg);
    }

    public function deleteFeeGroup($id)
    {
        $group = FeeGroup::with(['feeTypes.feeMasters'])->findOrFail($id);

        if (\App\Models\AcademicSession::feesLocked($group->session_id)) {
            return redirect()->route('fees.groups', ['session_id' => $group->session_id])
                ->with('error', "Cannot delete \"{$group->name}\" — fees for this session are closed (year-end done).");
        }
        if ($group->assigned_students_count > 0) {
            return redirect()->route('fees.groups')->with('error', "Cannot delete \"{$group->name}\" — {$group->assigned_students_count} student(s) are already assigned to this group. To maintain accounting integrity, assigned fee structures are locked.");
        }

        foreach ($group->feeTypes as $ft) {
            $ft->feeMasters()->delete();
        }
        $group->feeTypes()->delete();
        $group->delete();

        return redirect()->route('fees.groups')->with('success', "Fee Group '{$group->name}' deleted successfully.");
    }

    public function cloneFeeGroup($id, FeeStructureService $structure)
    {
        $source = FeeGroup::findOrFail($id);
        $copy = $structure->copyToSession($source, (int) $source->session_id, $source->name . ' (Copy)');

        return redirect()->route('fees.groups', ['session_id' => $copy->session_id])
            ->with('success', "Fee Group '{$source->name}' copied as '{$copy->name}'.");
    }

    /** Copy a group's whole structure into another session (e.g. next year). */
    public function copyFeeGroupToSession(Request $request, $id, FeeStructureService $structure)
    {
        $request->validate(['session_id' => 'required|integer|exists:academic_sessions,id']);
        $source = FeeGroup::with('session')->findOrFail($id);
        if ((int) $request->session_id === (int) $source->session_id) {
            return back()->with('error', 'Choose a different session to copy to (use Clone for a copy in the same session).');
        }

        $copy = $structure->copyToSession($source, (int) $request->session_id);

        return redirect()->route('fees.groups', ['session_id' => $copy->session_id])
            ->with('success', "'{$source->name}' copied to {$copy->session?->name} as '{$copy->name}'. Due dates moved to the new session; check them before assigning.");
    }

    /** What assigning would do: students × heads, already assigned, past due, amount. */
    public function assignPreview(Request $request, $id, FeeStructureService $structure)
    {
        $group = FeeGroup::with('feeTypes.feeMasters')->findOrFail($id);
        $plan = $structure->planAssignment($group, $this->assignmentStudents($request), $request->boolean('skip_past_due'));
        unset($plan['lines']);

        return response()->json($plan);
    }

    /** Students chosen in an assignment form: explicit ids, or a class / section. */
    private function assignmentStudents(Request $request)
    {
        $q = Student::with('latestEnrollment')->where('status', 'active');
        $ids = array_filter((array) $request->input('student_ids', []));
        if ($ids) {
            return $q->whereIn('id', $ids)->get();
        }
        if ($request->filled('class_id') && $request->class_id !== 'all') {
            $q->whereHas('latestEnrollment', function ($e) use ($request) {
                $e->where('class_id', $request->class_id);
                if ($request->filled('section_id') && $request->section_id !== 'all') {
                    $e->where('section_id', $request->section_id);
                }
            });

            return $q->get();
        }

        return collect();
    }

    public function quickAssignFeeGroup(Request $request, $id, FeeStructureService $structure)
    {
        $group = FeeGroup::with(['feeTypes.feeMasters'])->findOrFail($id);
        $students = $this->assignmentStudents($request);

        if ($students->isEmpty()) {
            return redirect()->route('fees.groups', ['session_id' => $group->session_id])->with('error', 'No active students found matching the selected criteria.');
        }

        $r = $structure->assign($group, $students, $request->boolean('skip_past_due'));

        return redirect()->route('fees.groups', ['session_id' => $group->session_id])->with('success', $this->assignSummary($group, $r));
    }

    private function assignSummary(FeeGroup $group, array $r): string
    {
        $parts = ["'{$group->name}': {$r['created']} fee item(s) given to {$r['students']} student(s), ₹" . number_format($r['amount'], 2) . '.'];
        if ($r['already']) $parts[] = "{$r['already']} already assigned.";
        if ($r['past_due']) $parts[] = "{$r['past_due']} skipped as already past due.";
        if ($r['no_price']) $parts[] = "{$r['no_price']} skipped: no price for the student's class.";

        return implode(' ', $parts);
    }

    /** Change a price for students who already have it (with a reason). */
    public function revisePrice(Request $request, $masterId, FeeStructureService $structure)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'reason' => 'required|string|min:3|max:255',
        ]);
        $master = FeeMaster::with('feeType.feeGroup')->findOrFail($masterId);
        $r = $structure->revisePrice($master, (float) $request->amount, $request->reason, $request->user()->id);

        $msg = sprintf('"%s" now ₹%s: updated for %d student(s).', $master->feeType?->name, number_format((float) $request->amount, 2), $r['applied']);
        if ($r['skipped']) {
            $msg .= " {$r['skipped']} left unchanged (already paid more than the new price, or waived).";
        }

        return back()->with('success', $msg);
    }

    /** Remove a fee item that was given to a student by mistake. */
    public function removeFeeItem(Request $request, $allocationId, FeeStructureService $structure)
    {
        $request->validate(['reason' => 'required|string|min:3|max:255']);
        $allocation = StudentFeeAllocation::with('feeMaster.feeType', 'student')->findOrFail($allocationId);
        $structure->unassign($allocation, $request->reason);

        return back()->with('success', "Removed {$allocation->feeMaster?->feeType?->name} from {$allocation->student?->full_name}.");
    }

    /** Create a reusable fee head. */
    public function storeFeeHead(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:500',
        ]);
        $schoolId = School::first()->id ?? 1;
        $cleanName = trim(preg_replace('/\s+/', ' ', $request->name));
        $exists = \App\Models\FeeHead::where('school_id', $schoolId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['name' => "A fee head called \"{$cleanName}\" already exists."]);
        }
        \App\Models\FeeHead::create([
            'school_id' => $schoolId,
            'name' => $cleanName,
            'code' => trim((string) $request->code) ? strtoupper(trim((string) $request->code)) : null,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return back()->with('success', "Fee head \"{$cleanName}\" added. Use it in any fee group.");
    }

    // =========================================================================
    // 10. FEES DISCOUNT (/school/fee-discounts)
    // =========================================================================
    public function feeDiscounts(Request $request)
    {
        $school = School::first();
        $discounts = FeeDiscount::orderByDesc('is_active')->orderBy('name')->get();
        $heads = \App\Models\FeeHead::where('is_active', true)->orderBy('name')->get();
        $pending = \App\Models\FeeConcessionRequest::with(['student', 'discount', 'requester'])
            ->where('status', \App\Models\FeeConcessionRequest::PENDING)->latest('id')->get();

        // Concession register: every concession given (direct or approved) and every decision.
        $register = \App\Models\FeeConcessionRequest::with(['student', 'discount', 'requester', 'decider'])
            ->where('status', '!=', \App\Models\FeeConcessionRequest::PENDING)
            ->when($request->filled('discount_id'), fn ($q) => $q->where('fee_discount_id', $request->discount_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(25)->withQueryString();
        $registerTotal = (float) \App\Models\FeeConcessionRequest::where('status', \App\Models\FeeConcessionRequest::APPROVED)
            ->when($request->filled('discount_id'), fn ($q) => $q->where('fee_discount_id', $request->discount_id))
            ->when($request->filled('status') && $request->status !== \App\Models\FeeConcessionRequest::APPROVED, fn ($q) => $q->whereRaw('1 = 0'))
            ->sum('amount');
        $canApprove = \Illuminate\Support\Facades\Gate::allows('fees.concession.approve');

        return view('fees.discounts', compact('school', 'discounts', 'heads', 'pending', 'register', 'registerTotal', 'canApprove'));
    }

    private function validateDiscount(Request $request, ?FeeDiscount $discount = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => ['required', 'string', 'max:30', 'alpha_dash', \Illuminate\Validation\Rule::unique('fee_discounts', 'code')->ignore($discount?->id)],
            'type' => 'required|in:percentage,fixed',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:500',
            'applies_to_head_ids' => 'nullable|array',
            'applies_to_head_ids.*' => 'integer|exists:fee_heads,id',
            'valid_from' => 'nullable|date',
            'valid_to' => ['nullable', 'date', \Illuminate\Validation\Rule::when($request->filled('valid_from'), 'after_or_equal:valid_from')],
        ], ['code.unique' => 'Another discount already uses this code.']);

        if ($data['type'] === 'percentage' && $data['amount'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'A percentage discount cannot be more than 100%.']);
        }
        $data['code'] = strtoupper($data['code']);
        $data['applies_to_head_ids'] = array_values(array_map('intval', $data['applies_to_head_ids'] ?? [])) ?: null;
        $data['needs_approval'] = $request->boolean('needs_approval');

        return $data;
    }

    public function storeDiscount(Request $request)
    {
        $discount = FeeDiscount::create($this->validateDiscount($request) + ['school_id' => School::first()?->id ?? 1, 'is_active' => true]);

        return back()->with('success', "Discount type \"{$discount->name}\" added.");
    }

    public function updateDiscount(Request $request, $id)
    {
        $discount = FeeDiscount::findOrFail($id);
        $discount->update($this->validateDiscount($request, $discount));

        return back()->with('success', "Discount type \"{$discount->name}\" saved. Concessions already given keep their amount.");
    }

    public function toggleDiscount($id)
    {
        $discount = FeeDiscount::findOrFail($id);
        $discount->update(['is_active' => !$discount->is_active]);

        return back()->with('success', "\"{$discount->name}\" " . ($discount->is_active ? 'turned on.' : 'turned off — it can no longer be given; existing concessions stay.'));
    }

    // =========================================================================
    // 11. FEE TYPES (/school/fee-types)
    // =========================================================================
    public function feeTypes()
    {
        $school = School::first();
        $types = FeeType::with('feeGroup', 'head')->get();
        $heads = \App\Models\FeeHead::withCount('feeTypes')->orderBy('name')->get();

        return view('fees.fee_types', compact('school', 'types', 'heads'));
    }

    // =========================================================================
    // 12. GENERATE DUE SLIP (/school/due-slips)
    // =========================================================================
    public function dueSlips(Request $request, DueService $dues)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $month = $this->slipMonth($request);
        $basis = in_array($request->input('basis'), ['both', 'arrears', 'current'], true) ? $request->input('basis') : 'both';
        $payBy = $month->copy()->startOfMonth()->addDays(14);
        if ($request->filled('pay_by')) {
            try {
                $payBy = Carbon::parse($request->pay_by);
            } catch (\Throwable $e) {
                // Keep default pay-by date if query parameter is malformed.
            }
        }

        $preview = $this->slipPreview($request, $dues, $month, $basis);
        $existing = \App\Models\FeeDueSlip::where('month', $month->format('F Y'))->whereIn('student_id', $preview->pluck('student.id'))->pluck('slip_code', 'student_id');

        return view('fees.due_slips', [
            'school' => $school, 'classes' => $classes, 'month' => $month, 'basis' => $basis, 'payBy' => $payBy,
            'preview' => $preview, 'existing' => $existing,
        ]);
    }

    public function generateDueSlips(Request $request, DueService $dues)
    {
        $request->validate(['month' => 'required|date_format:Y-m', 'basis' => 'required|in:both,arrears,current', 'pay_by' => 'required|date']);
        $month = $this->slipMonth($request);
        $basis = $request->basis;

        $ids = [];
        $new = $refreshed = 0;
        DB::transaction(function () use ($request, $dues, $month, $basis, &$ids, &$new, &$refreshed) {
            foreach ($this->slipPreview($request, $dues, $month, $basis) as $row) {
                $slip = \App\Models\FeeDueSlip::firstOrNew(['student_id' => $row['student']->id, 'month' => $month->format('F Y')]);
                $slip->exists ? $refreshed++ : $new++;
                $slip->fill([
                    'school_id' => School::first()?->id ?? 1,
                    'slip_code' => $slip->slip_code ?: sprintf('DS-%s-%s', $month->format('Y-m'), str_pad((string) $row['student']->id, 4, '0', STR_PAD_LEFT)),
                    'basis' => ['both' => 'Fee + Arrears', 'arrears' => 'Arrears Only', 'current' => 'Current Month Only'][$basis],
                    'previous_due' => $row['slip']['previous'],
                    'current_due' => $row['slip']['current'],
                    'total_due' => $row['slip']['total'],
                    'generated_on' => now()->toDateString(),
                    'pay_by' => $request->pay_by,
                    'breakdown' => json_encode($row['slip']['lines']),
                    'generated_by' => $request->user()->id,
                ])->save();
                $ids[] = $slip->id;
            }
        });

        if (!$ids) {
            return back()->with('error', 'No student has anything due for this month and filter, so no slip was made.');
        }

        return redirect()->route('fees.due-slips.print', ['ids' => implode(',', $ids)])
            ->with('success', "{$new} due slip(s) created, {$refreshed} refreshed for {$month->format('F Y')}.");
    }

    public function printDueSlips(Request $request)
    {
        $ids = collect(explode(',', (string) $request->input('ids')))->map(fn ($i) => (int) $i)->filter()->unique()->take(500);
        $slips = \App\Models\FeeDueSlip::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'student.guardian'])->whereIn('id', $ids)->orderBy('id')->get();
        abort_if($slips->isEmpty(), 404, 'No due slips found.');

        return view('fees.due_slip_print', ['school' => School::first(), 'slips' => $slips]);
    }

    private function slipMonth(Request $request): Carbon
    {
        try {
            return $request->filled('month') ? Carbon::createFromFormat('Y-m-d', $request->month . '-01')->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable $e) {
            return now()->startOfMonth();
        }
    }

    /** @return \Illuminate\Support\Collection<int, array{student: Student, slip: array}> students with something to bill */
    private function slipPreview(Request $request, DueService $dues, Carbon $month, string $basis)
    {
        $q = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'feeAllocations' => fn ($a) => $a->whereIn('status', StudentFeeAllocation::OUTSTANDING), 'feeAllocations.feeMaster.feeType'])
            ->where('status', 'active')
            ->whereHas('feeAllocations', fn ($a) => $a->whereIn('status', StudentFeeAllocation::OUTSTANDING));
        if ($request->filled('class_id')) {
            $q->whereHas('latestEnrollment', fn ($e) => $e->where('class_id', $request->class_id));
        }
        if ($request->filled('section_id')) {
            $q->whereHas('latestEnrollment', fn ($e) => $e->where('section_id', $request->section_id));
        }

        return $q->orderBy('first_name')->orderBy('id')->get()
            ->map(fn ($st) => ['student' => $st, 'slip' => $dues->slipLines($st->feeAllocations, $month, $basis)])
            ->filter(fn ($r) => $r['slip']['total'] > 0)
            ->values();
    }

    // =========================================================================
    // 13. DUE SLIP HISTORY (/school/due-slips/history)
    // =========================================================================
    public function dueSlipHistory(Request $request)
    {
        $school = School::first();
        $history = \App\Models\FeeDueSlip::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section'])
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->month))
            ->orderByDesc('id')->paginate(30)->withQueryString();
        $months = \App\Models\FeeDueSlip::groupBy('month')->orderByRaw('MAX(generated_on) DESC')->pluck('month');

        return view('fees.due_slip_history', compact('school', 'history', 'months'));
    }

    // =========================================================================
    // 14. FEE DATA AUDIT (/school/fee-audit)
    // =========================================================================
    public function feeAudit()
    {
        $school = School::first();
        $payments = FeePayment::withVoided()->with(['student', 'receivedBy'])->latest('id')->take(12)->get();

        // Real checks only (FEES_UPGRADE_PLAN U0): no simulated "verified" figures.
        $receiptCount = FeePayment::count();
        $voidedCount = FeePayment::withVoided()->where('status', FeePayment::STATUS_VOIDED)->count();
        $cashInDrawers = (float) DB::table('cashier_shifts')->where('status', 'open')
            ->sum(DB::raw('opening_float + expected_cash'));
        $needsReview = StudentFeeAllocation::where('needs_review', true)->count();
        $reviewedReceipts = DB::table('fee_review_marks')->where('kind', 'receipt')->pluck('subject_id');
        $unlinkedReceipts = FeePayment::whereNull('allocation_id')->whereDoesntHave('items')->where('advance_amount', '<=', 0)->whereNotIn('id', $reviewedReceipts)->count();

        $reconciler = app(\App\Services\Fees\FeeReconciler::class);
        $checks = $reconciler->run();
        $checkProblems = $reconciler->total($checks);

        return view('fees.fee_audit', compact('school', 'payments', 'receiptCount', 'voidedCount', 'cashInDrawers', 'needsReview', 'unlinkedReceipts', 'checks', 'checkProblems'));
    }

    // =========================================================================
    // 15. IMPORT CENTER (/school/fee-imports)
    // =========================================================================
    public function feeImports()
    {
        $school = School::first();
        return view('fees.imports', compact('school'));
    }

    // =========================================================================
    // 16. LATE FINE RULES (/school/fee-fine-rules)
    // =========================================================================
    public function fineRules(LateFineCalculator $fines)
    {
        $school = School::first();
        $rules = \App\Models\FeeFineRule::with(['feeGroup', 'feeHead'])->orderByDesc('is_active')->orderBy('id')->get();
        $heads = \App\Models\FeeHead::where('is_active', true)->orderBy('name')->get();
        $groups = FeeGroup::with('feeTypes.feeMasters')->get();

        // Per group, today: earliest due date, late fine still due, students with a fine.
        $groupStats = [];
        foreach ($groups as $g) {
            $masterIds = $g->feeTypes->flatMap->feeMasters->pluck('id');
            $open = StudentFeeAllocation::with('feeMaster.feeType')
                ->whereIn('fee_master_id', $masterIds)
                ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
                ->get();
            $withFine = $open->map(fn ($a) => ['student' => $a->student_id, 'fine' => $fines->due($a)])
                ->filter(fn ($r) => $r['fine'] > 0);

            $groupStats[$g->id] = [
                'due_date' => $g->feeTypes->flatMap->feeMasters->pluck('due_date')->filter()->min(),
                'fine' => round($withFine->sum('fine'), 2),
                'students' => $withFine->pluck('student')->unique()->count(),
            ];
        }

        $fineCombine = config('fees.fine_combine') === 'max' ? 'max' : 'sum';

        return view('fees.fine_rules', compact('school', 'rules', 'groups', 'groupStats', 'heads', 'fineCombine'));
    }

    private function validateFineRule(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'fine_type' => 'required|in:Daily,Fixed,Percentage',
            'grace_days' => 'required|integer|min:0|max:365',
            'amount' => 'required|numeric|min:0.01',
            'max_amount' => 'nullable|numeric|min:0.01',
            'description' => 'nullable|string|max:500',
            'scope' => 'required|in:school,group,head',
            'fee_group_id' => 'exclude_unless:scope,group|required|integer|exists:fee_groups,id',
            'fee_head_id' => 'exclude_unless:scope,head|required|integer|exists:fee_heads,id',
        ], ['fee_group_id.required' => 'Choose the fee group.', 'fee_head_id.required' => 'Choose the fee head.']);

        if ($data['fine_type'] === 'Percentage' && $data['amount'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'A percentage fine cannot be more than 100%.']);
        }
        $data['fee_group_id'] = $data['scope'] === 'group' ? (int) $data['fee_group_id'] : null;
        $data['fee_head_id'] = $data['scope'] === 'head' ? (int) $data['fee_head_id'] : null;
        $data['max_amount'] = $data['max_amount'] ?? null;
        unset($data['scope']);

        return $data;
    }

    public function storeFineRule(Request $request)
    {
        $rule = \App\Models\FeeFineRule::create($this->validateFineRule($request) + ['school_id' => School::first()?->id ?? 1, 'is_active' => true]);

        return back()->with('success', "Fine rule \"{$rule->name}\" added. Fines already charged on receipts do not change.");
    }

    public function updateFineRule(Request $request, $id)
    {
        $rule = \App\Models\FeeFineRule::findOrFail($id);
        $rule->update($this->validateFineRule($request));

        return back()->with('success', "Fine rule \"{$rule->name}\" saved. Fines already charged on receipts do not change.");
    }

    public function toggleFineRule($id)
    {
        $rule = \App\Models\FeeFineRule::findOrFail($id);
        $rule->update(['is_active' => !$rule->is_active]);

        return back()->with('success', "Fine rule \"{$rule->name}\" " . ($rule->is_active ? 'turned on.' : 'turned off.'));
    }

    public function deleteFineRule($id)
    {
        $rule = \App\Models\FeeFineRule::findOrFail($id);
        $name = $rule->name;
        $rule->delete();

        return back()->with('success', "Fine rule \"{$name}\" deleted. Fines already charged on receipts do not change.");
    }

    // =========================================================================
    // PRINTABLE RECEIPT
    // =========================================================================
    public function receipt($id)
    {
        $school = School::first();
        $payment = FeePayment::withVoided()->with([
            'student' => fn ($q) => $q->withTrashed()->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian']),
            'allocation.feeMaster.feeType.feeGroup', 'items.allocation.feeMaster.feeType.feeGroup',
        ])->findOrFail($id);
        $splits = DB::table('fee_payment_splits')->where('fee_payment_id', $id)->get();

        // One line per fee head paid; legacy receipts without items show a single line.
        $lines = collect();
        foreach ($payment->items as $item) {
            $name = $item->allocation?->feeMaster?->feeType?->name ?? 'Fee';
            $group = $item->allocation?->feeMaster?->feeType?->feeGroup?->name ?? '—';
            if ((float) $item->amount > 0) {
                $lines->push(['name' => $name, 'group' => $group, 'amount' => (float) $item->amount]);
            }
            if ((float) $item->fine > 0) {
                $lines->push(['name' => "Late fine – {$name}", 'group' => $group, 'amount' => (float) $item->fine]);
            }
        }
        if ((float) $payment->advance_amount > 0) {
            $lines->push(['name' => 'Advance kept as fee credit', 'group' => 'Credit', 'amount' => (float) $payment->advance_amount]);
        }
        if ($lines->isEmpty()) {
            $lines = collect([[
                'name' => $payment->allocation?->feeMaster?->feeType?->name ?? 'School Fee',
                'group' => $payment->allocation?->feeMaster?->feeType?->feeGroup?->name ?? '—',
                'amount' => (float) $payment->amount_paid,
            ]]);
        }

        $sessionName = \App\Models\AcademicSession::whereKey(\App\Models\AcademicSession::currentId())->value('name') ?? '—';

        // The first time a receipt is opened it is the original; every later time is a copy.
        $isDuplicate = (int) $payment->print_count >= 1;
        DB::table('fee_payments')->where('id', $payment->id)->increment('print_count');

        // What is still owed on the fee items of this receipt right after it was paid.
        $balanceAfter = null;
        if (!$payment->isVoided() && $payment->items->isNotEmpty()) {
            $balanceAfter = 0.0;
            $payDate = \Carbon\Carbon::parse($payment->payment_date)->toDateString();
            foreach ($payment->items->pluck('allocation')->filter()->unique('id') as $alloc) {
                $paidUpTo = (float) DB::table('fee_payment_items as i')
                    ->join('fee_payments as p', 'p.id', '=', 'i.fee_payment_id')
                    ->where('i.allocation_id', $alloc->id)
                    ->where('p.status', '!=', FeePayment::STATUS_VOIDED)
                    ->where(function ($q) use ($payDate, $payment) {
                        $q->whereDate('p.payment_date', '<', $payDate)
                          ->orWhere(function ($q2) use ($payDate, $payment) {
                              $q2->whereDate('p.payment_date', '=', $payDate)->where('p.id', '<=', $payment->id);
                          });
                    })
                    ->sum('i.amount');
                $balanceAfter += max(0.0, (float) $alloc->final_amount - $paidUpTo);
            }
        }

        return view('fees.receipt', compact('school', 'payment', 'splits', 'lines', 'sessionName', 'isDuplicate', 'balanceAfter'));
    }
}
