<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlumniSetting extends Model
{
    use HasFactory;

    protected $table = 'alumni_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'include_leavers' => 'boolean',
        'last_synced_at' => 'datetime',
    ];
}

