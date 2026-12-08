<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    use HasFactory;

    protected $table = 'ai_usage_logs';

    protected $fillable = [
        'user_id',
        'module',
        'feature',
        'model',
        'prompt_tokens',
        'output_tokens',
        'total_tokens',
        'latency_ms',
        'status',
        'error_message',
    ];
}
