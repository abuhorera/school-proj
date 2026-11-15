<?php

namespace App\Http\Requests\Fees;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for FeeController@waiveFine.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class WaiveFineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_fee_item_id' => 'required|integer|exists:student_fee_allocations,id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:50',
            'note' => 'nullable|string|max:1000',
        ];
    }
}
