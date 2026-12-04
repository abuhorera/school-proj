<?php

use App\Models\CocurricularArea;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrades the Offline Examinations schema for the CBSE Term 1 + Term 2 Progress Report:
 * - schools.website for the report card header
 * - exams.term ('Term 1' / 'Term 2' / null) to pair Half Yearly and Annual exams
 * - exam_schedules component max marks (Periodic 10, Note Book 5, SEA 5, Half Yearly/Annual 80)
 * - exam_marks component scores (periodic_marks, notebook_marks, sea_marks, written_marks)
 * - cocurricular_areas.category ('co_scholastic' | 'discipline') + CBSE 10+10 standard items
 * - student_exam_remarks attendance days (days_present/total_working_days), rank, result_status, result_date
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools') && !Schema::hasColumn('schools', 'website')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->string('website', 191)->nullable()->after('email');
            });
        }

        if (Schema::hasTable('exams') && !Schema::hasColumn('exams', 'term')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('term', 20)->nullable()->after('type');
            });
        }

        if (Schema::hasTable('exam_schedules')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('exam_schedules', 'periodic_max')) {
                    $table->decimal('periodic_max', 5, 2)->nullable()->after('room_no');
                }
                if (!Schema::hasColumn('exam_schedules', 'notebook_max')) {
                    $table->decimal('notebook_max', 5, 2)->nullable()->after('periodic_max');
                }
                if (!Schema::hasColumn('exam_schedules', 'sea_max')) {
                    $table->decimal('sea_max', 5, 2)->nullable()->after('notebook_max');
                }
                if (!Schema::hasColumn('exam_schedules', 'written_max')) {
                    $table->decimal('written_max', 5, 2)->nullable()->after('sea_max');
                }
            });
        }

        if (Schema::hasTable('exam_marks')) {
            Schema::table('exam_marks', function (Blueprint $table) {
                if (!Schema::hasColumn('exam_marks', 'periodic_marks')) {
                    $table->decimal('periodic_marks', 5, 2)->nullable()->after('marks_obtained');
                }
                if (!Schema::hasColumn('exam_marks', 'notebook_marks')) {
                    $table->decimal('notebook_marks', 5, 2)->nullable()->after('periodic_marks');
                }
                if (!Schema::hasColumn('exam_marks', 'sea_marks')) {
                    $table->decimal('sea_marks', 5, 2)->nullable()->after('notebook_marks');
                }
                if (!Schema::hasColumn('exam_marks', 'written_marks')) {
                    $table->decimal('written_marks', 5, 2)->nullable()->after('sea_marks');
                }
            });
        }

        if (Schema::hasTable('cocurricular_areas') && !Schema::hasColumn('cocurricular_areas', 'category')) {
            Schema::table('cocurricular_areas', function (Blueprint $table) {
                $table->string('category', 30)->default('co_scholastic')->after('name');
            });

            // Tag any existing discipline-named area cleanly, and add the standard CBSE
            // 10+10 Co-Scholastic & Discipline items when a school already exists.
            DB::table('cocurricular_areas')
                ->where('name', 'like', '%Discipline%')
                ->update(['category' => 'discipline']);

            if (DB::table('schools')->where('id', 1)->exists()) {
                CocurricularArea::seedCbseStandardAreas(1);
            }
        }

        if (Schema::hasTable('student_exam_remarks')) {
            Schema::table('student_exam_remarks', function (Blueprint $table) {
                if (!Schema::hasColumn('student_exam_remarks', 'days_present')) {
                    $table->unsignedInteger('days_present')->nullable()->after('attendance_percentage');
                }
                if (!Schema::hasColumn('student_exam_remarks', 'total_working_days')) {
                    $table->unsignedInteger('total_working_days')->nullable()->after('days_present');
                }
                if (!Schema::hasColumn('student_exam_remarks', 'rank')) {
                    $table->unsignedInteger('rank')->nullable()->after('total_working_days');
                }
                if (!Schema::hasColumn('student_exam_remarks', 'result_status')) {
                    $table->string('result_status', 50)->nullable()->after('rank');
                }
                if (!Schema::hasColumn('student_exam_remarks', 'result_date')) {
                    $table->date('result_date')->nullable()->after('result_status');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback for added columns where supported.
        if (Schema::hasTable('student_exam_remarks')) {
            $cols = array_filter(
                ['days_present', 'total_working_days', 'rank', 'result_status', 'result_date'],
                fn ($c) => Schema::hasColumn('student_exam_remarks', $c)
            );
            if ($cols) {
                Schema::table('student_exam_remarks', fn (Blueprint $table) => $table->dropColumn($cols));
            }
        }

        if (Schema::hasTable('cocurricular_areas') && Schema::hasColumn('cocurricular_areas', 'category')) {
            Schema::table('cocurricular_areas', fn (Blueprint $table) => $table->dropColumn('category'));
        }

        if (Schema::hasTable('exam_marks')) {
            $cols = array_filter(
                ['periodic_marks', 'notebook_marks', 'sea_marks', 'written_marks'],
                fn ($c) => Schema::hasColumn('exam_marks', $c)
            );
            if ($cols) {
                Schema::table('exam_marks', fn (Blueprint $table) => $table->dropColumn($cols));
            }
        }

        if (Schema::hasTable('exam_schedules')) {
            $cols = array_filter(
                ['periodic_max', 'notebook_max', 'sea_max', 'written_max'],
                fn ($c) => Schema::hasColumn('exam_schedules', $c)
            );
            if ($cols) {
                Schema::table('exam_schedules', fn (Blueprint $table) => $table->dropColumn($cols));
            }
        }

        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'term')) {
            Schema::table('exams', fn (Blueprint $table) => $table->dropColumn('term'));
        }

        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'website')) {
            Schema::table('schools', fn (Blueprint $table) => $table->dropColumn('website'));
        }
    }
};
