<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'class_id', 'section_id', 'subject_id',
        'title', 'assessment_date', 'type', 'description',
    ];

    /**
     * assessment_date was an untyped string, so every view that wanted to print it
     * had to Carbon::parse it and crashed on null.
     */
    protected $casts = [
        'assessment_date' => 'date',
    ];

    /** The assessment types the create form offers. */
    public const TYPES = ['Formative', 'Summative', 'Portfolio', 'Peer', 'Project'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function evaluations()
    {
        return $this->hasMany(CbcStudentEvaluation::class, 'cbc_assessment_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
