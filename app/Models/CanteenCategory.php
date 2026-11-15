<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenCategory extends Model
{
    use HasFactory;

    protected $table = 'canteen_categories';
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getSortOrderAttribute()
    {
        return $this->sort ?? 0;
    }

    public function setSortOrderAttribute($value)
    {
        $this->attributes['sort'] = $value;
    }

    public function getStatusAttribute()
    {
        return $this->is_active ? 1 : 0;
    }

    public function setStatusAttribute($value)
    {
        $this->attributes['is_active'] = (bool)$value;
    }

    public function products()
    {
        return $this->hasMany(CanteenProduct::class, 'category_id');
    }
}
