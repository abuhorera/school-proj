<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Advance credit and refunds (FEES_UPGRADE_PLAN U6).
 *
 * Money paid beyond the dues is kept as the student's fee credit instead of being refused.
 * Credit is spent on dues (no cash moves) or refunded (cash / bank goes out, with approval).
 * fee_credit_entries is append-only; the balance is the sum of a student's entries.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_credit_entries')) {
            Schema::create('fee_credit_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('entry_type', 30);                    // advance, advance_reversed, applied, applied_reversed, refund
                $table->decimal('amount', 12, 2);                    // + adds credit, − uses it
                $table->unsignedBigInteger('allocation_id')->nullable()->index(); // fee item it was applied to
                $table->unsignedBigInteger('fee_payment_id')->nullable()->index();
                $table->unsignedBigInteger('refund_id')->nullable()->index();
                $table->string('batch', 40)->nullable()->index();   // groups the lines of one "apply credit"
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('created_at');
            });
        }

        if (!Schema::hasTable('fee_refunds')) {
            Schema::create('fee_refunds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
                $table->decimal('amount', 12, 2);
                $table->string('mode', 30);                       // Cash, Bank Transfer, Cheque, QR / UPI
                $table->string('reference', 100)->nullable();
                $table->text('reason');
                $table->unsignedBigInteger('cashier_shift_id')->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->dateTime('decided_at')->nullable();
                $table->text('decision_note')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('fee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_payments', 'advance_amount')) $table->decimal('advance_amount', 12, 2)->default(0);
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'source_type')) $table->string('source_type', 30)->nullable();
            if (!Schema::hasColumn('expenses', 'source_id')) $table->unsignedBigInteger('source_id')->nullable();
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->unique(['source_type', 'source_id'], 'expenses_source_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_credit_entries');
        Schema::table('expenses', fn (Blueprint $t) => $t->dropUnique('expenses_source_unique'));
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('expenses', fn (Blueprint $t) => $t->dropColumn(['source_type', 'source_id']));
        Schema::table('fee_payments', fn (Blueprint $t) => $t->dropColumn('advance_amount'));
    }
};
