<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenWallet extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;

    protected $table = 'canteen_wallets';
    /** Explicit list: request data can never set other columns (BUGFIX_PLAN E4). */
    protected $fillable = [
        'wallet_no', 'holder_type', 'holder_id', 'card_uid', 'balance', 'daily_limit', 'parent_daily_limit',
        'parent_txn_limit', 'pin_mode', 'pin', 'pin_above_amount', 'status', 'frozen_reason', 'last_used_at',
        'user_type', 'user_id', 'user_name',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'daily_limit' => 'decimal:2',
        'parent_daily_limit' => 'decimal:2',
        'parent_txn_limit' => 'decimal:2',
        'pin_above_amount' => 'decimal:2',
        'last_used_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'holder_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'holder_id');
    }

    public function transactions()
    {
        return $this->hasMany(CanteenTransaction::class, 'wallet_id');
    }

    public function topups()
    {
        return $this->hasMany(CanteenTopup::class, 'wallet_id');
    }

    public function orders()
    {
        return $this->hasMany(CanteenOrder::class, 'wallet_id');
    }

    public function getHolderNameAttribute()
    {
        if ($this->holder_type === 'staff') {
            $st = Staff::find($this->holder_id);
            return $st ? "{$st->first_name} {$st->last_name}" : ($this->user_name ?? 'Staff Member');
        } else {
            $stu = Student::find($this->holder_id);
            return $stu ? $stu->full_name : ($this->user_name ?? 'Student');
        }
    }

    public function getHolderSubtitleAttribute()
    {
        if ($this->holder_type === 'staff') {
            $st = Staff::find($this->holder_id);
            return $st ? ($st->designation ?? 'Staff') : 'Staff';
        } else {
            $stu = Student::with(['class', 'section'])->find($this->holder_id);
            if ($stu) {
                $cName = $stu->class->name ?? '';
                $sName = $stu->section->name ?? '';
                $adm = $stu->admission_no ?? $stu->admission_number ?? '';
                return trim("Class {$cName}" . ($sName ? " ({$sName})" : '') . ($adm ? " · {$adm}" : ''));
            }
            return 'Student';
        }
    }

    /**
     * The column is wallet_no; many views and older code read wallet_number.
     * (BUGFIX_PLAN C9)
     */
    public function getWalletNumberAttribute(): ?string
    {
        return $this->attributes['wallet_no'] ?? null;
    }

    /** Daily spend cap: the parent's limit when set, else the wallet's own. Null = no cap. */
    public function getEffectiveDailyLimitAttribute(): ?float
    {
        $limit = $this->parent_daily_limit ?? $this->daily_limit;

        return $limit === null ? null : (float) $limit;
    }

    /** Amount charged to this wallet today (voids and wallet refunds excluded). */
    public function spentToday(): float
    {
        return (float) CanteenOrder::where('wallet_id', $this->id)
            ->whereDate('created_at', today())
            ->where('status', '!=', 'voided')
            ->sum(\DB::raw('wallet_amount - wallet_refunded'));
    }

    public function needsPin(float $walletAmount): bool
    {
        return match ($this->pin_mode) {
            'always' => $walletAmount > 0,
            'above_amount' => $walletAmount > (float) ($this->pin_above_amount ?? 0),
            default => false,
        };
    }

    public function checkPin(?string $pin): bool
    {
        if (!$this->pin || $pin === null || $pin === '') {
            return false;
        }

        return str_starts_with($this->pin, '$2y$')
            ? \Illuminate\Support\Facades\Hash::check($pin, $this->pin)
            : hash_equals((string) $this->pin, (string) $pin);
    }

    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'frozen' => 'badge-danger bg-danger text-white',
            'holder_left' => 'badge-warning bg-warning text-dark',
            'closed' => 'badge-secondary bg-secondary text-white',
            default => 'badge-success bg-success text-white',
        };
    }
}

