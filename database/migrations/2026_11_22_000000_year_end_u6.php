<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Year-end (FEES_UPGRADE_PLAN U6): carry forward unpaid fees into the next session as an
 * "Arrears" fee, lock a closed session against new fee activity, and write off dues that
 * will not be collected (with approval).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('fee_masters', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_masters', 'is_arrears')) $table->boolean('is_arrears')->default(false);
        });

        Schema::table('academic_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('academic_sessions', 'fees_locked_at')) $table->dateTime('fees_locked_at')->nullable();
            if (!Schema::hasColumn('academic_sessions', 'fees_locked_by')) $table->unsignedBigInteger('fees_locked_by')->nullable();
        });

        if (!Schema::hasTable('fee_carry_forwards')) {
            Schema::create('fee_carry_forwards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('from_session_id')->index();
                $table->unsignedBigInteger('to_session_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->decimal('amount', 12, 2);
                $table->unsignedBigInteger('new_allocation_id')->nullable();
                $table->text('source_allocation_ids')->nullable(); // JSON
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['from_session_id', 'to_session_id', 'student_id'], 'fee_carry_forwards_unique');
            });
        }

        if (!Schema::hasTable('fee_writeoffs')) {
            Schema::create('fee_writeoffs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
                $table->string('reason_code', 30);
                $table->text('note')->nullable();
                $table->decimal('amount', 12, 2)->default(0);       // fee written off
                $table->decimal('fine_amount', 12, 2)->default(0);  // late fine waived with it
                $table->text('allocation_ids')->nullable();         // JSON
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->dateTime('decided_at')->nullable();
                $table->text('decision_note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_writeoffs');
        Schema::dropIfExists('fee_carry_forwards');
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('academic_sessions', fn (Blueprint $t) => $t->dropColumn(['fees_locked_at', 'fees_locked_by']));
        Schema::table('fee_masters', fn (Blueprint $t) => $t->dropColumn('is_arrears'));
    }
};
