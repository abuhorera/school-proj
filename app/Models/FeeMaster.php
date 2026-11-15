<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeMaster extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    protected $fillable = ['school_id', 'session_id', 'fee_type_id', 'class_id', 'amount', 'due_date', 'fine_amount', 'is_arrears'];

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function session()
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function allocations()
    {
        return $this->hasMany(StudentFeeAllocation::class, 'fee_master_id');
    }

    public function revisions()
    {
        return $this->hasMany(FeeAmountRevision::class, 'fee_master_id');
    }
}

