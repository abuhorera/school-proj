<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_VOIDED = 'voided';

    /** Reasons offered in the "Revert Payment" dialog. */
    public const VOID_REASONS = [
        'wrong_amount' => 'Wrong amount entered',
        'wrong_student' => 'Posted to the wrong student',
        'duplicate' => 'Duplicate entry',
        'cheque_bounced' => 'Cheque bounced / payment failed',
        'wrong_mode' => 'Wrong payment mode or account',
        'wrong_fee_head' => 'Applied to the wrong fee head',
        'parent_request' => "Cancelled at parent's request",
        'other' => 'Other',
    ];

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'student_id', 'allocation_id', 'invoice_no', 'amount_paid', 'payment_method', 'transaction_id',
        'payment_date', 'remarks', 'received_by', 'manual_receipt_no', 'status', 'voided_at', 'voided_by',
        'void_reason', 'void_note', 'cashier_shift_id', 'idempotency_key', 'advance_amount',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    /**
     * Voided receipts are hidden from every query and total by default.
     * Use FeePayment::withVoided() where they must be listed (history, receipt).
     */
    protected static function booted(): void
    {
        static::addGlobalScope('active', function (Builder $query) {
            $query->where($query->getModel()->getTable() . '.status', '!=', self::STATUS_VOIDED);
        });
    }

    public static function withVoided(): Builder
    {
        return static::withoutGlobalScope('active');
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Legacy single-head link. Set only when a receipt covers exactly one head;
     * use items() for the full breakdown.
     */
    public function allocation()
    {
        return $this->belongsTo(StudentFeeAllocation::class, 'allocation_id');
    }

    public function items()
    {
        return $this->hasMany(FeePaymentItem::class, 'fee_payment_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Fee group names covered by this receipt, e.g. "Term 1, Transport". */
    public function getFeeGroupNamesAttribute(): ?string
    {
        $names = $this->items
            ->map(fn ($i) => $i->allocation?->feeMaster?->feeType?->feeGroup?->name)
            ->filter()
            ->unique();

        if ($names->isEmpty() && $this->allocation) {
            $names = collect([$this->allocation->feeMaster?->feeType?->feeGroup?->name])->filter();
        }

        return $names->isEmpty() ? null : $names->implode(', ');
    }
}
