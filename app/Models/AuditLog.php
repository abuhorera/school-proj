<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'event', 'auditable_type', 'auditable_id',
        'old_values', 'new_values', 'url', 'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /** Readable record type, e.g. "Fee payment". */
    public function getRecordLabelAttribute(): string
    {
        return config('audit.labels.' . $this->auditable_type)
            ?? ucfirst(strtolower(trim(preg_replace('/(?<!^)[A-Z]/', ' $0', class_basename($this->auditable_type)))));
    }
}
