<?php

namespace App\Models;

use App\Support\CbcRubric;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * What a teacher observed of one student against one core competency.
 *
 * Part II of the printable progress card, "21st-Century Core Competency
 * Observational Profile", printed the badge "Proficient" against every competency
 * for every student as a literal in the Blade file. Nothing in the schema linked a
 * student to a competency, so there was nothing for it to read. This is that link.
 */
class CbcCompetencyObservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'cbc_competency_id',
        'rubric_level', 'remark', 'observed_by', 'observed_on',
    ];

    protected $casts = [
        'observed_on' => 'date',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function competency()
    {
        return $this->belongsTo(CbcCompetency::class, 'cbc_competency_id');
    }

    public function observer()
    {
        return $this->belongsTo(User::class, 'observed_by');
    }

    public function scopeAssessed($query)
    {
        return $query->whereIn('rubric_level', CbcRubric::codes());
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
