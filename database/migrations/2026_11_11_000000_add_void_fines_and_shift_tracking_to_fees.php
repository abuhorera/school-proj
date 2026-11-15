<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 (docs/BUGFIX_PLAN.md):
 * - fee_payments: void instead of delete (B12), link to the cashier shift (B8)
 * - late fines tracked per fee head + per payment line, waivers recorded (B6, B13)
 * - discount link on allocations (B10)
 * - cashier shifts count cheque / other (B8)
 *
 * Receipt deliveries (B13) need no schema change: rows are written with
 * status "queued" and sent_at holding the time they were queued.
 */
return new class extends Migration
{
    public function up()
    {
        $this->addColumns('fee_payments', function (Blueprint $table, callable $missing) {
            if ($missing('status')) $table->string('status', 20)->default('active')->index();
            if ($missing('voided_at')) $table->dateTime('voided_at')->nullable();
            if ($missing('voided_by')) $table->unsignedBigInteger('voided_by')->nullable();
            if ($missing('void_reason')) $table->string('void_reason', 50)->nullable();
            if ($missing('void_note')) $table->text('void_note')->nullable();
            if ($missing('cashier_shift_id')) $table->unsignedBigInteger('cashier_shift_id')->nullable()->index();
        });

        $this->addColumns('fee_payment_items', function (Blueprint $table, callable $missing) {
            if ($missing('fine')) $table->decimal('fine', 10, 2)->default(0);
        });

        $this->addColumns('student_fee_allocations', function (Blueprint $table, callable $missing) {
            if ($missing('fee_discount_id')) $table->unsignedBigInteger('fee_discount_id')->nullable();
            if ($missing('fine_assessed')) $table->decimal('fine_assessed', 10, 2)->default(0);
            if ($missing('fine_paid')) $table->decimal('fine_paid', 10, 2)->default(0);
            if ($missing('fine_waived')) $table->decimal('fine_waived', 10, 2)->default(0);
        });

        $this->addColumns('cashier_shifts', function (Blueprint $table, callable $missing) {
            if ($missing('expected_cheque')) $table->decimal('expected_cheque', 10, 2)->default(0);
            if ($missing('expected_other')) $table->decimal('expected_other', 10, 2)->default(0);
        });

        if (!Schema::hasTable('fee_fine_waivers')) {
            Schema::create('fee_fine_waivers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('allocation_id')->constrained('student_fee_allocations')->onDelete('cascade');
                $table->unsignedBigInteger('fee_payment_id')->nullable()->index(); // waived while collecting
                $table->decimal('amount', 10, 2);
                $table->string('reason', 50);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('voided_at')->nullable();
                $table->timestamps();
            });
        }

        // Normalise discount type case so lookups are predictable.
        if (Schema::hasTable('fee_discounts')) {
            DB::table('fee_discounts')->update(['type' => DB::raw('LOWER(type)')]);
        }
    }

    /** Adds columns only if missing (safe to re-run after a SQLite rollback). */
    private function addColumns(string $table, callable $define): void
    {
        $missing = fn (string $column) => !Schema::hasColumn($table, $column);
        Schema::table($table, function (Blueprint $blueprint) use ($define, $missing) {
            $define($blueprint, $missing);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_fine_waivers');

        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }

        Schema::table('fee_payments', fn (Blueprint $t) => $t->dropColumn(['status', 'voided_at', 'voided_by', 'void_reason', 'void_note', 'cashier_shift_id']));
        Schema::table('fee_payment_items', fn (Blueprint $t) => $t->dropColumn('fine'));
        Schema::table('student_fee_allocations', fn (Blueprint $t) => $t->dropColumn(['fee_discount_id', 'fine_assessed', 'fine_paid', 'fine_waived']));
        Schema::table('cashier_shifts', fn (Blueprint $t) => $t->dropColumn(['expected_cheque', 'expected_other']));
    }
};
