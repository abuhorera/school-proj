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
        // 1. Lab Profiles
        if (!Schema::hasTable('lab_profiles')) {
            Schema::create('lab_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('name', 120);
                $table->string('code', 50)->nullable();
                $table->string('lab_kind', 50)->default('science'); // physics, chemistry, biology, science, computer, language, maths, geography, atl, home_science, other
                $table->unsignedBigInteger('incharge_staff_id')->nullable();
                $table->unsignedBigInteger('assistant_staff_id')->nullable();
                $table->json('subject_ids')->nullable();
                $table->integer('stations_count')->default(20);
                $table->integer('seats_count')->default(30);
                $table->string('floor', 50)->default('Floor 1');
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->text('safety_rules')->nullable();
                $table->timestamps();
            });
        }

        // 2. Lab Batches
        if (!Schema::hasTable('lab_batches')) {
            Schema::create('lab_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lab_id');
                $table->unsignedBigInteger('section_id');
                $table->string('name', 80); // e.g. Batch A, Batch B
                $table->unsignedBigInteger('academic_session_id')->nullable();
                $table->timestamps();
            });
        }

        // 3. Lab Batch Students
        if (!Schema::hasTable('lab_batch_students')) {
            Schema::create('lab_batch_students', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lab_id');
                $table->unsignedBigInteger('section_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('lab_batch_id')->nullable();
                $table->string('station_no', 50)->nullable();
                $table->timestamps();
            });
        }

        // 4. Lab Items (Equipment & Consumables)
        if (!Schema::hasTable('lab_items')) {
            Schema::create('lab_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lab_id');
                $table->unsignedBigInteger('asset_id')->nullable();
                $table->unsignedBigInteger('inventory_item_id')->nullable();
                $table->string('name', 150);
                $table->string('item_type', 40)->default('equipment'); // equipment, consumable
                $table->string('station_no', 80)->nullable();
                $table->string('condition', 50)->default('Good');
                $table->string('status', 50)->default('In Use');
                $table->integer('qty')->default(1);
                $table->integer('stock_in_store')->default(0);
                $table->integer('out_now_qty')->default(0);
                $table->string('unit', 30)->default('pcs');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Recreate or upgrade lab_sessions
        Schema::dropIfExists('lab_sessions');
        Schema::create('lab_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lab_id');
            $table->date('session_date');
            $table->string('start_time', 20)->nullable();
            $table->string('end_time', 20)->nullable();
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('lab_batch_id')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('experiment', 255);
            $table->integer('present_count')->default(0);
            $table->text('notes')->nullable();
            // Legacy compatibility fields
            $table->string('class_name', 100)->nullable();
            $table->string('subject_name', 100)->nullable();
            $table->string('topic', 255)->nullable();
            $table->string('batch_name', 100)->nullable();
            $table->timestamps();
        });

        // 6. Recreate or upgrade lab_incidents
        Schema::dropIfExists('lab_incidents');
        Schema::create('lab_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_no', 40)->unique();
            $table->unsignedBigInteger('lab_id');
            $table->dateTime('occurred_at');
            $table->string('severity', 30)->default('minor'); // minor, moderate, serious
            $table->string('type', 40)->default('other'); // injury, spill, fire, gas, electrical, breakage, near_miss, other
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->text('people_involved')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('status', 30)->default('open'); // open, closed
            $table->dateTime('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->text('closing_note')->nullable();
            $table->timestamps();
        });

        // 7. Lab Issues (Issue Desk slips)
        if (!Schema::hasTable('lab_issues')) {
            Schema::create('lab_issues', function (Blueprint $table) {
                $table->id();
                $table->string('slip_no', 40);
                $table->unsignedBigInteger('lab_id');
                $table->unsignedBigInteger('lab_item_id');
                $table->string('to_type', 30)->default('student'); // student, staff, section, batch
                $table->unsignedBigInteger('student_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->unsignedBigInteger('lab_batch_id')->nullable();
                $table->unsignedBigInteger('lab_session_id')->nullable();
                $table->integer('qty_issued')->default(1);
                $table->integer('qty_returned')->default(0);
                $table->integer('qty_consumed')->default(0);
                $table->integer('qty_damaged')->default(0);
                $table->integer('qty_lost')->default(0);
                $table->date('issued_at');
                $table->date('due_back_on');
                $table->string('status', 30)->default('out'); // out, overdue, settled
                $table->dateTime('settled_at')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('raise_repair')->default(false);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_issues');
        Schema::dropIfExists('lab_incidents');
        Schema::dropIfExists('lab_sessions');
        Schema::dropIfExists('lab_items');
        Schema::dropIfExists('lab_batch_students');
        Schema::dropIfExists('lab_batches');
        Schema::dropIfExists('lab_profiles');
    }
};

