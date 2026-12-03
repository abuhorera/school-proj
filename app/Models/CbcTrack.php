<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcTrack extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'cbc_pathway_id', 'name', 'description',
        'compulsory_subjects', 'elective_subjects',
    ];

    protected $casts = [
        'compulsory_subjects' => 'array',
        'elective_subjects' => 'array',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function pathway()
    {
        return $this->belongsTo(CbcPathway::class, 'cbc_pathway_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
