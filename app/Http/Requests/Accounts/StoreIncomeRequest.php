<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for AccountsController@storeIncome.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class StoreIncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'income_head_id' => 'required|exists:income_heads,id',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:100000000',
            'invoice_number' => 'nullable|string|max:50|unique:incomes,invoice_no',
            'school_bank_account_id' => 'nullable|exists:bank_accounts,id',
            'description' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return ['invoice_number.unique' => 'This invoice number is already used by another income entry.'];
    }
}
