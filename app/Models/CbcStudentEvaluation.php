<?php

namespace App\Models;

use App\Support\CbcRubric;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcStudentEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'cbc_assessment_id', 'student_id', 'cbc_outcome_id',
        'rubric_level', 'teacher_feedback',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function assessment()
    {
        return $this->belongsTo(CbcAssessment::class, 'cbc_assessment_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function outcome()
    {
        return $this->belongsTo(CbcOutcome::class, 'cbc_outcome_id');
    }

    /** Rows that carry one of the four rubric levels, i.e. that were actually assessed. */
    public function scopeAssessed($query)
    {
        return $query->whereIn('rubric_level', CbcRubric::codes());
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
