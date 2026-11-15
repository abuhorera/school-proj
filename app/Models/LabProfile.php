<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabProfile extends Model
{
    use HasFactory;

    protected $table = 'lab_profiles';
    protected $guarded = [];

    protected $casts = [
        'subject_ids' => 'array',
        'is_active' => 'boolean',
    ];

    public function room()
    {
        return $this->belongsTo(ClassroomRoom::class, 'room_id');
    }

    public function inchargeStaff()
    {
        return $this->belongsTo(Staff::class, 'incharge_staff_id');
    }

    public function assistantStaff()
    {
        return $this->belongsTo(Staff::class, 'assistant_staff_id');
    }

    public function batches()
    {
        return $this->hasMany(LabBatch::class, 'lab_id');
    }

    public function batchStudents()
    {
        return $this->hasMany(LabBatchStudent::class, 'lab_id');
    }

    public function items()
    {
        return $this->hasMany(LabItem::class, 'lab_id');
    }

    public function sessions()
    {
        return $this->hasMany(LabSession::class, 'lab_id');
    }

    public function incidents()
    {
        return $this->hasMany(LabIncident::class, 'lab_id');
    }

    public function issues()
    {
        return $this->hasMany(LabIssue::class, 'lab_id');
    }

    public function getKindLabelAttribute()
    {
        $kinds = [
            'physics' => 'Physics lab',
            'chemistry' => 'Chemistry lab',
            'biology' => 'Biology lab',
            'science' => 'Science lab (combined)',
            'computer' => 'Computer lab',
            'language' => 'Language lab',
            'maths' => 'Maths lab',
            'geography' => 'Geography lab',
            'atl' => 'Tinkering / robotics lab',
            'home_science' => 'Home science lab',
            'other' => 'Other lab',
        ];
        return $kinds[$this->lab_kind] ?? ucfirst($this->lab_kind);
    }
}

