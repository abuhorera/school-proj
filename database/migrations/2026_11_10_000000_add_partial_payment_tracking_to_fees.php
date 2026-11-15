<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 (docs/BUGFIX_PLAN.md): track how much of each fee head is paid.
 *
 * - student_fee_allocations.paid_amount / needs_review
 * - fee_payment_items: one receipt can cover several fee heads, each with its own amount
 * - fee_payments.manual_receipt_no: the school's own book number, kept apart from invoice_no
 * - fee_receipt_sequences: gap-free, sequential receipt numbers
 * - statuses normalised to unpaid | partial | paid | waived and paid_amount back-filled
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('student_fee_allocations', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fee_allocations', 'paid_amount')) {
                $table->decimal('paid_amount', 10, 2)->default(0)->after('final_amount');
            }
            if (!Schema::hasColumn('student_fee_allocations', 'needs_review')) {
                $table->boolean('needs_review')->default(false)->after('status');
            }
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_payments', 'manual_receipt_no')) {
                $table->string('manual_receipt_no', 50)->nullable()->after('invoice_no');
            }
        });

        if (!Schema::hasTable('fee_payment_items')) {
            Schema::create('fee_payment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_payment_id')->constrained('fee_payments')->onDelete('cascade');
                $table->foreignId('allocation_id')->constrained('student_fee_allocations')->onDelete('cascade');
                $table->decimal('amount', 10, 2);
                $table->timestamps();

                $table->index('allocation_id');
            });
        }

        if (!Schema::hasTable('fee_receipt_sequences')) {
            Schema::create('fee_receipt_sequences', function (Blueprint $table) {
                $table->id();
                $table->string('key', 50)->unique(); // e.g. "YIS-2026"
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();
            });
        }

        $this->backfill();
    }

    private function backfill(): void
    {
        $now = now();

        // 1. Normalise status vocabulary.
        DB::table('student_fee_allocations')
            ->whereNotIn('status', ['unpaid', 'partial', 'paid', 'waived'])
            ->update(['status' => 'unpaid']);

        // 2. Legacy payments linked to one allocation become a payment item.
        if (DB::table('fee_payment_items')->count() === 0) {
            $linked = DB::table('fee_payments')->whereNotNull('allocation_id')->get(['id', 'allocation_id', 'amount_paid']);
            foreach ($linked as $p) {
                DB::table('fee_payment_items')->insert([
                    'fee_payment_id' => $p->id,
                    'allocation_id' => $p->allocation_id,
                    'amount' => $p->amount_paid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 3. paid_amount from the linked payments; status from the numbers.
        $sums = DB::table('fee_payment_items')
            ->select('allocation_id', DB::raw('SUM(amount) as total'))
            ->groupBy('allocation_id')
            ->pluck('total', 'allocation_id');

        DB::table('student_fee_allocations')->orderBy('id')->chunkById(500, function ($rows) use ($sums) {
            foreach ($rows as $a) {
                $final = round((float) $a->final_amount, 2);
                $linkedTotal = round((float) ($sums[$a->id] ?? 0), 2);
                $paid = min($linkedTotal, $final);
                $status = $a->status;
                $review = false;

                if ($a->status === 'paid' && $linkedTotal < $final) {
                    // Marked paid by the old flow without a payment that covers it.
                    // Keep what the UI showed (fully paid) but flag for manual review.
                    $paid = $final;
                    $review = true;
                } elseif ($a->status !== 'waived') {
                    $status = $paid <= 0 ? 'unpaid' : ($paid >= $final ? 'paid' : 'partial');
                }

                if ($linkedTotal > $final) {
                    $review = true; // over-collected
                }

                DB::table('student_fee_allocations')->where('id', $a->id)->update([
                    'final_amount' => $final,
                    'paid_amount' => $paid,
                    'status' => $status,
                    'needs_review' => $review,
                ]);
            }
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_receipt_sequences');
        Schema::dropIfExists('fee_payment_items');

        // The bundled SQLite build has no ALTER TABLE ... DROP COLUMN; the extra
        // columns are harmless there, so only drop them on other drivers.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropColumn('manual_receipt_no');
        });

        Schema::table('student_fee_allocations', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'needs_review']);
        });
    }
};
