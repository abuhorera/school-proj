<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FEES_UPGRADE_PLAN U2 — concessions & fines with control.
 *
 * fee_discounts:  which heads a discount applies to, when it is valid, and
 *                 whether it needs an approver.
 * fee_fine_rules: scope (school / fee group / fee head) and a cap per head.
 * fee_concession_requests: every concession — requested, approved, rejected —
 *                 which is also the concession register.
 */
return new class extends Migration
{
    public function up()
    {
        $add = function (string $table, array $cols) {
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as $name => $define) {
                    if (!Schema::hasColumn($table, $name)) {
                        $define($t);
                    }
                }
            });
        };

        $add('fee_discounts', [
            'applies_to_head_ids' => fn ($t) => $t->json('applies_to_head_ids')->nullable(),
            'valid_from' => fn ($t) => $t->date('valid_from')->nullable(),
            'valid_to' => fn ($t) => $t->date('valid_to')->nullable(),
            'needs_approval' => fn ($t) => $t->boolean('needs_approval')->default(false),
        ]);

        $add('fee_fine_rules', [
            'fee_group_id' => fn ($t) => $t->unsignedBigInteger('fee_group_id')->nullable()->index(),
            'fee_head_id' => fn ($t) => $t->unsignedBigInteger('fee_head_id')->nullable()->index(),
            'max_amount' => fn ($t) => $t->decimal('max_amount', 10, 2)->nullable(),
        ]);

        if (!Schema::hasTable('fee_concession_requests')) {
            Schema::create('fee_concession_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('fee_discount_id');
                $table->json('allocation_ids');
                $table->decimal('amount', 10, 2)->default(0);   // concession worked out when requested / applied
                $table->string('reason', 500)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | cancelled
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->dateTime('decided_at')->nullable();
                $table->string('decision_note', 500)->nullable();
                $table->timestamps();
            });
        }

        // "Staff Ward Concession" (100%) is the kind of discount that should need a second person.
        DB::table('fee_discounts')->where('amount', '>=', 100)->where('type', 'percentage')->update(['needs_approval' => true]);
    }

    public function down()
    {
        Schema::dropIfExists('fee_concession_requests');
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN
        }
        Schema::table('fee_discounts', fn (Blueprint $t) => $t->dropColumn(['applies_to_head_ids', 'valid_from', 'valid_to', 'needs_approval']));
        Schema::table('fee_fine_rules', fn (Blueprint $t) => $t->dropColumn(['fee_group_id', 'fee_head_id', 'max_amount']));
    }
};
