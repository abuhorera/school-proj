<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function group()
    {
        return $this->belongsTo(FeeGroup::class, 'fee_group_id');
    }

    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class, 'fee_group_id');
    }

    public function feeMasters()
    {
        return $this->hasMany(FeeMaster::class, 'fee_type_id');
    }

    /** The reusable head this belongs to (Tuition, Transport, …). */
    public function head()
    {
        return $this->belongsTo(FeeHead::class, 'fee_head_id');
    }
}
