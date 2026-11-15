<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenOrder extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'canteen_orders';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'order_no', 'shift_id', 'outlet_id', 'counter_id', 'cashier_id', 'wallet_id', 'payment_method',
        'subtotal', 'discount', 'discount_reason', 'tax', 'net_total', 'status', 'void_reason', 'voided_at',
        'voided_by', 'client_uuid', 'wallet_amount', 'cash_amount', 'upi_amount', 'card_amount',
        'refunded_amount', 'wallet_refunded',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'net_total' => 'decimal:2',
        'wallet_amount' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'upi_amount' => 'decimal:2',
        'card_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'wallet_refunded' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_VOIDED = 'voided';

    /** Orders that can still be voided or refunded ("paid" is the legacy name for completed). */
    public const OPEN_STATUSES = [self::STATUS_COMPLETED, 'paid', self::STATUS_PARTIALLY_REFUNDED];

    /** Money that can still be refunded on this order. */
    public function refundable(): float
    {
        return max(0.0, round((float) $this->net_total - (float) $this->refunded_amount, 2));
    }

    /** Wallet money that can still go back to the wallet. */
    public function walletRefundable(): float
    {
        return max(0.0, round((float) $this->wallet_amount - (float) $this->wallet_refunded, 2));
    }

    /** "Wallet ₹40 + Cash ₹10" */
    public function getTenderSummaryAttribute(): string
    {
        $parts = [];
        foreach (['wallet' => 'Wallet', 'cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'] as $key => $label) {
            if ((float) $this->{"{$key}_amount"} > 0) {
                $parts[] = $label . ' ₹' . number_format((float) $this->{"{$key}_amount"}, 2);
            }
        }

        return $parts ? implode(' + ', $parts) : ucfirst((string) $this->payment_method);
    }

    public function outlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'outlet_id');
    }

    public function counter()
    {
        return $this->belongsTo(CanteenCounter::class, 'counter_id');
    }

    public function shift()
    {
        return $this->belongsTo(CanteenShift::class, 'shift_id');
    }

    public function cashier()
    {
        return $this->belongsTo(Staff::class, 'cashier_id');
    }

    public function wallet()
    {
        return $this->belongsTo(CanteenWallet::class, 'wallet_id');
    }

    public function items()
    {
        return $this->hasMany(CanteenOrderItem::class, 'order_id');
    }

    public function transaction()
    {
        return $this->hasOne(CanteenTransaction::class, 'order_id');
    }
}

