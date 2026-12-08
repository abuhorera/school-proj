<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_leave_requests')) {
            Schema::create('student_leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained('schools')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
                $table->date('from_date');
                $table->date('to_date');
                $table->string('leave_type', 50)->default('Sick');
                $table->text('reason');
                $table->string('attachment_path')->nullable();
                $table->string('status', 30)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_remarks')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status']);
                $table->index(['school_id', 'status']);
            });
        }

        if (!Schema::hasTable('student_profile_update_requests')) {
            Schema::create('student_profile_update_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained('schools')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
                $table->string('field_group', 50)->default('contact'); // contact, address, medical, other
                $table->json('requested_changes');
                $table->text('reason')->nullable();
                $table->string('status', 30)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_remarks')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profile_update_requests');
        Schema::dropIfExists('student_leave_requests');
    }
};
