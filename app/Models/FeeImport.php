<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeImport extends Model
{
    use \App\Models\Concerns\Auditable;

    public const CHECKED = 'checked';
    public const IMPORTED = 'imported';
    public const ROLLED_BACK = 'rolled_back';

    public const TYPES = [
        'opening_balances' => 'Opening balances (old dues and advance credit)',
        'past_receipts' => 'Past receipts (payments taken before this system)',
    ];

    protected $guarded = [];

    /** The big text columns are kept out of the audit log. */
    protected array $auditExclude = ['payload', 'report'];

    protected $casts = ['total_amount' => 'decimal:2', 'due_date' => 'date', 'imported_at' => 'datetime', 'rolled_back_at' => 'datetime'];

    public function report(): array
    {
        return json_decode((string) $this->report, true) ?: [];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
