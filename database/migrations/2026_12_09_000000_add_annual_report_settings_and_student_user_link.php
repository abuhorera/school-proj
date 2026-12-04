<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (!Schema::hasColumn('schools', 'report_term1_weightage')) {
                    $table->decimal('report_term1_weightage', 5, 2)->default(50);
                }
                if (!Schema::hasColumn('schools', 'report_term2_weightage')) {
                    $table->decimal('report_term2_weightage', 5, 2)->default(50);
                }
            });
        }

        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (!Schema::hasColumn('students', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (Schema::hasColumn('schools', 'report_term2_weightage')) {
                    $table->dropColumn('report_term2_weightage');
                }
                if (Schema::hasColumn('schools', 'report_term1_weightage')) {
                    $table->dropColumn('report_term1_weightage');
                }
            });
        }

        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (Schema::hasColumn('students', 'user_id')) {
                    $table->dropIndex(['user_id']);
                    $table->dropColumn('user_id');
                }
            });
        }
    }
};
