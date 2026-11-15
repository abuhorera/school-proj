<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenProduct extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'canteen_products';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'name', 'category_id', 'price', 'cost_price', 'food_mark', 'tax_rate', 'hsn_sac', 'barcode', 'unit',
        'sort', 'image', 'allergens', 'track_stock', 'min_stock', 'inventory_item_id', 'store_unit_factor',
        'outlet_ids', 'is_sold_out', 'is_available', 'category', 'stock_qty',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'allergens' => 'array',
        'outlet_ids' => 'array',
        'track_stock' => 'boolean',
        'is_sold_out' => 'boolean',
        'is_available' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(CanteenCategory::class, 'category_id');
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function stockLevels()
    {
        return $this->hasMany(CanteenStockLevel::class, 'product_id');
    }

    public function orderItems()
    {
        return $this->hasMany(CanteenOrderItem::class, 'product_id');
    }

    public function getFoodMarkBadgeClassAttribute()
    {
        return match($this->food_mark) {
            'veg' => 'badge-success bg-success text-white',
            'egg' => 'badge-warning bg-warning text-dark',
            'nonveg' => 'badge-danger bg-danger text-white',
            default => 'badge-secondary bg-secondary text-white',
        };
    }
}

