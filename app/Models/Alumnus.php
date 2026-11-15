<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alumnus extends Model
{
    use HasFactory;

    protected $table = 'alumni';

    protected $guarded = ['id'];

    protected $casts = [
        'social_links' => 'array',
        'consent_contact' => 'boolean',
        'consent_directory' => 'boolean',
        'consent_showcase' => 'boolean',
        'is_verified' => 'boolean',
        'contact_is_parent' => 'boolean',
        'date_of_birth' => 'date',
        'passed_out_at' => 'date',
        'left_at' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function rsvps()
    {
        return $this->hasMany(AlumniEventRsvp::class, 'alumnus_id');
    }

    public function getInitialsAttribute()
    {
        $words = preg_split("/\s+/", trim($this->full_name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_substr($w, 0, 1);
        }
        return mb_strtoupper($initials) ?: 'AL';
    }
}

