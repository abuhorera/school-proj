<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'school_id', 'bank_name', 'account_name', 'account_number', 'ifsc_code', 'branch', 'current_balance',
        'account_type', 'opening_balance',
    ];

    public function incomes()
    {
        return $this->hasMany(Income::class, 'school_bank_account_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'school_bank_account_id');
    }
}

