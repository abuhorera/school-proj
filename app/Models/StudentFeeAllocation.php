<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentFeeAllocation extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_WAIVED = 'waived';
    public const STATUS_CARRIED = 'carried';          // unpaid part moved to Arrears in the next session
    public const STATUS_WRITTEN_OFF = 'written_off';  // unpaid part written off with approval

    /** Statuses where the rest of the fee was cleared by an adjustment, not by payment. */
    public const ADJUSTED_AWAY = [self::STATUS_WAIVED, self::STATUS_CARRIED, self::STATUS_WRITTEN_OFF];

    /** Statuses that still have money owed. */
    public const OUTSTANDING = [self::STATUS_UNPAID, self::STATUS_PARTIAL];

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'student_id', 'fee_master_id', 'discount_amount', 'final_amount', 'status', 'paid_amount',
        'needs_review', 'fee_discount_id', 'fine_assessed', 'fine_paid', 'fine_waived',
    ];

    protected $casts = [
        'final_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'fine_assessed' => 'decimal:2',
        'fine_paid' => 'decimal:2',
        'fine_waived' => 'decimal:2',
        'needs_review' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Every change to the money on a fee item is written to the fee ledger.
        static::created(fn (self $a) => \App\Services\Fees\FeeLedger::onCreated($a));
        static::updated(fn (self $a) => \App\Services\Fees\FeeLedger::onUpdated($a));
        static::deleted(fn (self $a) => \App\Services\Fees\FeeLedger::onDeleted($a));
    }

    public function ledgerEntries()
    {
        return $this->hasMany(FeeLedgerEntry::class, 'allocation_id');
    }

    public function fineWaivers()
    {
        return $this->hasMany(FeeFineWaiver::class, 'allocation_id');
    }

    public function discount()
    {
        return $this->belongsTo(FeeDiscount::class, 'fee_discount_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function feeMaster()
    {
        return $this->belongsTo(FeeMaster::class);
    }

    /** Payments made against this head (one receipt may cover several heads). */
    public function paymentItems()
    {
        return $this->hasMany(FeePaymentItem::class, 'allocation_id');
    }

    /** Receipts that paid (part of) this head. */
    public function payments()
    {
        return $this->belongsToMany(FeePayment::class, 'fee_payment_items', 'allocation_id', 'fee_payment_id')
            ->withPivot('amount')
            ->withTimestamps();
    }

    /** Amount still owed on this head. Single source of truth for balances. */
    public function getBalanceAttribute(): float
    {
        if ($this->status === self::STATUS_WAIVED) {
            return 0.0;
        }

        return max(0.0, round((float) $this->final_amount - (float) $this->paid_amount, 2));
    }

    /** Gross fee before any concession. */
    public function getGrossAmountAttribute(): float
    {
        // Arrears carry a different amount for every student, so their price is what was carried.
        if ($this->feeMaster?->is_arrears) {
            return (float) $this->final_amount + (float) $this->discount_amount;
        }

        return (float) ($this->feeMaster?->amount ?? ((float) $this->final_amount + (float) $this->discount_amount));
    }

    public function isAdjustedAway(): bool
    {
        return in_array($this->status, self::ADJUSTED_AWAY, true);
    }

    public function isSettled(): bool
    {
        return $this->status === self::STATUS_PAID || $this->isAdjustedAway();
    }

    /**
     * Recompute status from paid_amount and final_amount.
     * A head whose concession brings it to zero (and that nothing was paid on) is "waived".
     * Legacy rows already marked waived stay waived unless $force is true.
     */
    public function syncStatus(bool $force = false): void
    {
        if ($this->isAdjustedAway() && !$force) {
            return;
        }

        $paid = round((float) $this->paid_amount, 2);
        $final = round((float) $this->final_amount, 2);

        if ($final <= 0) {
            $this->status = $paid > 0 ? self::STATUS_PAID : self::STATUS_WAIVED;
        } else {
            $this->status = $paid <= 0
                ? self::STATUS_UNPAID
                : ($paid >= $final ? self::STATUS_PAID : self::STATUS_PARTIAL);
        }
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', self::OUTSTANDING);
    }

    /** SQL expression for the outstanding amount, for sums in queries. */
    public static function balanceSql(string $table = 'student_fee_allocations'): string
    {
        return "CASE WHEN {$table}.final_amount > {$table}.paid_amount THEN {$table}.final_amount - {$table}.paid_amount ELSE 0 END";
    }
}
