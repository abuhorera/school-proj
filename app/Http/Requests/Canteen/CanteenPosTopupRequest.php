<?php

namespace App\Http\Requests\Canteen;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CanteenController@posTopup.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class CanteenPosTopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wallet_id' => 'required|integer|exists:canteen_wallets,id',
            'amount' => 'required|numeric|min:0.01|max:100000',
            'payment_method' => 'nullable|string|max:20',
        ];
    }
}
