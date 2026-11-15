<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for AccountsController@storeExpense.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'expense_head_id' => 'required|exists:expense_heads,id',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:100000000',
            'invoice_number' => 'nullable|string|max:50|unique:expenses,invoice_no',
            'school_bank_account_id' => 'nullable|exists:bank_accounts,id',
            'description' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return ['invoice_number.unique' => 'This voucher number is already used by another expense.'];
    }
}
