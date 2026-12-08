<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('certificate_templates')) {
            Schema::table('certificate_templates', function (Blueprint $table) {
                if (!Schema::hasColumn('certificate_templates', 'school_id')) {
                    $table->unsignedBigInteger('school_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('certificate_templates', 'target_type')) {
                    $table->string('target_type', 20)->default('student')->after('certificate_type');
                }
                if (!Schema::hasColumn('certificate_templates', 'category')) {
                    $table->string('category', 40)->default('custom')->after('target_type');
                }
                if (!Schema::hasColumn('certificate_templates', 'page_size')) {
                    $table->string('page_size', 20)->default('A4')->after('layout');
                }
                if (!Schema::hasColumn('certificate_templates', 'accent_color')) {
                    $table->string('accent_color', 20)->default('#1e3a8a')->after('page_size');
                }
                if (!Schema::hasColumn('certificate_templates', 'border_style')) {
                    $table->string('border_style', 30)->default('classic')->after('accent_color');
                }
                if (!Schema::hasColumn('certificate_templates', 'signatory_left_label')) {
                    $table->string('signatory_left_label')->nullable()->after('footer_text');
                }
                if (!Schema::hasColumn('certificate_templates', 'signatory_right_label')) {
                    $table->string('signatory_right_label')->nullable()->after('signatory_left_label');
                }
                if (!Schema::hasColumn('certificate_templates', 'background_image')) {
                    $table->string('background_image')->nullable()->after('signatory_right_label');
                }
                if (!Schema::hasColumn('certificate_templates', 'signature_image')) {
                    $table->string('signature_image')->nullable()->after('background_image');
                }
                if (!Schema::hasColumn('certificate_templates', 'seal_image')) {
                    $table->string('seal_image')->nullable()->after('signature_image');
                }
                if (!Schema::hasColumn('certificate_templates', 'is_default')) {
                    $table->boolean('is_default')->default(false)->after('seal_image');
                }
                if (!Schema::hasColumn('certificate_templates', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('is_default');
                }
            });

            $defaultSchoolId = DB::table('schools')->orderBy('id')->value('id') ?? 1;
            DB::table('certificate_templates')
                ->whereNull('school_id')
                ->update(['school_id' => $defaultSchoolId]);
        }

        if (!Schema::hasTable('issued_certificates')) {
            Schema::create('issued_certificates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('template_id')->nullable()->index();
                $table->string('certificate_no')->unique();
                $table->string('verification_code', 64)->unique();
                $table->string('recipient_type', 20)->default('student');
                $table->unsignedBigInteger('recipient_id')->index();
                $table->unsignedBigInteger('academic_session_id')->nullable();
                $table->string('certificate_type');
                $table->string('title');
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->date('issue_date');
                $table->timestamp('issued_at')->nullable();
                $table->json('extra_data')->nullable();
                $table->json('rendered_snapshot')->nullable();
                $table->string('status', 20)->default('issued');
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by')->nullable();
                $table->text('revoked_reason')->nullable();
                $table->unsignedInteger('print_count')->default(1);
                $table->timestamps();

                $table->index(['school_id', 'recipient_type', 'recipient_id'], 'issued_cert_recipient_idx');
            });
        }

        if (!Schema::hasTable('certificate_requests')) {
            Schema::create('certificate_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('requested_by_user_id')->nullable();
                $table->string('certificate_type');
                $table->unsignedBigInteger('template_id')->nullable();
                $table->text('purpose');
                $table->string('status', 20)->default('pending');
                $table->text('admin_remarks')->nullable();
                $table->unsignedBigInteger('issued_certificate_id')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_requests');
        Schema::dropIfExists('issued_certificates');
    }
};
