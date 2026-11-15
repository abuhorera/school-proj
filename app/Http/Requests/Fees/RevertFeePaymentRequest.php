<?php

namespace App\Http\Requests\Fees;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for FeeController@revertPayment.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class RevertFeePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'revert_reason' => 'required|string|max:50',
            'revert_note' => 'nullable|string|max:1000',
        ];
    }

    /** Receipts older than config('fees.void_window_days') need the fees.void.late ability. */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $days = config('fees.void_window_days');
            $payment = \App\Models\FeePayment::withVoided()->find($this->route('id'));
            if ($days === null || !$payment || $v->errors()->isNotEmpty()) {
                return;
            }
            $taken = $payment->created_at ?? $payment->payment_date;
            if ($taken && $taken->lt(now()->subDays($days)) && !\Illuminate\Support\Facades\Gate::allows('fees.void.late')) {
                $v->errors()->add('revert_reason', "Receipts older than {$days} days can only be reverted by an admin.");
            }
        });
    }

    public function messages(): array
    {
        return [
            'revert_reason.required' => 'Choose a reason for reverting this payment.',
        ];
    }
}
