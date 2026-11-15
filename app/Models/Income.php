<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'school_id', 'income_head_id', 'name', 'invoice_no', 'date', 'amount', 'payment_method', 'note',
        'school_bank_account_id', 'invoice_number', 'description', 'attachment', 'source_type', 'source_id', 'source_part',
    ];

    public function head()
    {
        return $this->belongsTo(IncomeHead::class, 'income_head_id');
    }

    public function incomeHead()
    {
        return $this->belongsTo(IncomeHead::class, 'income_head_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'school_bank_account_id');
    }
}

