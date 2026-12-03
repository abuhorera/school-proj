<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * Sections belonging to a school, reached through their class.
     *
     * `sections` has no school_id column — it never has, in the migration or in any
     * database built from it — but eleven controllers filtered it with
     * `Section::where('school_id', $id)`. That does not fail on SQLite: Laravel quotes
     * identifiers, and SQLite treats a double-quoted name that matches no column as a
     * string literal, so the comparison became 'school_id' = 1 and every one of those
     * queries returned zero rows. The section dropdowns on those pages were therefore
     * always empty, with nothing in the logs to say why. On MySQL, where the same
     * expression is an unknown-column error, each of those pages would be a 500 instead.
     */
    public function scopeForSchool($query, $schoolId)
    {
        return $query->whereIn('class_id', SchoolClass::where('school_id', $schoolId)->select('id'));
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function class()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function inChargeTeacher()
    {
        return $this->belongsTo(Staff::class, 'in_charge_teacher_id');
    }

    public function classSubjects()
    {
        return $this->hasMany(ClassSubject::class, 'section_id');
    }

    public function timetables()
    {
        return $this->hasMany(Timetable::class, 'section_id');
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'section_id');
    }

    public function students()
    {
        return $this->hasManyThrough(Student::class, StudentEnrollment::class, 'section_id', 'id', 'id', 'student_id');
    }
}
