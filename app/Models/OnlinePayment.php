<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A payment made through the online gateway. Becomes a fee receipt when posted. */
class OnlinePayment extends Model
{
    use \App\Models\Concerns\Auditable;

    protected $fillable = [
        'school_id', 'student_id', 'order_id', 'transaction_ref', 'amount', 'gateway_charge', 'gateway', 'payment_mode',
        'status', 'payment_date', 'fee_payment_id', 'items', 'post_error', 'reconciled_at', 'reconciled_by', 'reconciled_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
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

    /** Money received but not yet turned into a receipt or settled outside the system. */
    public function scopeAwaitingPosting($query)
    {
        return $query->where('status', 'Success')->whereNull('fee_payment_id')->whereNull('reconciled_at');
    }

    public function needsPosting(): bool
    {
        return $this->status === 'Success' && !$this->fee_payment_id && !$this->reconciled_at;
    }

    public function itemLines(): array
    {
        return json_decode((string) $this->items, true) ?: [];
    }
}
