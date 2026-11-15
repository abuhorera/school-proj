<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlumniEvent extends Model
{
    use HasFactory;

    protected $table = 'alumni_events';

    protected $guarded = ['id'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'rsvp_deadline' => 'date',
        'allow_guests' => 'boolean',
        'show_on_website' => 'boolean',
    ];

    public function rsvps()
    {
        return $this->hasMany(AlumniEventRsvp::class, 'alumni_event_id');
    }

    public function goingRsvps()
    {
        return $this->hasMany(AlumniEventRsvp::class, 'alumni_event_id')->where('response', 'going');
    }

    public function getGoingCountAttribute()
    {
        return $this->rsvps()->where('response', 'going')->count();
    }

    public function getHeadcountAttribute()
    {
        $rsvps = $this->rsvps()->whereIn('response', ['going', 'walk_in'])->get();
        return $rsvps->sum(function ($r) {
            return 1 + (int)$r->guests;
        });
    }

    public function getMaybeCountAttribute()
    {
        return $this->rsvps()->where('response', 'maybe')->count();
    }

    public function getDeclinedCountAttribute()
    {
        return $this->rsvps()->where('response', 'declined')->count();
    }

    public function getWaitlistedCountAttribute()
    {
        return $this->rsvps()->where('response', 'waitlisted')->count();
    }

    public function getArrivedCountAttribute()
    {
        return $this->rsvps()->whereNotNull('checked_in_at')->count();
    }

    public function getArrivedHeadcountAttribute()
    {
        $rsvps = $this->rsvps()->whereNotNull('checked_in_at')->get();
        return $rsvps->sum(function ($r) {
            return 1 + (int)$r->guests;
        });
    }
}

