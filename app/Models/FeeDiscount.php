<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeDiscount extends Model
{
    use \App\Models\Concerns\Auditable;
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'school_id', 'name', 'code', 'type', 'amount', 'description', 'is_active',
        'applies_to_head_ids', 'valid_from', 'valid_to', 'needs_approval',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_active' => 'boolean',
        'needs_approval' => 'boolean',
        'applies_to_head_ids' => 'array',
        'valid_from' => 'date',
        'valid_to' => 'date',
    ];

    /** Usable today: active and within its valid dates. */
    public function isUsable(?\Carbon\CarbonInterface $on = null): bool
    {
        $on = ($on ?? today())->copy()->startOfDay();

        return $this->is_active
            && (!$this->valid_from || $on->gte($this->valid_from))
            && (!$this->valid_to || $on->lte($this->valid_to));
    }

    /** Whether this discount may be given on a fee head (empty list = every head). */
    public function appliesToHead(?int $headId): bool
    {
        $heads = array_map('intval', (array) ($this->applies_to_head_ids ?? []));

        return !$heads || ($headId && in_array($headId, $heads, true));
    }

    public function getScopeLabelAttribute(): string
    {
        $heads = array_filter((array) ($this->applies_to_head_ids ?? []));
        if (!$heads) {
            return 'All fee heads';
        }

        return FeeHead::whereIn('id', $heads)->orderBy('name')->pluck('name')->implode(', ');
    }

    /** Concession on one fee head of the given gross amount, never more than the head. */
    public function amountFor(float $gross): float
    {
        $value = strtolower((string) $this->type) === 'percentage'
            ? $gross * ((float) $this->amount / 100)
            : (float) $this->amount;

        return round(min(max($value, 0), $gross), 2);
    }

    public function getLabelAttribute(): string
    {
        return strtolower((string) $this->type) === 'percentage'
            ? "{$this->name} (" . rtrim(rtrim(number_format((float) $this->amount, 2), '0'), '.') . '%)'
            : "{$this->name} (₹" . number_format((float) $this->amount, 2) . ')';
    }
}
