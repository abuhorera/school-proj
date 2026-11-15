<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenShift extends Model
{
    use HasFactory;

    protected $table = 'canteen_shifts';
    protected $guarded = [];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opening_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'wallet_sales' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'total_sales' => 'decimal:2',
    ];

    public function outlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'outlet_id');
    }

    public function counter()
    {
        return $this->belongsTo(CanteenCounter::class, 'counter_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function orders()
    {
        return $this->hasMany(CanteenOrder::class, 'shift_id');
    }
}

