<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stops the database itself inventing a child's attendance and conduct.
 *
 * `student_exam_remarks` was created with `attendance_percentage DEFAULT '92.5'` and
 * `conduct DEFAULT 'Exemplary'`. Any row inserted without those columns silently acquired
 * them, and the report card printed both as though a teacher had recorded them.
 *
 * The controller and the form were the other two layers doing this and are fixed; this is
 * the last one. SQLite cannot drop a column default in place, so the table is rebuilt —
 * the standard Laravel/SQLite approach, with the data copied across.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_exam_remarks')) {
            return;
        }

        // Rows that still hold exactly the invented defaults were never actually recorded
        // by anyone — nobody types 92.5 — so they are cleared rather than left to look real.
        DB::table('student_exam_remarks')->where('attendance_percentage', 92.5)->update(['attendance_percentage' => null]);

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE student_exam_remarks ALTER COLUMN attendance_percentage DROP DEFAULT');
            DB::statement('ALTER TABLE student_exam_remarks ALTER COLUMN conduct DROP DEFAULT');

            return;
        }

        $rows = DB::table('student_exam_remarks')->get();

        Schema::rename('student_exam_remarks', 'student_exam_remarks_old');

        Schema::create('student_exam_remarks', function ($table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->default(1);
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('exam_id');
            $table->text('class_teacher_remarks')->nullable();
            $table->text('principal_remarks')->nullable();
            // No defaults: an unrecorded figure stays unrecorded.
            $table->decimal('attendance_percentage', 5, 2)->nullable();
            $table->string('conduct')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'student_id', 'exam_id'], 'ser_school_student_exam_unique');
        });

        foreach ($rows->chunk(200) as $chunk) {
            DB::table('student_exam_remarks')->insert(
                $chunk->map(fn ($r) => (array) $r)->all()
            );
        }

        Schema::dropIfExists('student_exam_remarks_old');
    }

    public function down(): void
    {
        // The defaults were the bug; they are not restored.
    }
};
