<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenSettlement extends Model
{
    use HasFactory;

    protected $table = 'canteen_settlements';
    protected $guarded = [];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'gross_sales' => 'decimal:2',
        'net_sales' => 'decimal:2',
        'commission_pct' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function outlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'outlet_id');
    }
}

