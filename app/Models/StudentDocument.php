<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'name',
        'file_path',
        'file_size',
        'file_type',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

