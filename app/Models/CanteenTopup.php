<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenTopup extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'canteen_topups';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'topup_no', 'wallet_id', 'amount', 'method', 'status', 'gateway_ref', 'cashier_id', 'shift_id',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function wallet()
    {
        return $this->belongsTo(CanteenWallet::class, 'wallet_id');
    }
}

