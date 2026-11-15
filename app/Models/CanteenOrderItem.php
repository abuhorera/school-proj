<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenOrderItem extends Model
{
    use HasFactory;

    protected $table = 'canteen_order_items';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'unit_price', 'qty', 'total', 'cost_price',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'cost_price' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(CanteenOrder::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(CanteenProduct::class, 'product_id');
    }
}

