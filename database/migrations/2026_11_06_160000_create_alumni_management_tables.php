<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Alumni Register Table
        if (!Schema::hasTable('alumni')) {
            Schema::create('alumni', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->default(1);
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->string('full_name');
                $table->string('gender', 20)->nullable();
                $table->string('admission_no', 60)->nullable()->index();
                $table->integer('batch_year')->nullable()->index();
                $table->string('batch_label', 60)->nullable();
                $table->string('last_class_name', 100)->nullable();
                $table->string('last_section_name', 100)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('phone', 30)->nullable()->index();
                $table->string('email', 255)->nullable()->index();
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->string('country', 100)->nullable();
                $table->text('address')->nullable();
                $table->string('occupation', 150)->nullable();
                $table->string('organisation', 150)->nullable()->index();
                $table->string('designation', 150)->nullable();
                $table->string('industry', 100)->nullable();
                $table->text('higher_education')->nullable();
                $table->json('social_links')->nullable();
                $table->string('photo', 255)->nullable();
                $table->boolean('consent_contact')->default(true);
                $table->boolean('consent_directory')->default(false);
                $table->boolean('consent_showcase')->default(false);
                $table->text('notes')->nullable();
                $table->string('source', 50)->default('graduated'); // graduated, left, imported, self_registered, manual
                $table->boolean('is_verified')->default(false);
                $table->string('status', 30)->default('active'); // active, archived
                $table->boolean('contact_is_parent')->default(false);
                $table->date('passed_out_at')->nullable();
                $table->date('left_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Alumni Events Table
        Schema::dropIfExists('alumni_events');
        Schema::create('alumni_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->default(1);
            $table->string('title', 200);
            $table->string('type', 50)->default('meet'); // meet, batch_reunion, match, lecture, other
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('venue', 255)->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('online_url', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('audience_batches', 300)->nullable(); // e.g. "2026, 2027" or empty for all
            $table->integer('capacity')->nullable();
            $table->date('rsvp_deadline')->nullable();
            $table->integer('max_guests')->default(2);
            $table->boolean('allow_guests')->default(true);
            $table->string('contribution_note', 255)->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->boolean('show_on_website')->default(true);
            $table->string('status', 30)->default('draft'); // draft, published, completed, cancelled
            $table->string('public_token', 64)->unique();
            $table->timestamps();
        });

        // 3. Alumni Event RSVPs Table
        if (!Schema::hasTable('alumni_event_rsvps')) {
            Schema::create('alumni_event_rsvps', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('alumni_event_id')->index();
                $table->unsignedBigInteger('alumnus_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('phone', 30)->nullable();
                $table->string('email', 255)->nullable();
                $table->integer('batch_year')->nullable();
                $table->string('response', 30)->default('going'); // going, maybe, declined, waitlisted, walk_in
                $table->integer('guests')->default(0);
                $table->string('note', 500)->nullable();
                $table->string('pass_code', 20)->nullable()->unique();
                $table->dateTime('checked_in_at')->nullable();
                $table->string('source', 30)->default('public'); // public, staff, walk_in
                $table->timestamps();
            });
        }

        // 4. Alumni Settings Table
        if (!Schema::hasTable('alumni_settings')) {
            Schema::create('alumni_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->default(1);
                $table->boolean('include_leavers')->default(false);
                $table->dateTime('last_synced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_event_rsvps');
        Schema::dropIfExists('alumni_events');
        Schema::dropIfExists('alumni');
        Schema::dropIfExists('alumni_settings');
    }
};
