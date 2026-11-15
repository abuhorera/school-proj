<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Categories
        if (!Schema::hasTable('course_categories')) {
            Schema::create('course_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->nullable();
                $table->integer('sort')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Courses
        if (!Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->string('slug')->nullable();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('category_name')->nullable();
                $table->string('level')->default('beginner'); // beginner, intermediate, advanced, all_levels
                $table->string('language')->default('English');
                $table->longText('description')->nullable();
                $table->text('what_you_will_learn')->nullable();
                $table->text('prerequisites')->nullable();
                $table->string('cover_image')->nullable();
                $table->string('promo_video_url')->nullable();
                $table->unsignedBigInteger('lead_instructor_id')->nullable();
                $table->string('lead_instructor_name')->nullable();
                $table->text('instructor_ids')->nullable(); // json
                $table->string('pricing_type')->default('free'); // free, paid
                $table->decimal('price', 10, 2)->default(0);
                $table->decimal('compare_at_price', 10, 2)->nullable();
                $table->integer('access_days')->default(0); // 0 = lifetime
                $table->string('status')->default('draft'); // draft, published, archived
                $table->string('audience_type')->default('all'); // all, staff, classes
                $table->text('audience_classes')->nullable(); // json class/section ids
                $table->integer('video_completion_pct')->default(90);
                $table->integer('target_pace_days')->default(30);
                $table->boolean('lock_skip')->default(false);
                $table->boolean('linear_progression')->default(false);
                $table->integer('completion_required_pct')->default(100);
                $table->integer('min_enrolled_days')->default(0);
                $table->boolean('give_certificate')->default(true);
                $table->string('certificate_kind')->default('completion'); // completion, participation
                $table->string('certificate_design')->default('classic'); // classic, modern, kids
                $table->decimal('distinction_score', 5, 2)->default(85.00);
                $table->string('distinction_design')->default('classic');
                $table->boolean('hold_certificates')->default(false);
                $table->decimal('cpd_hours', 5, 2)->default(0);
                $table->dateTime('published_at')->nullable();
                $table->timestamps();
            });
        }

        // 3. Course Sections
        if (!Schema::hasTable('course_sections')) {
            Schema::create('course_sections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id');
                $table->string('title');
                $table->integer('sort')->default(0);
                $table->string('drip_mode')->default('immediate'); // immediate, days, date
                $table->integer('drip_days')->default(0);
                $table->date('drip_date')->nullable();
                $table->timestamps();
            });
        }

        // 4. Course Lessons
        if (!Schema::hasTable('course_lessons')) {
            Schema::create('course_lessons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id');
                $table->unsignedBigInteger('section_id');
                $table->string('title');
                $table->string('type')->default('article'); // video, article, pdf, audio, quiz, assignment, embed, live
                $table->longText('content')->nullable();
                $table->string('video_url')->nullable();
                $table->string('pdf_url')->nullable();
                $table->string('audio_url')->nullable();
                $table->string('embed_url')->nullable();
                $table->string('live_url')->nullable();
                $table->dateTime('live_at')->nullable();
                $table->integer('duration_minutes')->default(5);
                $table->integer('sort')->default(0);
                $table->boolean('is_preview')->default(false);
                $table->boolean('is_required')->default(true);
                $table->integer('pass_score')->default(5);
                $table->integer('max_score')->default(10);
                $table->text('assignment_prompt')->nullable();
                $table->timestamps();
            });
        }

        // 5. Course Quizzes
        if (!Schema::hasTable('course_quizzes')) {
            Schema::create('course_quizzes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lesson_id');
                $table->text('question');
                $table->string('type')->default('single'); // single, multiple, text
                $table->text('options')->nullable(); // json
                $table->string('correct_answer')->nullable();
                $table->text('explanation')->nullable();
                $table->integer('sort')->default(0);
                $table->timestamps();
            });
        }

        // 6. Course Enrolments
        if (!Schema::hasTable('course_enrolments')) {
            Schema::create('course_enrolments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id');
                $table->string('user_type')->default('student'); // student, staff
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('student_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->string('enrolled_how')->default('school'); // self, school, assigned, bought, invite_code
                $table->string('status')->default('not_started'); // not_started, on_track, behind, inactive, at_risk, overdue, completed, expired, paused
                $table->decimal('progress_pct', 5, 2)->default(0);
                $table->integer('completed_lessons_count')->default(0);
                $table->integer('total_lessons_count')->default(0);
                $table->integer('time_spent_seconds')->default(0);
                $table->unsignedBigInteger('last_lesson_id')->nullable();
                $table->dateTime('last_active_at')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('score', 5, 2)->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->dateTime('paused_at')->nullable();
                $table->timestamps();
            });
        }

        // 7. Course Lesson Progress
        if (!Schema::hasTable('course_lesson_progress')) {
            Schema::create('course_lesson_progress', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('enrolment_id');
                $table->unsignedBigInteger('course_id');
                $table->unsignedBigInteger('lesson_id');
                $table->string('user_type')->default('student');
                $table->unsignedBigInteger('user_id');
                $table->boolean('is_completed')->default(false);
                $table->dateTime('completed_at')->nullable();
                $table->decimal('watch_pct', 5, 2)->default(0);
                $table->integer('time_spent_seconds')->default(0);
                $table->decimal('score', 5, 2)->nullable();
                $table->dateTime('submitted_at')->nullable();
                $table->text('submission_text')->nullable();
                $table->string('submission_file')->nullable();
                $table->text('teacher_feedback')->nullable();
                $table->unsignedBigInteger('marked_by')->nullable();
                $table->dateTime('marked_at')->nullable();
                $table->timestamps();
            });
        }

        // 8. Course Certificates
        if (!Schema::hasTable('course_certificates')) {
            Schema::create('course_certificates', function (Blueprint $table) {
                $table->id();
                $table->string('certificate_no')->unique();
                $table->unsignedBigInteger('course_id');
                $table->unsignedBigInteger('enrolment_id')->nullable();
                $table->string('user_type')->default('student');
                $table->unsignedBigInteger('user_id');
                $table->string('learner_name');
                $table->string('learner_subtitle')->nullable();
                $table->string('kind')->default('completion'); // completion, participation, distinction
                $table->string('design')->default('classic'); // classic, modern, kids
                $table->decimal('score', 5, 2)->nullable();
                $table->decimal('cpd_hours', 5, 2)->default(0);
                $table->string('status')->default('issued'); // issued, pending, revoked
                $table->date('issued_at')->nullable();
                $table->text('revoked_reason')->nullable();
                $table->string('verification_token')->nullable()->unique();
                $table->timestamps();
            });
        }

        // 9. Course Orders
        if (!Schema::hasTable('course_orders')) {
            Schema::create('course_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_no')->unique();
                $table->string('receipt_no')->unique();
                $table->unsignedBigInteger('course_id');
                $table->string('user_type')->default('student');
                $table->unsignedBigInteger('user_id');
                $table->string('buyer_name');
                $table->decimal('amount', 10, 2)->default(0);
                $table->unsignedBigInteger('coupon_id')->nullable();
                $table->string('coupon_code')->nullable();
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->string('pay_mode')->default('cash'); // cash, upi, cheque, bank_transfer, online
                $table->string('payment_channel')->default('office'); // office, online
                $table->string('reference_no')->nullable();
                $table->unsignedBigInteger('school_bank_account_id')->nullable();
                $table->string('status')->default('paid'); // paid, refunded, pending
                $table->date('paid_on')->nullable();
                $table->date('refunded_on')->nullable();
                $table->decimal('refund_amount', 10, 2)->default(0);
                $table->text('refund_reason')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 10. Course Coupons
        if (!Schema::hasTable('course_coupons')) {
            Schema::create('course_coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('type')->default('percent'); // percent, fixed
                $table->decimal('value', 10, 2)->default(0);
                $table->text('course_ids')->nullable(); // json
                $table->date('starts_at')->nullable();
                $table->date('ends_at')->nullable();
                $table->integer('max_uses')->default(100);
                $table->integer('per_learner_limit')->default(1);
                $table->integer('times_used')->default(0);
                $table->decimal('min_amount', 10, 2)->default(0);
                $table->text('note')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 11. Course Discussions (Q&A, Announcements, Reviews)
        if (!Schema::hasTable('course_discussions')) {
            Schema::create('course_discussions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id');
                $table->unsignedBigInteger('lesson_id')->nullable();
                $table->string('user_type')->default('student');
                $table->unsignedBigInteger('user_id');
                $table->string('author_name');
                $table->string('type')->default('question'); // question, reply, review, announcement
                $table->string('title')->nullable();
                $table->text('body');
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->integer('rating')->nullable();
                $table->boolean('is_pinned')->default(false);
                $table->boolean('is_hidden')->default(false);
                $table->timestamps();
            });
        }

        // 12. Course Settings
        if (!Schema::hasTable('course_settings')) {
            Schema::create('course_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_settings');
        Schema::dropIfExists('course_discussions');
        Schema::dropIfExists('course_coupons');
        Schema::dropIfExists('course_orders');
        Schema::dropIfExists('course_certificates');
        Schema::dropIfExists('course_lesson_progress');
        Schema::dropIfExists('course_enrolments');
        Schema::dropIfExists('course_quizzes');
        Schema::dropIfExists('course_lessons');
        Schema::dropIfExists('course_sections');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('course_categories');
    }
};

