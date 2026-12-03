<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The class teacher's holistic summary for one student in one academic session.
 *
 * The progress card's "Class Teacher's Holistic Summary & Recommendations" box was a
 * fixed paragraph in the Blade file with the child's first name interpolated into it,
 * so every student was described as having "demonstrated commendable diligence" and
 * recommended for "advanced investigative projects in STEM". This is where a real
 * summary is kept; an empty one prints as a blank box the teacher has yet to fill.
 */
class CbcReportSummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'academic_session_id',
        'summary', 'recommendations', 'authored_by',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function session()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'authored_by');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
