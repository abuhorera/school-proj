<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Privacy Inquiries, SAR Requests & Grievance Tickets under DPDP Act 2023 (Section 13) & GDPR (Article 38).
 */
class PrivacyGrievance extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPES = [
        'data_access' => 'Subject Access Request / Data Portability',
        'consent_withdrawal' => 'Consent Withdrawal',
        'rectification' => 'Data Correction / Update',
        'erasure' => 'Right to Erasure / Forgotten',
        'breach_report' => 'Suspected Data Breach or Leak',
        'general_inquiry' => 'Privacy Notice Inquiry',
    ];

    protected $fillable = [
        'school_id',
        'ticket_no',
        'requester_type',
        'requester_name',
        'requester_email',
        'requester_phone',
        'student_id',
        'request_type',
        'details',
        'status',
        'dpo_response',
        'resolved_by',
        'resolved_at',
        'statutory_deadline',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'statutory_deadline' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function resolvedByUser()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isResolved(): bool
    {
        return in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_REJECTED], true);
    }

    public function isOverdue(): bool
    {
        return !$this->isResolved() && $this->statutory_deadline && $this->statutory_deadline->isPast();
    }

    public function daysRemaining(): int
    {
        if ($this->isResolved() || !$this->statutory_deadline) {
            return 0;
        }

        return (int) now()->diffInDays($this->statutory_deadline, false);
    }
}
