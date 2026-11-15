<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabBatch extends Model
{
    use HasFactory;

    protected $table = 'lab_batches';
    protected $guarded = [];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function students()
    {
        return $this->hasMany(LabBatchStudent::class, 'lab_batch_id');
    }

    public function sessions()
    {
        return $this->hasMany(LabSession::class, 'lab_batch_id');
    }
}

