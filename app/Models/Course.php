<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';
    protected $guarded = [];

    protected $casts = [
        'instructor_ids' => 'array',
        'audience_classes' => 'array',
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'distinction_score' => 'decimal:2',
        'cpd_hours' => 'decimal:2',
        'lock_skip' => 'boolean',
        'linear_progression' => 'boolean',
        'give_certificate' => 'boolean',
        'hold_certificates' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function leadInstructor()
    {
        return $this->belongsTo(Staff::class, 'lead_instructor_id');
    }

    public function sections()
    {
        return $this->hasMany(CourseSection::class, 'course_id')->orderBy('sort');
    }

    public function lessons()
    {
        return $this->hasMany(CourseLesson::class, 'course_id')->orderBy('sort');
    }

    public function enrolments()
    {
        return $this->hasMany(CourseEnrolment::class, 'course_id');
    }

    public function activeEnrolments()
    {
        return $this->hasMany(CourseEnrolment::class, 'course_id')->where('status', '!=', 'paused');
    }

    public function certificates()
    {
        return $this->hasMany(CourseCertificate::class, 'course_id');
    }

    public function orders()
    {
        return $this->hasMany(CourseOrder::class, 'course_id');
    }

    public function discussions()
    {
        return $this->hasMany(CourseDiscussion::class, 'course_id');
    }

    // Accessors
    public function getLearnersCountAttribute()
    {
        return $this->enrolments()->count();
    }

    public function getLessonsCountAttribute()
    {
        return $this->lessons()->count();
    }

    public function getSectionsCountAttribute()
    {
        return $this->sections()->count();
    }

    public function getAvgProgressAttribute()
    {
        $avg = $this->enrolments()->avg('progress_pct');
        return $avg ? round($avg, 1) : 0;
    }

    public function getCompletedPctAttribute()
    {
        $total = $this->enrolments()->count();
        if ($total == 0) return 0;
        $comp = $this->enrolments()->where('status', 'completed')->count();
        return round(($comp / $total) * 100, 1);
    }

    public function getNeedAttentionCountAttribute()
    {
        return $this->enrolments()->whereIn('status', ['at_risk', 'overdue', 'inactive', 'behind'])->count();
    }

    public function getFormattedPriceAttribute()
    {
        if ($this->pricing_type === 'free' || (float)$this->price == 0) {
            return 'Free';
        }
        return '₹' . number_format($this->price, 2);
    }

    public function getAudienceLabelAttribute()
    {
        if ($this->audience_type === 'staff') {
            return 'Staff';
        }
        if ($this->audience_type === 'classes') {
            $classes = is_array($this->audience_classes) ? count($this->audience_classes) : 1;
            return "{$classes} class/section";
        }
        return 'Everyone';
    }
}

