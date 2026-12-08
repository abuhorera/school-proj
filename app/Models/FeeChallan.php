<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A bank deposit voucher for fees. Becomes a fee receipt when the bank confirms payment. */
class FeeChallan extends Model
{
    use \App\Models\Concerns\Auditable;

    public const GENERATED = 'Generated';
    public const PAID = 'Paid';
    public const EXPIRED = 'Expired';
    public const CANCELLED = 'Cancelled';

    protected $fillable = [
        'school_id', 'student_id', 'challan_no', 'amount', 'due_date', 'challan_type', 'bank_name', 'account_no', 'status',
        'paid_date', 'fee_payment_id', 'items', 'post_error', 'bank_reference', 'generated_by', 'cancel_reason',
        'reconciled_at', 'reconciled_by', 'reconciled_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
        'reconciled_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function receipt()
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id')->withoutGlobalScope('active');
    }

    /** Marked paid but never turned into a receipt or settled outside the system. */
    public function scopeAwaitingPosting($query)
    {
        return $query->where('status', self::PAID)->whereNull('fee_payment_id')->whereNull('reconciled_at');
    }

    public function needsPosting(): bool
    {
        return $this->status === self::PAID && !$this->fee_payment_id && !$this->reconciled_at;
    }

    public function itemLines(): array
    {
        return json_decode((string) $this->items, true) ?: [];
    }
}
