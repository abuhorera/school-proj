<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A late fine rule. Scope: whole school (no group/head), one fee group, or one
 * fee head. For a fee item the most specific scope that has rules wins.
 */
class FeeFineRule extends Model
{
    use \App\Models\Concerns\Auditable;

    public const TYPES = ['Daily' => 'Per day late', 'Fixed' => 'One-time amount', 'Percentage' => '% of unpaid fee'];

    protected $fillable = ['school_id', 'name', 'fine_type', 'grace_days', 'amount', 'max_amount', 'description', 'is_active', 'fee_group_id', 'fee_head_id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'grace_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class);
    }

    public function feeHead()
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function getScopeLabelAttribute(): string
    {
        if ($this->fee_head_id) {
            return 'Head: ' . ($this->feeHead->name ?? '#' . $this->fee_head_id);
        }
        if ($this->fee_group_id) {
            return 'Group: ' . ($this->feeGroup->name ?? '#' . $this->fee_group_id);
        }

        return 'Whole school';
    }

    /** Plain-language summary, e.g. "₹20 a day after 5 days' grace, at most ₹500". */
    public function getSummaryAttribute(): string
    {
        $amt = number_format((float) $this->amount, 2);
        $grace = (int) $this->grace_days;
        $text = match ($this->fine_type) {
            'Daily' => "₹{$amt} a day after {$grace} days' grace",
            'Percentage' => rtrim(rtrim($amt, '0'), '.') . "% of the unpaid fee once more than {$grace} days late",
            default => "₹{$amt} once more than {$grace} days late",
        };
        if ($this->max_amount !== null) {
            $text .= ', at most ₹' . number_format((float) $this->max_amount, 2);
        }

        return $text;
    }
}
