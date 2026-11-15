<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenStockMovement extends Model
{
    use HasFactory;

    protected $table = 'canteen_stock_movements';
    protected $guarded = [];

    protected $casts = [
        'qty' => 'decimal:2',
    ];

    public function getQuantityAttribute()
    {
        return $this->qty;
    }

    public function setQuantityAttribute($value)
    {
        $this->attributes['qty'] = $value;
    }

    public function getOutletIdAttribute()
    {
        return $this->from_outlet_id ?? $this->to_outlet_id;
    }

    public function setOutletIdAttribute($value)
    {
        $this->attributes['from_outlet_id'] = $value;
    }

    public function getCreatedByAttribute()
    {
        return $this->performed_by;
    }

    public function setCreatedByAttribute($value)
    {
        $this->attributes['performed_by'] = $value;
    }

    public function product()
    {
        return $this->belongsTo(CanteenProduct::class, 'product_id');
    }

    public function fromOutlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'from_outlet_id');
    }

    public function toOutlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'to_outlet_id');
    }
}
