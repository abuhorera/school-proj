<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user and per-role module grants, plus reusable presets.
 *
 * config/permissions.php keeps deciding who may touch money (role abilities).
 * These tables decide which MODULES a managed user (a teacher) can open at all,
 * and what they may do inside each one.
 */
return new class extends Migration
{
    public function up()
    {
        // What a single user may do, module by module. A user with at least one
        // row here is "custom": anything without a row is closed to them.
        Schema::create('user_module_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module', 60);
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'module']);
            $table->index('module');
        });

        // The role template: what a managed role gets when the user has no rows
        // of their own. Editing this changes every inheriting teacher at once.
        Schema::create('role_module_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 40);
            $table->string('module', 60);
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();

            $table->unique(['role', 'module']);
        });

        // Named, reusable grant sets ("Class Teacher", "Exam Coordinator").
        Schema::create('permission_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->json('modules');          // { module: [actions] }
            $table->boolean('is_system')->default(false); // shipped in config/modules.php
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // 'inherit' (follow the role template) or 'custom' (own grants).
            $table->string('module_access_mode', 20)->default('inherit')->after('role');
            // Set when an admin last saved this user's access, for the audit trail.
            $table->timestamp('module_access_updated_at')->nullable()->after('module_access_mode');
            // Blocks sign-in without deleting the account.
            $table->boolean('is_active')->default(true)->after('module_access_updated_at');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['module_access_mode', 'module_access_updated_at', 'is_active']);
        });

        Schema::dropIfExists('permission_presets');
        Schema::dropIfExists('role_module_permissions');
        Schema::dropIfExists('user_module_permissions');
    }
};
