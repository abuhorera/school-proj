<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fee ledger (FEES_UPGRADE_PLAN V2): an append-only record of every change to the money
 * on a student's fee item. Each row holds the CHANGE (delta) to the six stored amounts,
 * so the sum of a fee item's rows must equal what is stored on the item.
 *
 * History before this migration was not recorded at item level, so each existing item
 * starts with one "opening balance" row equal to what it holds today.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_ledger_entries')) {
            Schema::create('fee_ledger_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('allocation_id')->index(); // no FK: history outlives a removed item
                $table->unsignedBigInteger('student_id')->index();
                $table->string('entry_type', 30);
                $table->unsignedBigInteger('fee_payment_id')->nullable()->index();
                $table->string('reference', 100)->nullable();
                $table->string('note', 500)->nullable();
                $table->decimal('delta_final', 12, 2)->default(0);          // fee payable (after concession)
                $table->decimal('delta_paid', 12, 2)->default(0);           // fee paid
                $table->decimal('delta_discount', 12, 2)->default(0);       // concession given
                $table->decimal('delta_fine_assessed', 12, 2)->default(0);  // late fine charged
                $table->decimal('delta_fine_paid', 12, 2)->default(0);
                $table->decimal('delta_fine_waived', 12, 2)->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('created_at');
                $table->index(['student_id', 'created_at']);
            });
        }

        $now = now();
        DB::table('student_fee_allocations')->orderBy('id')->chunkById(500, function ($rows) use ($now) {
            $insert = [];
            foreach ($rows as $a) {
                if (DB::table('fee_ledger_entries')->where('allocation_id', $a->id)->exists()) {
                    continue; // re-run safe
                }
                $insert[] = [
                    'allocation_id' => $a->id, 'student_id' => $a->student_id, 'entry_type' => 'opening',
                    'note' => 'Balance when the ledger started', 'created_at' => $now,
                    'delta_final' => $a->final_amount, 'delta_paid' => $a->paid_amount, 'delta_discount' => $a->discount_amount,
                    'delta_fine_assessed' => $a->fine_assessed ?? 0, 'delta_fine_paid' => $a->fine_paid ?? 0, 'delta_fine_waived' => $a->fine_waived ?? 0,
                ];
            }
            if ($insert) {
                DB::table('fee_ledger_entries')->insert($insert);
            }
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_ledger_entries');
    }
};
