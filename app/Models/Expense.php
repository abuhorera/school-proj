<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'school_id', 'title', 'category', 'amount', 'date', 'invoice_no', 'remarks', 'name',
        'expense_head_id', 'school_bank_account_id', 'invoice_number', 'description', 'attachment', 'source_type', 'source_id',
    ];

    public function head()
    {
        return $this->belongsTo(ExpenseHead::class, 'expense_head_id');
    }

    public function expenseHead()
    {
        return $this->belongsTo(ExpenseHead::class, 'expense_head_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'school_bank_account_id');
    }
}
