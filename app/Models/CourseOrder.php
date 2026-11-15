<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseOrder extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'course_orders';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'order_no', 'receipt_no', 'course_id', 'user_type', 'user_id', 'buyer_name', 'amount', 'coupon_id',
        'coupon_code', 'discount_amount', 'pay_mode', 'payment_channel', 'reference_no',
        'school_bank_account_id', 'status', 'paid_on', 'refunded_on', 'refund_amount', 'refund_reason',
        'notes', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'paid_on' => 'date',
        'refunded_on' => 'date',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function coupon()
    {
        return $this->belongsTo(CourseCoupon::class, 'coupon_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'user_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'user_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'school_bank_account_id');
    }

    public function creator()
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }
}

