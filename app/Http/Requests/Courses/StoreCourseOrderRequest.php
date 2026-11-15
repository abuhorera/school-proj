<?php

namespace App\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for CourseController@storeOrder.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class StoreCourseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'course_id' => 'required|integer|exists:courses,id',
            'learner_id' => 'required|integer|exists:students,id',
            'amount' => 'required|numeric|min:0',
            'pay_mode' => 'required|string|max:30',
            'coupon' => 'nullable|string|max:50',
            'reference' => 'nullable|string|max:100',
            'paid_on' => 'nullable|date|before_or_equal:today',
            'school_bank_account_id' => 'nullable|integer|exists:bank_accounts,id',
        ];
    }
}
