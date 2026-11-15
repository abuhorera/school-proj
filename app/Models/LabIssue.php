<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabIssue extends Model
{
    use HasFactory;

    protected $table = 'lab_issues';
    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'date',
        'due_back_on' => 'date',
        'settled_at' => 'datetime',
        'raise_repair' => 'boolean',
    ];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function labItem()
    {
        return $this->belongsTo(LabItem::class, 'lab_item_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function batch()
    {
        return $this->belongsTo(LabBatch::class, 'lab_batch_id');
    }

    public function session()
    {
        return $this->belongsTo(LabSession::class, 'lab_session_id');
    }

    public function getRecipientNameAttribute()
    {
        if ($this->to_type === 'student' && $this->student) {
            return $this->student->full_name . ' (' . ($this->student->admission_number ?? 'Student') . ')';
        } elseif ($this->to_type === 'staff' && $this->staff) {
            return $this->staff->first_name . ' ' . $this->staff->last_name . ' (' . ($this->staff->designation ?? 'Staff') . ')';
        } elseif ($this->to_type === 'section' && $this->section) {
            return ($this->section->class->name ?? '') . ' (' . $this->section->name . ')';
        } elseif ($this->to_type === 'batch' && $this->batch) {
            return ($this->batch->section ? $this->batch->section->class->name . ' - ' : '') . $this->batch->name;
        }
        return 'Recipient';
    }

    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'settled' => 'badge-success bg-success text-white',
            'overdue' => 'badge-danger bg-danger text-white',
            default => 'badge-warning bg-warning text-dark',
        };
    }
}

