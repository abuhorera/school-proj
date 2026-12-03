<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbcPathway extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'name', 'description', 'icon',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function tracks()
    {
        return $this->hasMany(CbcTrack::class, 'cbc_pathway_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
