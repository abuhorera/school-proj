<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use Auditable, HasFactory;

    protected $table = 'system_settings';

    protected $fillable = [
        'group',
        'key',
        'value',
        'is_encrypted',
        'updated_by',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    /**
     * Never write raw or encrypted credential values into audit_logs.
     *
     * @var array<int, string>
     */
    protected array $auditExclude = ['value'];
}
