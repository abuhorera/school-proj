<?php

namespace App\Http\Controllers;

use App\Models\FeeWriteOff;
use App\Models\School;
use App\Models\Student;
use App\Services\Fees\LateFineCalculator;
use App\Services\Fees\WriteOffService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Write-offs. GET = fees.view, filing = fees.configure, approve / reject = fees.concession.approve.
 */
class WriteOffController extends Controller
{
    public function index(Request $request, WriteOffService $service, LateFineCalculator $fines)
    {
        $student = null;
        $items = collect();
        if ($request->filled('admission_no')) {
            $student = Student::with('latestEnrollment.schoolClass')->where('admission_no', trim($request->admission_no))->first();
            if ($student) {
                $items = $service->openItems($student, null);
            }
        }

        $writeoffs = FeeWriteOff::with(['student', 'requester', 'decider'])->orderByDesc('id')->take(100)->get();
        $pending = FeeWriteOff::with(['student', 'requester', 'decider'])->where('status', FeeWriteOff::PENDING)->orderByDesc('id')->get();

        // Students who left but still owe: the usual reason to write off.
        $leavers = Student::where('status', '!=', 'active')
            ->whereHas('feeAllocations', fn ($q) => $q->whereIn('status', ['unpaid', 'partial']))
            ->with(['feeAllocations' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])])->get()
            ->map(fn ($s) => (object) ['student' => $s, 'due' => round($s->feeAllocations->sum(fn ($a) => $a->balance), 2)])
            ->filter(fn ($r) => $r->due > 0)->values();

        return view('fees.write_offs', [
            'school' => School::first(), 'student' => $student, 'items' => $items, 'fines' => $fines, 'writeoffs' => $writeoffs,
            'pending' => $pending, 'leavers' => $leavers,
            'searched' => $request->filled('admission_no'),
        ]);
    }

    public function store(Request $request, WriteOffService $service)
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'allocation_ids' => 'nullable|array',
            'allocation_ids.*' => 'integer',
            'reason_code' => 'required|string|max:30',
            'note' => 'nullable|string|max:1000',
        ], ['reason_code.required' => 'Choose a reason for the write-off.']);

        if ($request->boolean('has_allocation_selection') && empty($data['allocation_ids'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'allocation_ids' => 'Tick at least one unpaid fee to write off.',
            ]);
        }

        $result = $service->request(Student::findOrFail($data['student_id']), $data['allocation_ids'] ?? null, $data['reason_code'], $data['note'] ?? null, $request->user());
        $w = $result['writeoff'];

        return redirect()->route('fees.write-offs')->with('success', $result['status'] === 'pending'
            ? 'Write-off request sent for approval: ₹' . number_format((float) $w->amount, 2) . '. Nothing changes until an approver accepts it.'
            : 'Written off: ₹' . number_format((float) $w->amount, 2) . ($w->fine_amount > 0 ? ' fee and ₹' . number_format((float) $w->fine_amount, 2) . ' late fine' : '') . '.');
    }

    public function approve($id, Request $request, WriteOffService $service)
    {
        $request->validate(['decision_note' => 'nullable|string|max:500']);
        $w = $service->approve(FeeWriteOff::findOrFail($id), $request->user(), $request->decision_note);

        return back()->with('success', 'Write-off approved and applied: ₹' . number_format((float) $w->amount, 2) . '.');
    }

    public function reject($id, Request $request, WriteOffService $service)
    {
        $request->validate(['decision_note' => 'required|string|min:3|max:500'], ['decision_note.required' => 'Write why the request is rejected.']);
        $service->reject(FeeWriteOff::findOrFail($id), $request->user(), $request->decision_note);

        return back()->with('success', 'Write-off request rejected.');
    }

    public function cancel($id, Request $request, WriteOffService $service)
    {
        $service->cancel(FeeWriteOff::findOrFail($id), $request->user());

        return back()->with('success', 'Write-off request withdrawn.');
    }
}
