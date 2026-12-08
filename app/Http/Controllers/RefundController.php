<?php

namespace App\Http\Controllers;

use App\Models\FeeRefund;
use App\Models\School;
use App\Models\Student;
use App\Services\Fees\FeeCredit;
use App\Services\Fees\FeeRefundService;
use Illuminate\Http\Request;

/**
 * Refunds of fee credit. GET = fees.view, requesting = fees.configure,
 * approve / reject = fees.concession.approve (config/permissions.php).
 */
class RefundController extends Controller
{
    public function index(Request $request, FeeCredit $credit)
    {
        $student = null;
        $balance = 0.0;
        if ($request->filled('admission_no')) {
            $student = Student::where('admission_no', trim($request->admission_no))->first();
            $balance = $student ? $credit->balance($student->id) : 0.0;
        }

        $refunds = FeeRefund::with(['student', 'requester', 'decider'])->orderByDesc('id')->take(100)->get();
        $pending = FeeRefund::with(['student', 'requester', 'decider'])->where('status', FeeRefund::PENDING)->orderByDesc('id')->get();

        // Students holding credit: the usual reason to be here.
        $holders = \Illuminate\Support\Facades\DB::table('fee_credit_entries')->groupBy('student_id')->havingRaw('SUM(amount) > 0.009')
            ->selectRaw('student_id, SUM(amount) as balance')->pluck('balance', 'student_id');
        $holderStudents = Student::whereIn('id', $holders->keys())->get()->map(fn ($s) => (object) ['student' => $s, 'balance' => round((float) $holders[$s->id], 2)]);

        return view('fees.refunds', [
            'school' => School::first(), 'student' => $student, 'balance' => $balance, 'refunds' => $refunds,
            'pending' => $pending, 'holders' => $holderStudents, 'searched' => $request->filled('admission_no'),
        ]);
    }

    public function store(Request $request, FeeRefundService $service)
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'amount' => 'required|numeric|min:0.01',
            'mode' => 'required|string|max:30',
            'reference' => 'nullable|string|max:100',
            'reason' => 'required|string|max:1000',
        ], ['reason.required' => 'Write why the refund is being made.']);

        $r = $service->request(Student::findOrFail($data['student_id']), (float) $data['amount'], $data['mode'], $data['reference'] ?? null, $data['reason'], $request->user());

        return redirect()->route('fees.refunds')->with('success', $r['status'] === 'pending'
            ? 'Refund request sent for approval: ₹' . number_format((float) $r['refund']->amount, 2) . '. Nothing is paid out until an approver accepts it.'
            : 'Refund of ₹' . number_format((float) $r['refund']->amount, 2) . ' recorded. The credit is reduced and Accounts is updated.');
    }

    public function approve($id, Request $request, FeeRefundService $service)
    {
        $request->validate(['decision_note' => 'nullable|string|max:500']);
        $r = $service->approve(FeeRefund::findOrFail($id), $request->user(), $request->decision_note);

        return back()->with('success', 'Refund approved: ₹' . number_format((float) $r->amount, 2) . ' recorded as paid out.');
    }

    public function reject($id, Request $request, FeeRefundService $service)
    {
        $request->validate(['decision_note' => 'required|string|min:3|max:500'], ['decision_note.required' => 'Write why the request is rejected.']);
        $service->reject(FeeRefund::findOrFail($id), $request->user(), $request->decision_note);

        return back()->with('success', 'Refund request rejected.');
    }

    public function cancel($id, Request $request, FeeRefundService $service)
    {
        $service->cancel(FeeRefund::findOrFail($id), $request->user());

        return back()->with('success', 'Refund request withdrawn.');
    }
}
