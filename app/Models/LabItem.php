<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabItem extends Model
{
    use HasFactory;

    protected $table = 'lab_items';
    protected $guarded = [];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function asset()
    {
        return $this->belongsTo(SchoolAsset::class, 'asset_id');
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function issues()
    {
        return $this->hasMany(LabIssue::class, 'lab_item_id');
    }
}

