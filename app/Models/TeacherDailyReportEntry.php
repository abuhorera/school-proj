<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherDailyReportEntry extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'students_present' => 'integer',
        'students_total' => 'integer',
        'sort_order' => 'integer',
    ];

    public const STATUSES = [
        'taught' => 'Taught',
        'substitution' => 'Substitution',
        'revision' => 'Revision',
        'test_conducted' => 'Test Conducted',
        'cancelled' => 'Free / Cancelled',
    ];

    public const METHODS = [
        'Lecture',
        'Interactive Discussion',
        'Smart Board',
        'Activity / Group Work',
        'Lab / Practical',
        'Class Test / Quiz',
    ];

    public function report()
    {
        return $this->belongsTo(TeacherDailyReport::class, 'teacher_daily_report_id');
    }

    public function timetable()
    {
        return $this->belongsTo(Timetable::class);
    }

    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class);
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

    public function lessonPlanTopic()
    {
        return $this->belongsTo(LessonPlanTopic::class);
    }
}
