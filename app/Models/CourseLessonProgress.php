<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseLessonProgress extends Model
{
    use HasFactory;

    protected $table = 'course_lesson_progress';
    protected $guarded = [];

    protected $casts = [
        'is_completed' => 'boolean',
        'watch_pct' => 'decimal:2',
        'score' => 'decimal:2',
        'completed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'marked_at' => 'datetime',
    ];

    public function enrolment()
    {
        return $this->belongsTo(CourseEnrolment::class, 'enrolment_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson()
    {
        return $this->belongsTo(CourseLesson::class, 'lesson_id');
    }

    public function marker()
    {
        return $this->belongsTo(Staff::class, 'marked_by');
    }
}

