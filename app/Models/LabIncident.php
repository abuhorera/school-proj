<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabIncident extends Model
{
    use HasFactory;

    protected $table = 'lab_incidents';
    protected $guarded = [];

    protected $casts = [
        'occurred_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function lab()
    {
        return $this->belongsTo(LabProfile::class, 'lab_id');
    }

    public function closedByStaff()
    {
        return $this->belongsTo(Staff::class, 'closed_by');
    }

    public function getSeverityBadgeClassAttribute()
    {
        return match($this->severity) {
            'serious' => 'badge-danger bg-danger text-white',
            'moderate' => 'badge-warning bg-warning text-dark',
            default => 'badge-info bg-info text-white',
        };
    }

    public function getTypeLabelAttribute()
    {
        $types = [
            'injury' => 'Injury / cut / burn',
            'spill' => 'Chemical spill',
            'fire' => 'Fire / smoke',
            'gas' => 'Gas leak / fumes',
            'electrical' => 'Electrical shock / short',
            'breakage' => 'Breakage',
            'near_miss' => 'Near miss',
            'other' => 'Other',
        ];
        return $types[$this->type] ?? ucfirst($this->type);
    }
}

