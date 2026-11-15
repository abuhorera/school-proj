<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-up (FEES_UPGRADE_PLAN U4): real due slips that can be reprinted, a queue of
 * payment reminders, and a print counter so reprinted receipts say DUPLICATE.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('fee_due_slips', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_due_slips', 'pay_by')) $table->date('pay_by')->nullable();
            if (!Schema::hasColumn('fee_due_slips', 'breakdown')) $table->text('breakdown')->nullable(); // JSON snapshot of the lines
            if (!Schema::hasColumn('fee_due_slips', 'generated_by')) $table->unsignedBigInteger('generated_by')->nullable();
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_payments', 'print_count')) $table->unsignedInteger('print_count')->default(0);
        });

        if (!Schema::hasTable('fee_reminders')) {
            Schema::create('fee_reminders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('recipient_phone', 20);
                $table->string('channel', 20)->default('whatsapp');
                $table->string('status', 20)->default('queued'); // no provider yet: queued, never "sent"
                $table->decimal('amount_due', 10, 2)->default(0);
                $table->text('message');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_reminders');
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('fee_payments', fn (Blueprint $t) => $t->dropColumn('print_count'));
        Schema::table('fee_due_slips', fn (Blueprint $t) => $t->dropColumn(['pay_by', 'breakdown', 'generated_by']));
    }
};
