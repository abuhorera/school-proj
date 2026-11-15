<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Fees\FeeCollectionService;
use App\Services\Fees\FeeCredit;
use Illuminate\Http\Request;

/**
 * A student's fee credit: receive an advance, spend credit on dues, take a use of credit back.
 * advance = fees.collect, apply = fees.configure, reverse = fees.void (config/permissions.php).
 */
class CreditController extends Controller
{
    /** Money received ahead of any fee (or more than the fees due), kept as credit. */
    public function advance(Request $request, FeeCollectionService $collector)
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'amount' => 'required|numeric|min:0.01|max:10000000',
            'payment_mode' => 'required|string|max:50',
            'transaction_id' => 'nullable|string|max:100',
            'idempotency_key' => 'nullable|string|max:64',
        ], ['amount.required' => 'Enter the advance amount.']);

        $student = Student::findOrFail($data['student_id']);
        $payment = $collector->collect($student, [], [
            'payment_mode' => $data['payment_mode'],
            'transaction_id' => $data['transaction_id'] ?? null,
            'remarks' => 'Advance fee payment',
            'advance' => $data['amount'],
            'received_by' => $request->user()->id,
            'idempotency_key' => $data['idempotency_key'] ?? null,
        ]);

        $amount = number_format((float) $payment->amount_paid, 2);
        if (!$payment->wasRecentlyCreated) {
            return redirect()->route('fees.collect', ['admission_no' => $student->admission_no])
                ->with('success', "This advance was already recorded as Receipt {$payment->invoice_no} (₹{$amount}). Nothing was taken twice.");
        }

        return redirect()->route('fees.receipt', $payment->id)
            ->with('success', "Advance of ₹{$amount} received and kept as fee credit. Receipt {$payment->invoice_no}.");
    }

    /** Pay the student's oldest unpaid fees from their credit. No cash moves. */
    public function apply(Request $request, FeeCredit $credit)
    {
        $data = $request->validate(['student_id' => 'required|integer|exists:students,id', 'amount' => 'required|numeric|min:0.01']);
        $student = Student::findOrFail($data['student_id']);

        $r = $credit->apply($student, (float) $data['amount'], $request->user()->id);

        return redirect()->route('fees.collect', ['admission_no' => $student->admission_no])
            ->with('success', '₹' . number_format($r['applied'], 2) . " of fee credit used on {$r['items']} fee item(s). No cash was taken, so there is no receipt; the credit history shows reference {$r['batch']}.");
    }

    public function reverse(Request $request, FeeCredit $credit)
    {
        $data = $request->validate(['batch' => 'required|string|max:40']);
        $amount = $credit->reverse($data['batch'], $request->user()->id);

        return back()->with('success', '₹' . number_format($amount, 2) . " of fee credit restored; those fees are unpaid again ({$data['batch']}).");
    }
}
