<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('teacher_daily_reports')) {
            Schema::create('teacher_daily_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('session_id')->nullable()->index();
                $table->unsignedBigInteger('staff_id')->index();
                $table->date('report_date')->index();
                $table->string('status', 20)->default('draft'); // draft, submitted, approved, returned
                $table->unsignedSmallInteger('periods_scheduled')->default(0);
                $table->unsignedSmallInteger('periods_taught')->default(0);
                $table->text('day_summary')->nullable();
                $table->text('discipline_or_issue_notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('reviewer_remarks')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'staff_id', 'report_date'], 'tdr_school_staff_date_unique');
            });
        }

        if (!Schema::hasTable('teacher_daily_report_entries')) {
            Schema::create('teacher_daily_report_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_daily_report_id')
                    ->constrained('teacher_daily_reports')
                    ->onDelete('cascade');
                $table->unsignedBigInteger('timetable_id')->nullable();
                $table->unsignedBigInteger('time_slot_id')->nullable();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('section_id')->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->unsignedBigInteger('lesson_plan_topic_id')->nullable();
                $table->string('period_label', 120);
                $table->string('period_status', 30)->default('taught'); // taught, substitution, revision, test_conducted, cancelled
                $table->string('topic_taught', 255)->nullable();
                $table->string('teaching_method', 80)->nullable();
                $table->text('classwork_summary')->nullable();
                $table->text('homework_assigned')->nullable();
                $table->unsignedSmallInteger('students_present')->nullable();
                $table->unsignedSmallInteger('students_total')->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_daily_report_entries');
        Schema::dropIfExists('teacher_daily_reports');
    }
};
