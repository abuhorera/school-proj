<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('privacy_consents')) {
            Schema::create('privacy_consents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->default(1);
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('guardian_id')->nullable();
                $table->string('purpose_code', 50);
                $table->string('purpose_title');
                $table->text('purpose_description')->nullable();
                $table->boolean('is_mandatory')->default(false);
                $table->string('status', 20)->default('granted'); // granted, withdrawn, declined
                $table->string('consent_version', 10)->default('1.0');
                $table->timestamp('consented_at')->nullable();
                $table->timestamp('withdrawn_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('verification_method', 50)->default('admission_form_verified');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'purpose_code']);
                $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
                $table->index('status');
            });
        }

        if (!Schema::hasTable('privacy_grievances')) {
            Schema::create('privacy_grievances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->default(1);
                $table->string('ticket_no', 30)->unique();
                $table->string('requester_type', 30)->default('parent'); // parent, student, staff, guardian
                $table->string('requester_name');
                $table->string('requester_email')->nullable();
                $table->string('requester_phone')->nullable();
                $table->unsignedBigInteger('student_id')->nullable();
                $table->string('request_type', 40); // data_access, consent_withdrawal, rectification, erasure, breach_report, general_inquiry
                $table->text('details');
                $table->string('status', 20)->default('pending'); // pending, in_review, resolved, rejected
                $table->text('dpo_response')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamp('statutory_deadline')->nullable();
                $table->timestamps();

                $table->foreign('student_id')->references('id')->on('students')->onDelete('set null');
                $table->index('status');
                $table->index('statutory_deadline');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'anonymized_at')) {
                $table->timestamp('anonymized_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('students', 'anonymized_by')) {
                $table->unsignedBigInteger('anonymized_by')->nullable()->after('anonymized_at');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_consents');
        Schema::dropIfExists('privacy_grievances');

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'anonymized_by')) {
                $table->dropColumn('anonymized_by');
            }
            if (Schema::hasColumn('students', 'anonymized_at')) {
                $table->dropColumn('anonymized_at');
            }
        });
    }
};
