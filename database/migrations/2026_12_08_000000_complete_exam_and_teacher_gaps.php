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
                if (!Schema::hasColumn('schools', 'principal_signature_path')) {
                    $table->string('principal_signature_path', 255)->nullable()->after('website');
                }
                if (!Schema::hasColumn('schools', 'school_stamp_path')) {
                    $table->string('school_stamp_path', 255)->nullable()->after('principal_signature_path');
                }
            });
        }

        if (Schema::hasTable('exams') && !Schema::hasColumn('exams', 'is_locked')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->boolean('is_locked')->default(false)->after('is_published');
            });
        }

        if (Schema::hasTable('exam_schedules') && !Schema::hasColumn('exam_schedules', 'exam_center')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                $table->string('exam_center', 191)->nullable()->after('room_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exam_schedules') && Schema::hasColumn('exam_schedules', 'exam_center')) {
            Schema::table('exam_schedules', fn (Blueprint $table) => $table->dropColumn('exam_center'));
        }
        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'is_locked')) {
            Schema::table('exams', fn (Blueprint $table) => $table->dropColumn('is_locked'));
        }
        if (Schema::hasTable('schools')) {
            $cols = array_filter(['principal_signature_path', 'school_stamp_path'], fn ($c) => Schema::hasColumn('schools', $c));
            if ($cols) {
                Schema::table('schools', fn (Blueprint $table) => $table->dropColumn($cols));
            }
        }
    }
};
