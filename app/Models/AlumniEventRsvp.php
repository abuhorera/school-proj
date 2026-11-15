<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlumniEventRsvp extends Model
{
    use HasFactory;

    protected $table = 'alumni_event_rsvps';

    protected $guarded = ['id'];

    protected $casts = [
        'checked_in_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(AlumniEvent::class, 'alumni_event_id');
    }

    public function alumnus()
    {
        return $this->belongsTo(Alumnus::class, 'alumnus_id');
    }

    public function getResponseTextAttribute()
    {
        return match ($this->response) {
            'going' => 'Going',
            'maybe' => 'Maybe',
            'declined' => 'Not going',
            'waitlisted' => 'Waitlisted',
            'walk_in' => 'Walk-in',
            default => ucfirst($this->response),
        };
    }
}

