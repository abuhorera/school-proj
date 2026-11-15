<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A concession given or asked for. Approved rows (including ones applied
 * directly by an approver) form the concession register.
 */
class FeeConcessionRequest extends Model
{
    use \App\Models\Concerns\Auditable;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    protected $fillable = ['student_id', 'fee_discount_id', 'allocation_ids', 'amount', 'reason', 'status', 'requested_by', 'decided_by', 'decided_at', 'decision_note'];

    protected $casts = [
        'allocation_ids' => 'array',
        'amount' => 'decimal:2',
        'decided_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function discount()
    {
        return $this->belongsTo(FeeDiscount::class, 'fee_discount_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function allocations()
    {
        return StudentFeeAllocation::with('feeMaster.feeType')->whereIn('id', (array) $this->allocation_ids)->get();
    }
}
