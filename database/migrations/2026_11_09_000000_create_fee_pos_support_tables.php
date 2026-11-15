<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables used by the fee collection POS (FeeController) that previously existed
 * only in the committed SQLite file. Guarded with hasTable() so databases that
 * already contain them are left untouched.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cashier_shifts')) {
            Schema::create('cashier_shifts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->default(1);
                $table->unsignedBigInteger('user_id');
                $table->string('cashier_name', 100);
                $table->dateTime('opened_at');
                $table->dateTime('closed_at')->nullable();
                $table->decimal('opening_float', 10, 2)->default(0);
                $table->decimal('expected_cash', 10, 2)->default(0);
                $table->decimal('expected_upi', 10, 2)->default(0);
                $table->decimal('expected_card', 10, 2)->default(0);
                $table->decimal('actual_cash', 10, 2)->nullable();
                $table->decimal('variance', 10, 2)->nullable();
                $table->string('status', 20)->default('open');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('fee_payment_splits')) {
            Schema::create('fee_payment_splits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_payment_id')->constrained('fee_payments')->onDelete('cascade');
                $table->string('tender_mode', 50);
                $table->decimal('amount', 10, 2);
                $table->unsignedBigInteger('target_bank_account_id')->nullable();
                $table->string('reference_no', 100)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('fee_receipt_deliveries')) {
            Schema::create('fee_receipt_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_payment_id')->constrained('fee_payments')->onDelete('cascade');
                $table->string('recipient_phone', 20);
                $table->string('channel', 20);
                $table->string('status', 20);
                $table->string('message_id', 100)->nullable();
                $table->dateTime('sent_at');
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_receipt_deliveries');
        Schema::dropIfExists('fee_payment_splits');
        Schema::dropIfExists('cashier_shifts');
    }
};
