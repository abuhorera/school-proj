<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Categories
        if (!Schema::hasTable('canteen_categories')) {
            Schema::create('canteen_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('color', 20)->default('#ef4444');
                $table->integer('sort')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Outlets
        if (!Schema::hasTable('canteen_outlets')) {
            Schema::create('canteen_outlets', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('code', 30)->unique();
                $table->string('type', 40)->default('canteen'); // canteen, kiosk, tuckshop, cafe, mess
                $table->string('operator', 40)->default('school'); // school, contractor
                $table->string('contractor_name', 120)->nullable();
                $table->decimal('commission_pct', 5, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. Counters
        if (!Schema::hasTable('canteen_counters')) {
            Schema::create('canteen_counters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id');
                $table->string('name', 80);
                $table->string('code', 30)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Shifts (Day Sheet / Z Report)
        if (!Schema::hasTable('canteen_shifts')) {
            Schema::create('canteen_shifts', function (Blueprint $table) {
                $table->id();
                $table->string('shift_no', 40)->unique();
                $table->unsignedBigInteger('outlet_id');
                $table->unsignedBigInteger('counter_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->dateTime('opened_at');
                $table->dateTime('closed_at')->nullable();
                $table->decimal('opening_cash', 10, 2)->default(0);
                $table->decimal('closing_cash', 10, 2)->nullable();
                $table->decimal('counted_cash', 10, 2)->nullable();
                $table->decimal('cash_difference', 10, 2)->default(0);
                $table->decimal('wallet_sales', 10, 2)->default(0);
                $table->decimal('cash_sales', 10, 2)->default(0);
                $table->decimal('total_sales', 10, 2)->default(0);
                $table->integer('orders_count')->default(0);
                $table->string('status', 30)->default('open'); // open, closed
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Upgrade or recreate canteen_products
        Schema::dropIfExists('canteen_products');
        Schema::create('canteen_products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('cost_price', 10, 2)->nullable();
            $table->string('food_mark', 20)->default('veg'); // veg, egg, nonveg, na
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->string('hsn_sac', 40)->nullable();
            $table->string('barcode', 60)->nullable();
            $table->string('unit', 30)->default('pc');
            $table->integer('sort')->default(0);
            $table->string('image')->nullable();
            $table->json('allergens')->nullable();
            $table->boolean('track_stock')->default(false);
            $table->integer('min_stock')->default(0);
            $table->unsignedBigInteger('inventory_item_id')->nullable();
            $table->decimal('store_unit_factor', 8, 2)->default(1);
            $table->json('outlet_ids')->nullable();
            $table->boolean('is_sold_out')->default(false);
            $table->boolean('is_available')->default(true);
            // Legacy compatibility
            $table->string('category', 60)->nullable();
            $table->integer('stock_qty')->default(50);
            $table->timestamps();
        });

        // 6. Upgrade or recreate canteen_wallets
        Schema::dropIfExists('canteen_wallets');
        Schema::create('canteen_wallets', function (Blueprint $table) {
            $table->id();
            $table->string('wallet_no', 40)->unique();
            $table->string('holder_type', 30)->default('student'); // student, staff
            $table->unsignedBigInteger('holder_id');
            $table->string('card_uid', 60)->nullable(); // RFID/NFC
            $table->decimal('balance', 10, 2)->default(0);
            $table->decimal('daily_limit', 10, 2)->default(200);
            $table->decimal('parent_daily_limit', 10, 2)->nullable();
            $table->decimal('parent_txn_limit', 10, 2)->nullable();
            $table->string('pin_mode', 30)->default('never'); // never, always, above_limit
            $table->string('pin', 60)->nullable();
            $table->decimal('pin_above_amount', 10, 2)->nullable();
            $table->string('status', 30)->default('active'); // active, frozen, holder_left, closed
            $table->string('frozen_reason')->nullable();
            $table->dateTime('last_used_at')->nullable();
            // Legacy compatibility
            $table->string('user_type', 30)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 120)->nullable();
            $table->timestamps();
        });

        // 7. Orders
        if (!Schema::hasTable('canteen_orders')) {
            Schema::create('canteen_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_no', 40)->unique();
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->unsignedBigInteger('outlet_id');
                $table->unsignedBigInteger('counter_id')->nullable();
                $table->unsignedBigInteger('cashier_id')->nullable();
                $table->unsignedBigInteger('wallet_id')->nullable();
                $table->string('payment_method', 30)->default('wallet'); // wallet, cash, card, split
                $table->decimal('subtotal', 10, 2);
                $table->decimal('discount', 10, 2)->default(0);
                $table->string('discount_reason')->nullable();
                $table->decimal('tax', 10, 2)->default(0);
                $table->decimal('net_total', 10, 2);
                $table->string('status', 30)->default('paid'); // paid, voided, refunded
                $table->string('void_reason')->nullable();
                $table->dateTime('voided_at')->nullable();
                $table->unsignedBigInteger('voided_by')->nullable();
                $table->timestamps();
            });
        }

        // 8. Order Items
        if (!Schema::hasTable('canteen_order_items')) {
            Schema::create('canteen_order_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name', 150);
                $table->decimal('unit_price', 10, 2);
                $table->integer('qty')->default(1);
                $table->decimal('total', 10, 2);
                $table->decimal('cost_price', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        // 9. Recreate or upgrade canteen_transactions
        Schema::dropIfExists('canteen_transactions');
        Schema::create('canteen_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('txn_no', 40)->unique();
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('type', 30)->default('purchase'); // purchase, topup, refund, void, adjustment, forfeit, payout
            $table->string('direction', 20)->default('debit'); // credit, debit
            $table->decimal('amount', 10, 2);
            $table->decimal('balance_before', 10, 2)->default(0);
            $table->decimal('balance_after', 10, 2)->default(0);
            $table->string('method', 30)->default('wallet'); // wallet, cash, online, upi, bank_transfer, desk, manual
            $table->string('description', 255)->nullable();
            $table->string('reference_no', 60)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // 10. Top-ups
        if (!Schema::hasTable('canteen_topups')) {
            Schema::create('canteen_topups', function (Blueprint $table) {
                $table->id();
                $table->string('topup_no', 40)->unique();
                $table->unsignedBigInteger('wallet_id');
                $table->decimal('amount', 10, 2);
                $table->string('method', 30)->default('cash'); // cash, online, upi, card, bank_transfer
                $table->string('status', 30)->default('completed'); // completed, pending, failed, matched, discrepant
                $table->string('gateway_ref', 100)->nullable();
                $table->unsignedBigInteger('cashier_id')->nullable();
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 11. Refunds
        if (!Schema::hasTable('canteen_refunds')) {
            Schema::create('canteen_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('refund_no', 40)->unique();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedBigInteger('wallet_id')->nullable();
                $table->decimal('amount', 10, 2);
                $table->string('refund_to', 30)->default('wallet'); // wallet, cash, bank
                $table->string('reason', 255);
                $table->string('status', 30)->default('settled'); // approved, pending, settled
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamps();
            });
        }

        // 12. Stock levels by outlet
        if (!Schema::hasTable('canteen_stock_levels')) {
            Schema::create('canteen_stock_levels', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('outlet_id');
                $table->decimal('quantity', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        // 13. Stock movements
        if (!Schema::hasTable('canteen_stock_movements')) {
            Schema::create('canteen_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->string('movement_no', 40)->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('from_outlet_id')->nullable();
                $table->unsignedBigInteger('to_outlet_id')->nullable();
                $table->string('type', 30)->default('adjustment'); // purchase, transfer, sale, waste, adjustment
                $table->decimal('qty', 10, 2);
                $table->string('reason', 150)->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->timestamps();
            });
        }

        // 14. Contractor settlements
        if (!Schema::hasTable('canteen_settlements')) {
            Schema::create('canteen_settlements', function (Blueprint $table) {
                $table->id();
                $table->string('settlement_no', 40)->unique();
                $table->unsignedBigInteger('outlet_id');
                $table->date('from_date');
                $table->date('to_date');
                $table->integer('days_count')->default(1);
                $table->decimal('gross_sales', 10, 2)->default(0);
                $table->decimal('net_sales', 10, 2)->default(0);
                $table->decimal('commission_pct', 5, 2)->default(0);
                $table->decimal('commission_amount', 10, 2)->default(0);
                $table->decimal('payable_amount', 10, 2)->default(0);
                $table->string('status', 30)->default('draft'); // draft, finalized, paid
                $table->dateTime('paid_at')->nullable();
                $table->string('payment_reference', 100)->nullable();
                $table->timestamps();
            });
        }

        // 15. Settings
        if (!Schema::hasTable('canteen_settings')) {
            Schema::create('canteen_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 80)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('canteen_settings');
        Schema::dropIfExists('canteen_settlements');
        Schema::dropIfExists('canteen_stock_movements');
        Schema::dropIfExists('canteen_stock_levels');
        Schema::dropIfExists('canteen_refunds');
        Schema::dropIfExists('canteen_topups');
        Schema::dropIfExists('canteen_transactions');
        Schema::dropIfExists('canteen_order_items');
        Schema::dropIfExists('canteen_orders');
        Schema::dropIfExists('canteen_wallets');
        Schema::dropIfExists('canteen_products');
        Schema::dropIfExists('canteen_shifts');
        Schema::dropIfExists('canteen_counters');
        Schema::dropIfExists('canteen_outlets');
        Schema::dropIfExists('canteen_categories');
    }
};

