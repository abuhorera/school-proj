<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 (docs/BUGFIX_PLAN.md) — canteen money safety.
 *
 * canteen_orders:
 *  - wallet/cash/upi/card_amount: what each tender actually paid (C4, C7)
 *  - refunded_amount / wallet_refunded: running refund totals so refunds and voids
 *    can never give back more than was paid (C3, C4)
 *  - client_uuid: the POS's sale reference, so a retried request never charges twice
 *  - status "paid" (legacy default) normalised to "completed"
 */
return new class extends Migration
{
    public function up()
    {
        $missing = fn (string $column) => !Schema::hasColumn('canteen_orders', $column);

        Schema::table('canteen_orders', function (Blueprint $table) use ($missing) {
            if ($missing('client_uuid')) $table->string('client_uuid', 64)->nullable()->unique();
            if ($missing('wallet_amount')) $table->decimal('wallet_amount', 10, 2)->default(0);
            if ($missing('cash_amount')) $table->decimal('cash_amount', 10, 2)->default(0);
            if ($missing('upi_amount')) $table->decimal('upi_amount', 10, 2)->default(0);
            if ($missing('card_amount')) $table->decimal('card_amount', 10, 2)->default(0);
            if ($missing('refunded_amount')) $table->decimal('refunded_amount', 10, 2)->default(0);
            if ($missing('wallet_refunded')) $table->decimal('wallet_refunded', 10, 2)->default(0);
        });

        // Back-fill tender split for existing orders from their single payment method.
        foreach (['wallet', 'cash', 'upi', 'card'] as $tender) {
            DB::table('canteen_orders')
                ->where('payment_method', $tender)
                ->where("{$tender}_amount", 0)
                ->update(["{$tender}_amount" => DB::raw('net_total')]);
        }

        // Back-fill refund totals from refunds already recorded.
        $refunds = DB::table('canteen_refunds')
            ->select('order_id', 'refund_to', DB::raw('SUM(amount) as total'))
            ->groupBy('order_id', 'refund_to')
            ->get();
        foreach ($refunds->groupBy('order_id') as $orderId => $rows) {
            DB::table('canteen_orders')->where('id', $orderId)->update([
                'refunded_amount' => $rows->sum('total'),
                'wallet_refunded' => $rows->where('refund_to', 'wallet')->sum('total'),
            ]);
        }

        DB::table('canteen_orders')->where('status', 'paid')->update(['status' => 'completed']);
    }

    public function down()
    {
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }

        Schema::table('canteen_orders', function (Blueprint $table) {
            $table->dropUnique(['client_uuid']);
            $table->dropColumn(['client_uuid', 'wallet_amount', 'cash_amount', 'upi_amount', 'card_amount', 'refunded_amount', 'wallet_refunded']);
        });
    }
};
