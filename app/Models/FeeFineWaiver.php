<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeFineWaiver extends Model
{
    use \App\Models\Concerns\Auditable;
    /** Reasons offered when waiving a late fine. */
    public const REASONS = [
        'management_approval' => 'Approved by principal / management',
        'payment_delay' => 'Bank or online payment delay',
        'school_error' => 'School error (wrong due date or amount)',
        'first_late' => 'First late payment',
        'hardship' => 'Family hardship',
        'staff_ward' => 'Staff child',
        'other' => 'Other',
    ];

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'allocation_id', 'fee_payment_id', 'amount', 'reason', 'note', 'approved_by', 'voided_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    public function allocation()
    {
        return $this->belongsTo(StudentFeeAllocation::class, 'allocation_id');
    }
}
