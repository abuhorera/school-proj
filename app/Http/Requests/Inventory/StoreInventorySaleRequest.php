<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for InventoryController@posStore.
 * Who may call it is decided by config/permissions.php (EnsureActionAllowed),
 * and business rules (balances, stock, limits) by the service layer.
 */
class StoreInventorySaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'billing_mode' => 'required|in:school,vendor',
            'vendor_id' => 'nullable|required_if:billing_mode,vendor|exists:inventory_suppliers,id',
            'buyer_type' => 'required|string|max:50',
            'buyer_id' => 'nullable|integer',
            'buyer_name' => 'nullable|string|max:255',
            'payment_mode' => 'required|string|max:50',
            'payment_reference' => 'nullable|string|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'cart_data' => 'required|string',
        ];
    }
}
