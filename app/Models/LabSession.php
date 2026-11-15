<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabSession extends Model
{
    use HasFactory;

    protected $table = 'lab_sessions';
    protected $guarded = [];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function batch()
    {
        return $this->belongsTo(LabBatch::class, 'lab_batch_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}

