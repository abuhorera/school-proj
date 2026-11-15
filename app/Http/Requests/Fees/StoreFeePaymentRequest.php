<?php

namespace App\Http\Requests\Fees;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for FeeController@storePayment.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class StoreFeePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'payment_date' => 'nullable|date|before_or_equal:today',
            'payment_mode' => 'nullable|string|max:50',
            'transaction_id' => 'nullable|string|max:100',
            'school_receipt_no' => 'nullable|string|max:50',
            'special_note' => 'nullable|string|max:1000',
            'fees' => 'required|array|min:1',
            'fees.*.item_id' => 'required|integer',
            'fees.*.amount' => 'nullable|numeric|min:0',
            'fees.*.fine' => 'nullable|numeric|min:0',
            // Paid over the fee lines and kept as fee credit on this same receipt.
            // The excess the cashier counted is in `tendered`, for the drawer trail only.
            'advance' => 'nullable|numeric|min:0',
            'tendered' => 'nullable|numeric|min:0',
            'fine_waiver_reason' => 'nullable|string|max:50',
            'fine_waiver_note' => 'nullable|string|max:1000',
            'tender_cash' => 'nullable|numeric|min:0',
            'tender_upi' => 'nullable|numeric|min:0',
            'tender_card' => 'nullable|numeric|min:0',
            'tender_cheque' => 'nullable|numeric|min:0',
            'tender_bank' => 'nullable|numeric|min:0',
            'tender_wallet' => 'nullable|numeric|min:0',
            'idempotency_key' => 'nullable|string|max:64',
        ];
    }

    /**
     * Back-dating beyond config('fees.max_backdate_days') needs the fees.backdate ability,
     * and an advance can never be more than what was tendered over the fee lines.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $this->checkAdvanceAgainstTendered($v);

            $days = config('fees.max_backdate_days');
            if ($days === null || !$this->filled('payment_date') || $v->errors()->has('payment_date')) {
                return;
            }
            if (\Carbon\Carbon::parse($this->payment_date)->startOfDay()->lt(now()->subDays($days)->startOfDay())
                && !\Illuminate\Support\Facades\Gate::allows('fees.backdate')) {
                $v->errors()->add('payment_date', "Payments can be back-dated by at most {$days} days. Ask an admin to enter this one.");
            }
        });
    }

    /**
     * When the cashier records what the parent handed over, the part kept as fee credit
     * cannot exceed the excess. The service still decides the real amounts; this only
     * refuses a form that contradicts itself.
     */
    private function checkAdvanceAgainstTendered($v): void
    {
        $advance = round((float) $this->input('advance', 0), 2);
        if ($advance <= 0 || !$this->filled('tendered')) {
            return;
        }

        $lines = 0.0;
        foreach ((array) $this->input('fees', []) as $row) {
            $lines += (float) ($row['amount'] ?? 0) + (float) ($row['fine'] ?? 0);
        }

        $excess = round((float) $this->input('tendered') - $lines, 2);
        if ($advance - $excess > 0.009) {
            $v->errors()->add('advance', sprintf(
                'Only ₹%s was paid over the fees, so ₹%s cannot be kept as credit.',
                number_format(max(0, $excess), 2),
                number_format($advance, 2)
            ));
        }
    }

    public function messages(): array
    {
        return [
            'fees.required' => 'Select at least one fee item to collect.',
        ];
    }
}
