<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenRefund extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'canteen_refunds';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'refund_no', 'order_id', 'wallet_id', 'amount', 'refund_to', 'reason', 'status', 'approved_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(CanteenOrder::class, 'order_id');
    }

    public function wallet()
    {
        return $this->belongsTo(CanteenWallet::class, 'wallet_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

