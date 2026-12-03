<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcCompetency extends Model
{
    use HasFactory;

    /**
     * Named rather than `$guarded = []`: school_id decides which school's curriculum a
     * row belongs to and is never taken from a form.
     */
    protected $fillable = [
        'school_id', 'name', 'category', 'description', 'indicators', 'is_active',
    ];

    protected $casts = [
        'indicators' => 'array',
        'is_active' => 'boolean',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function observations()
    {
        return $this->hasMany(CbcCompetencyObservation::class, 'cbc_competency_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
