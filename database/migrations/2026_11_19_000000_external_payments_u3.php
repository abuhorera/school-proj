<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Online payments and bank challans reconciled (FEES_UPGRADE_PLAN U3).
 *
 * Money that arrives outside the counter (gateway, bank challan) becomes a normal
 * fee receipt through FeeCollectionService. These columns record which receipt it
 * became, what it was meant to pay (items), why posting failed, or that it was
 * settled outside the system.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('online_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('online_payments', 'fee_payment_id')) $table->unsignedBigInteger('fee_payment_id')->nullable()->index();
            if (!Schema::hasColumn('online_payments', 'items')) $table->text('items')->nullable();        // JSON {allocation_id: amount}
            if (!Schema::hasColumn('online_payments', 'post_error')) $table->text('post_error')->nullable();
            if (!Schema::hasColumn('online_payments', 'reconciled_at')) $table->dateTime('reconciled_at')->nullable();
            if (!Schema::hasColumn('online_payments', 'reconciled_by')) $table->unsignedBigInteger('reconciled_by')->nullable();
            if (!Schema::hasColumn('online_payments', 'reconciled_note')) $table->text('reconciled_note')->nullable();
        });

        Schema::table('fee_challans', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_challans', 'fee_payment_id')) $table->unsignedBigInteger('fee_payment_id')->nullable()->index();
            if (!Schema::hasColumn('fee_challans', 'items')) $table->text('items')->nullable();
            if (!Schema::hasColumn('fee_challans', 'post_error')) $table->text('post_error')->nullable();
            if (!Schema::hasColumn('fee_challans', 'bank_reference')) $table->string('bank_reference', 100)->nullable();
            if (!Schema::hasColumn('fee_challans', 'generated_by')) $table->unsignedBigInteger('generated_by')->nullable();
            if (!Schema::hasColumn('fee_challans', 'cancel_reason')) $table->string('cancel_reason', 255)->nullable();
            if (!Schema::hasColumn('fee_challans', 'reconciled_at')) $table->dateTime('reconciled_at')->nullable();
            if (!Schema::hasColumn('fee_challans', 'reconciled_by')) $table->unsignedBigInteger('reconciled_by')->nullable();
            if (!Schema::hasColumn('fee_challans', 'reconciled_note')) $table->text('reconciled_note')->nullable();
        });

        // One gateway payment id can only be recorded once.
        $dupes = DB::table('online_payments')->whereNotNull('transaction_ref')->select('transaction_ref')->groupBy('transaction_ref')->havingRaw('COUNT(*) > 1')->pluck('transaction_ref');
        foreach ($dupes as $ref) {
            foreach (DB::table('online_payments')->where('transaction_ref', $ref)->orderBy('id')->pluck('id')->slice(1) as $id) {
                DB::table('online_payments')->where('id', $id)->update(['transaction_ref' => $ref . '-DUP' . $id]);
            }
        }
        Schema::table('online_payments', function (Blueprint $table) {
            $table->unique('transaction_ref', 'online_payments_transaction_ref_unique');
        });

        if (!Schema::hasTable('gateway_events')) {
            Schema::create('gateway_events', function (Blueprint $table) {
                $table->id();
                $table->string('gateway', 30);
                $table->string('event_id', 100);
                $table->string('event', 60)->nullable();
                $table->boolean('signature_valid')->default(false);
                $table->longText('payload');
                $table->string('result', 255)->nullable();
                $table->timestamps();
                $table->unique(['gateway', 'event_id']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('gateway_events');
        Schema::table('online_payments', fn (Blueprint $t) => $t->dropUnique('online_payments_transaction_ref_unique'));

        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('online_payments', fn (Blueprint $t) => $t->dropColumn(['fee_payment_id', 'items', 'post_error', 'reconciled_at', 'reconciled_by', 'reconciled_note']));
        Schema::table('fee_challans', fn (Blueprint $t) => $t->dropColumn(['fee_payment_id', 'items', 'post_error', 'bank_reference', 'generated_by', 'cancel_reason', 'reconciled_at', 'reconciled_by', 'reconciled_note']));
    }
};
