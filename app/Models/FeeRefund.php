<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money paid back to a parent out of a student's fee credit. */
class FeeRefund extends Model
{
    use \App\Models\Concerns\Auditable;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    /** Ways the money can go back. */
    public const MODES = ['Cash', 'Bank Transfer', 'Cheque', 'QR / UPI'];

    protected $fillable = [
        'student_id', 'status', 'amount', 'mode', 'reference', 'reason', 'cashier_shift_id',
        'requested_by', 'decided_by', 'decided_at', 'decision_note',
    ];

    protected $casts = ['amount' => 'decimal:2', 'decided_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
