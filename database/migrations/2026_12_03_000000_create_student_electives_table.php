<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which elective each student actually takes.
 *
 * The Assign Electives screen had no table behind it. storeAssignElectives() read the
 * ticked students, looked up the subject's name purely to put it in the flash message,
 * and returned "Assigned 'French' to 12 students successfully" without a single write.
 * Nothing was stored, so the page came back with every box clear and no screen, report or
 * timetable could tell which students took which elective.
 *
 * A choice is per session: electives are picked afresh each year, and the same student may
 * take French in one year and Sanskrit in the next. class_id and section_id record where
 * the choice was made, so the roster can be rebuilt for one section without consulting
 * enrolment history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_electives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->timestamps();

            // One row per student per elective per year: ticking the same student twice is
            // the same choice, not a second one.
            $table->unique(['student_id', 'session_id', 'subject_id'], 'student_session_elective_unique');
            $table->index(['session_id', 'class_id', 'section_id', 'subject_id'], 'elective_roster_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_electives');
    }
};
