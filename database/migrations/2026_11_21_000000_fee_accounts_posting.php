<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fee receipts post to Accounts (FEES_UPGRADE_PLAN U5).
 *
 * From now on every fee receipt creates its own Accounts income (one per payment mode of
 * a split). Receipts made before this migration are NOT posted: Accounts balances were
 * kept by hand until now and would be counted twice. They are marked "legacy" and the
 * Accounts reports keep adding them on top, so no total drops.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('incomes', function (Blueprint $table) {
            if (!Schema::hasColumn('incomes', 'source_type')) $table->string('source_type', 30)->nullable();
            if (!Schema::hasColumn('incomes', 'source_id')) $table->unsignedBigInteger('source_id')->nullable();
            if (!Schema::hasColumn('incomes', 'source_part')) $table->string('source_part', 30)->nullable();
        });
        Schema::table('incomes', function (Blueprint $table) {
            $table->unique(['source_type', 'source_id', 'source_part'], 'incomes_source_unique');
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_payments', 'accounts_posted_at')) $table->dateTime('accounts_posted_at')->nullable();
            if (!Schema::hasColumn('fee_payments', 'accounts_legacy')) $table->boolean('accounts_legacy')->default(false);
        });
        DB::table('fee_payments')->whereNull('accounts_posted_at')->update(['accounts_legacy' => true]);

        if (!Schema::hasTable('fee_bank_deposits')) {
            Schema::create('fee_bank_deposits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bank_account_id')->index();
                $table->unsignedBigInteger('cashier_shift_id')->nullable()->index();
                $table->decimal('amount', 12, 2);
                $table->date('deposit_date');
                $table->string('reference', 100)->nullable();
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('deposited_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_bank_deposits');
        Schema::table('incomes', fn (Blueprint $t) => $t->dropUnique('incomes_source_unique'));

        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('incomes', fn (Blueprint $t) => $t->dropColumn(['source_type', 'source_id', 'source_part']));
        Schema::table('fee_payments', fn (Blueprint $t) => $t->dropColumn(['accounts_posted_at', 'accounts_legacy']));
    }
};
