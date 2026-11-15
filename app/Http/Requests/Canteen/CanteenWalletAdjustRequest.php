<?php

namespace App\Http\Requests\Canteen;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CanteenController@walletAdjust.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class CanteenWalletAdjustRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:100000',
            'reason' => 'required|string|min:3|max:255',
        ];
    }
}
