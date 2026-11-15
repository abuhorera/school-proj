<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenOutlet extends Model
{
    use HasFactory;

    protected $table = 'canteen_outlets';
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'commission_pct' => 'decimal:2',
    ];

    public function counters()
    {
        return $this->hasMany(CanteenCounter::class, 'outlet_id');
    }

    public function shifts()
    {
        return $this->hasMany(CanteenShift::class, 'outlet_id');
    }

    public function orders()
    {
        return $this->hasMany(CanteenOrder::class, 'outlet_id');
    }

    public function stockLevels()
    {
        return $this->hasMany(CanteenStockLevel::class, 'outlet_id');
    }

    public function settlements()
    {
        return $this->hasMany(CanteenSettlement::class, 'outlet_id');
    }
}

