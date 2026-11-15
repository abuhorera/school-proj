<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FEES_UPGRADE_PLAN U1 — fee structure that matches how schools price.
 *
 * - fee_heads: reusable heads (Tuition, Transport, …) shared by all groups
 * - fee_types.fee_head_id: each head-inside-a-group points at its reusable head
 * - fee_groups.session_id: a fee structure belongs to an academic session
 * - unique (student_id, fee_master_id): one fee item per student per price
 * - fee_amount_revisions: log of price changes applied to assigned students
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_heads')) {
            Schema::create('fee_heads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->default(1);
                $table->string('name', 120);
                $table->string('code', 30)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['school_id', 'name']);
            });
        }

        if (!Schema::hasColumn('fee_types', 'fee_head_id')) {
            Schema::table('fee_types', fn (Blueprint $t) => $t->unsignedBigInteger('fee_head_id')->nullable()->index());
        }
        if (!Schema::hasColumn('fee_groups', 'session_id')) {
            Schema::table('fee_groups', fn (Blueprint $t) => $t->unsignedBigInteger('session_id')->nullable()->index());
        }

        if (!Schema::hasTable('fee_amount_revisions')) {
            Schema::create('fee_amount_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fee_master_id')->index();
                $table->decimal('old_amount', 10, 2);
                $table->decimal('new_amount', 10, 2);
                $table->string('reason', 255);
                $table->unsignedInteger('applied_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        $this->backfill();

        // Safe: the probe found no duplicate (student, master) pairs; the migration
        // fails loudly rather than deleting data if some appear.
        $hasIndex = DB::getDriverName() === 'sqlite'
            && collect(DB::select("PRAGMA index_list('student_fee_allocations')"))->pluck('name')->contains('sfa_student_master_unique');
        if (!$hasIndex) {
            Schema::table('student_fee_allocations', function (Blueprint $t) {
                $t->unique(['student_id', 'fee_master_id'], 'sfa_student_master_unique');
            });
        }
    }

    private function backfill(): void
    {
        $now = now();

        // One reusable head per distinct (trimmed, case-insensitive) fee type name.
        $types = DB::table('fee_types')->whereNull('fee_head_id')->get(['id', 'name', 'code', 'fee_group_id']);
        $schoolOf = DB::table('fee_groups')->pluck('school_id', 'id');
        foreach ($types as $type) {
            $name = trim((string) $type->name) ?: 'Fee';
            $school = (int) ($schoolOf[$type->fee_group_id] ?? 1);
            $head = DB::table('fee_heads')->where('school_id', $school)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
            $headId = $head?->id ?? DB::table('fee_heads')->insertGetId([
                'school_id' => $school, 'name' => $name, 'code' => null, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('fee_types')->where('id', $type->id)->update(['fee_head_id' => $headId]);
        }

        // A group's session = the session of its prices (or the current session).
        $current = DB::table('academic_sessions')->where('is_current', true)->orderBy('id')->value('id')
            ?? DB::table('academic_sessions')->orderByDesc('id')->value('id');
        foreach (DB::table('fee_groups')->whereNull('session_id')->pluck('id') as $groupId) {
            $session = DB::table('fee_masters')
                ->join('fee_types', 'fee_types.id', '=', 'fee_masters.fee_type_id')
                ->where('fee_types.fee_group_id', $groupId)
                ->min('fee_masters.session_id');
            DB::table('fee_groups')->where('id', $groupId)->update(['session_id' => $session ?? $current]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_amount_revisions');
        Schema::table('student_fee_allocations', fn (Blueprint $t) => $t->dropUnique('sfa_student_master_unique'));
        Schema::dropIfExists('fee_heads');
        if (DB::getDriverName() === 'sqlite') {
            return; // bundled SQLite cannot DROP COLUMN; leftover columns are harmless
        }
        Schema::table('fee_types', fn (Blueprint $t) => $t->dropColumn('fee_head_id'));
        Schema::table('fee_groups', fn (Blueprint $t) => $t->dropColumn('session_id'));
    }
};
