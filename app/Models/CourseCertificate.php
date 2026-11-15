<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseCertificate extends Model
{
    use HasFactory;

    protected $table = 'course_certificates';
    protected $guarded = [];

    protected $casts = [
        'score' => 'decimal:2',
        'cpd_hours' => 'decimal:2',
        'issued_at' => 'date',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function enrolment()
    {
        return $this->belongsTo(CourseEnrolment::class, 'enrolment_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'user_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'user_id');
    }

    public function getKindLabelAttribute()
    {
        $map = [
            'completion' => 'Completion',
            'participation' => 'Participation',
            'distinction' => 'Distinction',
        ];
        return $map[$this->kind] ?? ucfirst($this->kind);
    }
}

