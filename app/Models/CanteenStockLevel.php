<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenStockLevel extends Model
{
    use HasFactory;

    protected $table = 'canteen_stock_levels';
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(CanteenProduct::class, 'product_id');
    }

    public function outlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'outlet_id');
    }
}

