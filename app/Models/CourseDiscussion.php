<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseDiscussion extends Model
{
    use HasFactory;

    protected $table = 'course_discussions';
    protected $guarded = [];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_hidden' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson()
    {
        return $this->belongsTo(CourseLesson::class, 'lesson_id');
    }

    public function parent()
    {
        return $this->belongsTo(CourseDiscussion::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(CourseDiscussion::class, 'parent_id');
    }
}

