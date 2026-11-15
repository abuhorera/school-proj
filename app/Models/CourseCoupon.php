<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseCoupon extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'course_coupons';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'code', 'type', 'value', 'course_ids', 'starts_at', 'ends_at', 'max_uses', 'per_learner_limit',
        'times_used', 'min_amount', 'note', 'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'course_ids' => 'array',
        'starts_at' => 'date',
        'ends_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function orders()
    {
        return $this->hasMany(CourseOrder::class, 'coupon_id');
    }

    public function getDiscountLabelAttribute()
    {
        if ($this->type === 'percent') {
            return intval($this->value) . '% off';
        }
        return '₹' . number_format($this->value, 2) . ' off';
    }
}

