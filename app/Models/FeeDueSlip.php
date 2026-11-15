<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeDueSlip extends Model
{
    protected $table = 'fee_due_slips';

    protected $fillable = [
        'school_id', 'student_id', 'slip_code', 'month', 'basis', 'previous_due', 'current_due', 'total_due',
        'generated_on', 'pay_by', 'breakdown', 'generated_by',
    ];

    protected $casts = [
        'previous_due' => 'decimal:2',
        'current_due' => 'decimal:2',
        'total_due' => 'decimal:2',
        'generated_on' => 'date',
        'pay_by' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function lines(): array
    {
        return json_decode((string) $this->breakdown, true) ?: [];
    }
}
