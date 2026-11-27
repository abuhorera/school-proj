<?php

namespace App\Http\Controllers;

use App\Models\FeeChallan;
use App\Models\OnlinePayment;
use App\Models\School;
use App\Models\Student;
use App\Services\Fees\ChallanService;
use App\Services\Fees\ExternalPaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Money that arrives outside the counter: online gateway payments and bank challans.
 * Every action ends in a normal fee receipt (or an explicit "settled outside the system").
 * Who may do what is decided by config/permissions.php (GET = fees.view, POST = fees.configure).
 */
class ExternalPaymentController extends Controller
{
    public function __construct(private ExternalPaymentService $external, private ChallanService $challans)
    {
    }

    // ------------------------------------------------------------------ challans

    public function generateChallan(Request $request)
    {
        $data = $request->validate([
            'admission_no' => 'required|string|max:50',
            'due_date' => 'required|date',
            'allocation_ids' => 'nullable|array',
            'allocation_ids.*' => 'integer',
        ], ['admission_no.required' => 'Enter the student\'s admission number.']);

        $student = Student::where('admission_no', trim($data['admission_no']))->first();
        if (!$student) {
            throw ValidationException::withMessages(['admission_no' => "No student with admission number {$data['admission_no']}."]);
        }

        $challan = $this->challans->generate($student, $data['allocation_ids'] ?? null, Carbon::parse($data['due_date']), $request->user()->id);

        return redirect()->route('fees.challans.print', $challan->id)
            ->with('success', "Challan {$challan->challan_no} for ₹" . number_format((float) $challan->amount, 2) . " is ready to print. It is valid until {$challan->due_date->format('d M Y')}.");
    }

    public function printChallan($id)
    {
        $challan = FeeChallan::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'student.guardian'])->findOrFail($id);
        $lines = \App\Models\StudentFeeAllocation::with('feeMaster.feeType')->whereIn('id', array_keys($challan->itemLines()))->get()
            ->map(fn ($a) => ['name' => $a->feeMaster?->feeType?->name ?? 'Fee', 'amount' => (float) ($challan->itemLines()[$a->id] ?? 0)]);

        return view('fees.challan_print', ['school' => School::first(), 'challan' => $challan, 'lines' => $lines]);
    }

    public function markChallanPaid($id, Request $request)
    {
        $data = $request->validate(['bank_reference' => 'nullable|string|max:100', 'paid_date' => 'nullable|date|before_or_equal:today']);
        $challan = FeeChallan::findOrFail($id);

        try {
            $receipt = $this->challans->markPaid($challan, $data['bank_reference'] ?? null, isset($data['paid_date']) ? Carbon::parse($data['paid_date']) : null, $request->user()->id);
        } catch (ValidationException $e) {
            return back()->with('error', $this->first($e));
        }

        return back()->with('success', "Challan {$challan->challan_no} is paid. Receipt {$receipt->invoice_no} was made and the student's dues are updated.");
    }

    public function cancelChallan($id, Request $request)
    {
        $request->validate(['reason' => 'required|string|min:3|max:255'], ['reason.required' => 'Write why the challan is cancelled.']);
        $challan = FeeChallan::findOrFail($id);
        $this->challans->cancel($challan, $request->reason);

        return back()->with('success', "Challan {$challan->challan_no} cancelled.");
    }

    // ------------------------------------------------------------------ inbox actions

    /** Turn a received payment into a fee receipt (for payments that arrived without a receipt). */
    public function post(string $type, $id, Request $request)
    {
        $source = $this->find($type, $id);

        try {
            $receipt = $this->external->post($source, $request->user()->id);
        } catch (ValidationException $e) {
            return back()->with('error', 'Not posted: ' . $this->first($e));
        }

        return back()->with('success', "Receipt {$receipt->invoice_no} made for ₹" . number_format((float) $receipt->amount_paid, 2) . '. The student\'s dues are updated.');
    }

    public function creditToAdvance(string $type, $id, Request $request)
    {
        $source = $this->find($type, $id);

        try {
            $payment = $this->external->creditAsAdvance($source, $request->user()->id);
        } catch (ValidationException $e) {
            return back()->with('error', $this->first($e));
        }

        return back()->with('success', "Amount ₹" . number_format((float) $payment->amount_paid, 2) . " credited as advance under receipt {$payment->invoice_no}.");
    }

    public function link(string $type, $id, Request $request)
    {
        $request->validate(['invoice_no' => 'required|string|max:60']);
        $source = $this->find($type, $id);

        try {
            $receipt = $this->external->linkReceipt($source, $request->invoice_no);
        } catch (ValidationException $e) {
            return back()->with('error', $this->first($e));
        }

        return back()->with('success', "Linked to receipt {$receipt->invoice_no}. No new receipt was made.");
    }

    public function settle(string $type, $id, Request $request)
    {
        $request->validate(['note' => 'required|string|min:5|max:500'], ['note.required' => 'Write what happened to this money.']);
        $source = $this->find($type, $id);

        try {
            $this->external->settleOutside($source, $request->note, $request->user()->id);
        } catch (ValidationException $e) {
            return back()->with('error', $this->first($e));
        }

        return back()->with('success', 'Marked as settled outside the system. The note is kept on the record.');
    }

    private function find(string $type, $id): OnlinePayment|FeeChallan
    {
        return match ($type) {
            'online' => OnlinePayment::findOrFail($id),
            'challan' => FeeChallan::findOrFail($id),
            default => abort(404),
        };
    }

    private function first(ValidationException $e): string
    {
        return (string) collect($e->errors())->flatten()->first();
    }
}
