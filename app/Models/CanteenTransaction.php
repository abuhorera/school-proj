<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenTransaction extends Model
{
    use HasFactory;

    protected $table = 'canteen_transactions';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'txn_no', 'wallet_id', 'order_id', 'type', 'direction', 'amount', 'balance_before', 'balance_after',
        'method', 'description', 'reference_no', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function wallet()
    {
        return $this->belongsTo(CanteenWallet::class, 'wallet_id');
    }

    public function order()
    {
        return $this->belongsTo(CanteenOrder::class, 'order_id');
    }
}

