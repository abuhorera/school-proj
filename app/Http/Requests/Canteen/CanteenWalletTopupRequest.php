<?php

namespace App\Http\Requests\Canteen;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CanteenController@walletTopup.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class CanteenWalletTopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|min:0.01|max:100000',
            'payment_method' => 'nullable|string|max:20',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
