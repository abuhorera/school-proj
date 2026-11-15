<?php

namespace App\Services\Fees;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free receipt numbers per prefix and year: YIS-2026-000001, YIS-2026-000002, ...
 *
 * Must be called inside the transaction that saves the payment, so a rolled-back
 * payment also rolls back its number.
 */
class ReceiptNumberGenerator
{
    public function next(?CarbonInterface $date = null): string
    {
        $prefix = config('fees.receipt_prefix', 'YIS');
        $year = ($date ?? now())->format('Y');
        $key = "{$prefix}-{$year}";

        DB::table('fee_receipt_sequences')->insertOrIgnore([
            'key' => $key,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('fee_receipt_sequences')->where('key', $key)->lockForUpdate()->first();
        $number = (int) $row->last_number + 1;

        DB::table('fee_receipt_sequences')->where('id', $row->id)->update([
            'last_number' => $number,
            'updated_at' => now(),
        ]);

        return $key . '-' . str_pad((string) $number, (int) config('fees.receipt_pad', 6), '0', STR_PAD_LEFT);
    }
}
