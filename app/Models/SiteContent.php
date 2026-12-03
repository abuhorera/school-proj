<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One editable content group of the public website (see App\Support\SiteContent). */
class SiteContent extends Model
{
    protected $fillable = ['group', 'value', 'updated_by'];

    protected $casts = ['value' => 'array'];
}
