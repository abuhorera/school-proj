<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseEnrolment extends Model
{
    use HasFactory;

    protected $table = 'course_enrolments';
    protected $guarded = [];

    protected $casts = [
        'progress_pct' => 'decimal:2',
        'score' => 'decimal:2',
        'last_active_at' => 'datetime',
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'paused_at' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function lastLesson()
    {
        return $this->belongsTo(CourseLesson::class, 'last_lesson_id');
    }

    public function lessonProgress()
    {
        return $this->hasMany(CourseLessonProgress::class, 'enrolment_id');
    }

    public function certificate()
    {
        return $this->hasOne(CourseCertificate::class, 'enrolment_id');
    }

    public function getLearnerNameAttribute()
    {
        if ($this->user_type === 'staff') {
            $st = $this->staff ?? Staff::find($this->staff_id ?: $this->user_id);
            return $st ? "{$st->first_name} {$st->last_name}" : 'Staff Member';
        }
        $stu = $this->student ?? Student::find($this->student_id ?: $this->user_id);
        return $stu ? $stu->full_name : 'Student';
    }

    public function getLearnerSubtitleAttribute()
    {
        if ($this->user_type === 'staff') {
            $st = $this->staff ?? Staff::find($this->staff_id ?: $this->user_id);
            return $st ? ($st->designation ?? 'Staff · ' . ($st->employee_id ?? '')) : 'Staff';
        }
        $stu = $this->student ?? Student::with('schoolClass')->find($this->student_id ?: $this->user_id);
        if ($stu) {
            $c = $stu->schoolClass->name ?? '';
            $adm = $stu->admission_no ?? '';
            $roll = $stu->roll_no ? " · Roll {$stu->roll_no}" : '';
            return trim("{$c} · {$adm}{$roll}");
        }
        return 'Student';
    }

    public function getStatusBadgeAttribute()
    {
        $map = [
            'completed' => ['label' => 'Completed', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
            'on_track' => ['label' => 'On track', 'class' => 'bg-blue-100 text-blue-800 border-blue-300'],
            'behind' => ['label' => 'Behind', 'class' => 'bg-amber-100 text-amber-800 border-amber-300'],
            'at_risk' => ['label' => 'At risk', 'class' => 'bg-orange-100 text-orange-800 border-orange-300'],
            'overdue' => ['label' => 'Overdue', 'class' => 'bg-rose-100 text-rose-800 border-rose-300'],
            'inactive' => ['label' => 'Inactive', 'class' => 'bg-slate-100 text-slate-800 border-slate-300'],
            'not_started' => ['label' => 'Not started', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
            'expired' => ['label' => 'Expired', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
            'paused' => ['label' => 'Paused', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
        ];
        return $map[$this->status] ?? ['label' => ucfirst($this->status), 'class' => 'bg-slate-100 text-slate-700'];
    }
}

