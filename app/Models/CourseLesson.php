<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseLesson extends Model
{
    use HasFactory;

    protected $table = 'course_lessons';
    protected $guarded = [];

    protected $casts = [
        'is_preview' => 'boolean',
        'is_required' => 'boolean',
        'live_at' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function quizzes()
    {
        return $this->hasMany(CourseQuiz::class, 'lesson_id')->orderBy('sort');
    }

    public function progress()
    {
        return $this->hasMany(CourseLessonProgress::class, 'lesson_id');
    }

    public function getTypeLabelAttribute()
    {
        $types = [
            'video' => 'Video',
            'article' => 'Notes / article',
            'pdf' => 'PDF document',
            'audio' => 'Audio',
            'quiz' => 'Quiz / test',
            'assignment' => 'Assignment',
            'embed' => 'Embedded activity',
            'live' => 'Live session',
        ];
        return $types[$this->type] ?? ucfirst($this->type);
    }

    public function getTypeIconAttribute()
    {
        $icons = [
            'video' => 'fa-video',
            'article' => 'fa-file-lines',
            'pdf' => 'fa-file-pdf',
            'audio' => 'fa-headphones',
            'quiz' => 'fa-circle-question',
            'assignment' => 'fa-clipboard-list',
            'embed' => 'fa-code',
            'live' => 'fa-tower-broadcast',
        ];
        return $icons[$this->type] ?? 'fa-circle';
    }
}

