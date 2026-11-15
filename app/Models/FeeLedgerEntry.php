<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One change to the money on a fee item. Append-only: a mistake is fixed by a new
 * entry that reverses it, never by editing or deleting history.
 */
class FeeLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    /** entry_type => label shown on statements */
    public const TYPES = [
        'opening' => 'Balance when the ledger started',
        'charge' => 'Fee charged',
        'price_revision' => 'Fee price changed',
        'concession' => 'Concession given',
        'payment' => 'Payment received',
        'void' => 'Payment reverted',
        'fine_waiver' => 'Late fine waived',
        'removal' => 'Fee removed',
        'carry_forward' => 'Moved to / from Arrears',
        'write_off' => 'Written off',
        'credit_applied' => 'Paid from fee credit',
        'credit_reversed' => 'Use of fee credit reverted',
        'correction' => 'Correction',
        'adjustment' => 'Adjustment',
    ];

    /** ledger column => stored column on student_fee_allocations */
    public const COLUMNS = [
        'delta_final' => 'final_amount',
        'delta_paid' => 'paid_amount',
        'delta_discount' => 'discount_amount',
        'delta_fine_assessed' => 'fine_assessed',
        'delta_fine_paid' => 'fine_paid',
        'delta_fine_waived' => 'fine_waived',
    ];

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger entries cannot be changed. Add a reversing entry instead.'));
        static::deleting(fn () => throw new LogicException('Ledger entries cannot be deleted. Add a reversing entry instead.'));
    }

    public function allocation()
    {
        return $this->belongsTo(StudentFeeAllocation::class, 'allocation_id');
    }

    public function label(): string
    {
        return self::TYPES[$this->entry_type] ?? ucfirst($this->entry_type);
    }

    /** Change to what the student owes (fee and late fine) caused by this entry. */
    public function owedChange(): float
    {
        return round(
            (float) $this->delta_final - (float) $this->delta_paid
            + (float) $this->delta_fine_assessed - (float) $this->delta_fine_paid - (float) $this->delta_fine_waived,
            2
        );
    }
}
