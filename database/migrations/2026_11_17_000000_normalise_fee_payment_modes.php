<?php

use App\Services\Fees\FeeCollectionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "cash" / "Cash", "UPI" / "QR / UPI" were counted as different modes in reports.
 * Rewrites each stored spelling to the one name the system uses. Values it cannot
 * place (e.g. the old "Wallet") are left alone and show up on the Fee Data Audit page.
 */
return new class extends Migration
{
    public function up()
    {
        $known = array_merge(array_keys(config('fees.payment_modes')), [FeeCollectionService::SPLIT_MODE]);

        $seen = DB::table('fee_payments')->whereNotIn('payment_method', $known)->distinct()->pluck('payment_method');
        foreach ($seen as $value) {
            $clean = FeeCollectionService::normaliseMode($value);
            if (in_array($clean, $known, true) && $clean !== $value) {
                DB::table('fee_payments')->where('payment_method', $value)->update(['payment_method' => $clean]);
            }
        }
    }

    public function down()
    {
        // The original spellings are not kept; the new names are valid everywhere.
    }
};
