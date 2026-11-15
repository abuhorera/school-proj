<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenCounter extends Model
{
    use HasFactory;

    protected $table = 'canteen_counters';
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function outlet()
    {
        return $this->belongsTo(CanteenOutlet::class, 'outlet_id');
    }

    public function shifts()
    {
        return $this->hasMany(CanteenShift::class, 'counter_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}

