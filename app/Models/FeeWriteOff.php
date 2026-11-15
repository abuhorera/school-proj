<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dues the school has decided not to collect. Every write-off is a record, approved or not. */
class FeeWriteOff extends Model
{
    use \App\Models\Concerns\Auditable;

    protected $table = 'fee_writeoffs';

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    public const REASONS = [
        'bad_debt' => 'Cannot be recovered (bad debt)',
        'leaver' => 'Student left the school',
        'hardship' => 'Family hardship',
        'school_error' => 'School error',
        'other' => 'Other (write a note)',
    ];

    protected $fillable = [
        'student_id', 'status', 'reason_code', 'note', 'amount', 'fine_amount', 'allocation_ids',
        'requested_by', 'decided_by', 'decided_at', 'decision_note',
    ];

    protected $casts = ['amount' => 'decimal:2', 'fine_amount' => 'decimal:2', 'allocation_ids' => 'array', 'decided_at' => 'datetime'];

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
