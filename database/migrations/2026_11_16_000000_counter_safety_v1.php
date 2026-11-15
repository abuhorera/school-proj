<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Counter safety (FEES_UPGRADE_PLAN V1):
 *  - one school receipt number can only be used once (database-enforced)
 *  - a payment form submitted twice records one receipt (idempotency key)
 *  - bank transfers get their own cashier-shift column (they were counted as UPI)
 *  - shifts remember who closed them and whether a supervisor force-closed them
 *  - a void on an already-closed shift is recorded as a correction on the shift
 *    that handled the refund
 */
return new class extends Migration
{
    public function up()
    {
        // Existing duplicate book numbers: keep the oldest, tag the later ones so the index can be built.
        $dupes = DB::table('fee_payments')->whereNotNull('manual_receipt_no')
            ->select('manual_receipt_no')->groupBy('manual_receipt_no')->havingRaw('COUNT(*) > 1')->pluck('manual_receipt_no');
        foreach ($dupes as $no) {
            $ids = DB::table('fee_payments')->where('manual_receipt_no', $no)->orderBy('id')->pluck('id')->slice(1);
            foreach ($ids as $id) {
                DB::table('fee_payments')->where('id', $id)->update(['manual_receipt_no' => substr($no, 0, 38) . '-DUP' . $id]);
            }
        }

        Schema::table('fee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_payments', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable();
            }
        });
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->unique('manual_receipt_no', 'fee_payments_manual_receipt_no_unique');
            $table->unique('idempotency_key', 'fee_payments_idempotency_key_unique');
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('cashier_shifts', 'expected_bank')) {
                $table->decimal('expected_bank', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('cashier_shifts', 'closed_by')) {
                $table->unsignedBigInteger('closed_by')->nullable();
            }
            if (!Schema::hasColumn('cashier_shifts', 'force_closed')) {
                $table->boolean('force_closed')->default(false);
            }
        });

        if (!Schema::hasTable('fee_shift_adjustments')) {
            Schema::create('fee_shift_adjustments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fee_payment_id')->index();
                $table->unsignedBigInteger('original_shift_id')->index();   // closed shift the receipt was taken on
                $table->unsignedBigInteger('applied_shift_id')->nullable()->index(); // open shift of whoever voided it
                foreach (['expected_cash', 'expected_upi', 'expected_card', 'expected_bank', 'expected_cheque', 'expected_other'] as $col) {
                    $table->decimal($col, 10, 2)->default(0);
                }
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_shift_adjustments');

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropUnique('fee_payments_manual_receipt_no_unique');
            $table->dropUnique('fee_payments_idempotency_key_unique');
        });

        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }

        Schema::table('fee_payments', fn (Blueprint $t) => $t->dropColumn('idempotency_key'));
        Schema::table('cashier_shifts', fn (Blueprint $t) => $t->dropColumn(['expected_bank', 'closed_by', 'force_closed']));
    }
};
