<?php

namespace App\Http\Requests\Fees;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for FeeController@applyDiscount.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class ApplyFeeDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fee_discount_id' => 'required|integer|exists:fee_discounts,id',
            'student_fee_id' => 'nullable|integer',
            'item_ids' => 'nullable|array',
            'item_ids.*' => 'integer',
            'reason' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'fee_discount_id.exists' => 'Choose a discount from the list.',
        ];
    }
}
