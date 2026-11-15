<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeGroup extends Model
{
    use HasFactory;
    use \App\Models\Concerns\Auditable;

    protected $fillable = ['school_id', 'session_id', 'name', 'description'];

    public function types()
    {
        return $this->hasMany(FeeType::class);
    }

    public function feeTypes()
    {
        return $this->hasMany(FeeType::class);
    }

    public function session()
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    /** All prices in the group (one per head, or one per head per class). */
    public function masters()
    {
        return $this->hasManyThrough(FeeMaster::class, FeeType::class, 'fee_group_id', 'fee_type_id');
    }

    /**
     * What one student pays for this group, as [min, max] across classes.
     * A class-specific price replaces the "all classes" price of the same head.
     *
     * @return array{0: float, 1: float}
     */
    public function getStudentTotalRangeAttribute(): array
    {
        $masters = $this->feeTypes->flatMap->feeMasters;
        if ($masters->isEmpty()) {
            return [0.0, 0.0];
        }

        $classIds = $masters->pluck('class_id')->filter()->unique()->values();
        $scenarios = $classIds->isEmpty() ? collect([null]) : $classIds->push(null);

        $totals = $scenarios->map(function ($classId) {
            return $this->feeTypes->sum(function ($type) use ($classId) {
                $own = $classId ? $type->feeMasters->firstWhere('class_id', $classId) : null;
                $all = $type->feeMasters->firstWhere('class_id', null);
                return (float) (($own ?? $all)?->amount ?? 0);
            });
        });

        return [round($totals->min(), 2), round($totals->max(), 2)];
    }

    /** Highest per-student total (kept as total_amount for existing screens). */
    public function getTotalAmountAttribute(): float
    {
        return $this->student_total_range[1];
    }

    public function getHasClassPricesAttribute(): bool
    {
        return $this->feeTypes->flatMap->feeMasters->whereNotNull('class_id')->isNotEmpty();
    }

    public function getAssignedStudentsCountAttribute()
    {
        $typeIds = $this->feeTypes->pluck('id');
        $masterIds = FeeMaster::whereIn('fee_type_id', $typeIds)->pluck('id');
        return StudentFeeAllocation::whereIn('fee_master_id', $masterIds)->distinct('student_id')->count('student_id');
    }
}
