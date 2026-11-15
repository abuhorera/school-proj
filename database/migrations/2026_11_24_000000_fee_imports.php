<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Import Center (FEES_UPGRADE_PLAN U6): CSV files are checked first (dry run, row-level
 * errors), imported all-or-nothing, and can be rolled back while nothing has been built on them.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_imports')) {
            Schema::create('fee_imports', function (Blueprint $table) {
                $table->id();
                $table->string('type', 30);                         // opening_balances, past_receipts
                $table->string('filename', 200);
                $table->string('file_hash', 64)->index();
                $table->string('status', 20)->default('checked');   // checked, imported, rolled_back
                $table->unsignedBigInteger('session_id')->nullable();
                $table->date('due_date')->nullable();
                $table->unsignedInteger('row_count')->default(0);
                $table->unsignedInteger('error_count')->default(0);
                $table->decimal('total_amount', 14, 2)->default(0);
                $table->longText('payload');                         // the uploaded CSV
                $table->longText('report')->nullable();              // JSON: one entry per row
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('imported_by')->nullable();
                $table->dateTime('imported_at')->nullable();
                $table->unsignedBigInteger('rolled_back_by')->nullable();
                $table->dateTime('rolled_back_at')->nullable();
                $table->string('rollback_note', 500)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('fee_import_results')) {
            Schema::create('fee_import_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('import_id')->index();
                $table->unsignedInteger('row_no');
                $table->unsignedBigInteger('student_id')->index();
                $table->string('result_type', 20);                  // allocation, credit_entry, payment
                $table->unsignedBigInteger('result_id');
                $table->decimal('amount', 14, 2);
                $table->dateTime('created_at');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_import_results');
        Schema::dropIfExists('fee_imports');
    }
};
