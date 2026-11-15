<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabBatchStudent extends Model
{
    use HasFactory;

    protected $table = 'lab_batch_students';
    protected $guarded = [];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function batch()
    {
        return $this->belongsTo(LabBatch::class, 'lab_batch_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}

