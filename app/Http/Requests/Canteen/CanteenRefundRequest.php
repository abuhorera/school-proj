<?php

namespace App\Http\Requests\Canteen;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CanteenController@refundStore.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class CanteenRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => 'required|integer|exists:canteen_orders,id',
            'amount' => 'nullable|numeric|min:0',
            'refund_to' => 'nullable|in:wallet,cash',
            'reason' => 'required|string|min:3|max:255',
        ];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Write why the money is refunded.'];
    }
}
