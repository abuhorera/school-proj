<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeePaymentItem extends Model
{
    use \App\Models\Concerns\Auditable;
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'fee_payment_id', 'allocation_id', 'amount', 'fine',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function payment()
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function allocation()
    {
        return $this->belongsTo(StudentFeeAllocation::class, 'allocation_id');
    }
}
