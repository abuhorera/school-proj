<?php

namespace App\Http\Requests\Canteen;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CanteenController@posSale.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class CanteenSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lines' => 'required_without:items|array|min:1|max:50',
            'items' => 'array|max:50',
            'payments' => 'nullable|array|max:4',
            'payments.*.amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:255',
            'client_uuid' => 'nullable|string|max:64',
            'pin' => 'nullable|string|max:12',
        ];
    }

    public function messages(): array
    {
        return [
            'lines.required_without' => 'The cart is empty.',
        ];
    }
}
