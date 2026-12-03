<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'cbc_strand_id', 'name', 'code', 'description',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function strand()
    {
        return $this->belongsTo(CbcStrand::class, 'cbc_strand_id');
    }

    public function evaluations()
    {
        return $this->hasMany(CbcStudentEvaluation::class, 'cbc_outcome_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
