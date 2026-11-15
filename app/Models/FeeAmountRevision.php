<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A price change applied to students already assigned a fee (FEES_UPGRADE_PLAN U1). */
class FeeAmountRevision extends Model
{
    protected $fillable = ['fee_master_id', 'old_amount', 'new_amount', 'reason', 'applied_count', 'skipped_count', 'user_id'];

    protected $casts = ['old_amount' => 'decimal:2', 'new_amount' => 'decimal:2', 'applied_count' => 'integer', 'skipped_count' => 'integer'];

    public function master()
    {
        return $this->belongsTo(FeeMaster::class, 'fee_master_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
