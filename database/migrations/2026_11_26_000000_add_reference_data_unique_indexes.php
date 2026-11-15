<?php

use App\Services\ReferenceDataDeduplicator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DUMMY_DATA_CLEANUP_PLAN Phase 1 item 2 — stop duplicate reference data at the database.
 *
 * `classes` and `fee_heads` were the only two reference tables that stayed clean, and they
 * are the only two that already had a unique key. Everything else collected up to 66 copies
 * of the same row, because nothing refused them: not the seeders, which key on natural keys,
 * but the application's own create forms (see the plan, §2.1).
 *
 * The existing duplicates have to go before an index can be added, so this migration runs
 * ReferenceDataDeduplicator first. That service repoints references and refuses to delete a
 * row anything still points at, so no row is orphaned. A key it could not fully clean is
 * skipped with a warning rather than failing the migration, because a half-applied migration
 * is worse than a missing index.
 */
return new class extends Migration
{
    /** index name => [table, columns] */
    private const INDEXES = [
        'academic_sessions_school_name_unique' => ['academic_sessions', ['school_id', 'name']],
        'sections_class_name_unique' => ['sections', ['class_id', 'name']],
        'subjects_school_code_unique' => ['subjects', ['school_id', 'code']],
        'grades_school_name_unique' => ['grades', ['school_id', 'name']],
        'exam_types_school_name_unique' => ['exam_types', ['school_id', 'name']],
        'designations_school_name_unique' => ['designations', ['school_id', 'name']],
        'departments_school_name_unique' => ['departments', ['school_id', 'name']],
        'leave_types_school_name_unique' => ['leave_types', ['school_id', 'name']],
        'student_categories_school_name_unique' => ['student_categories', ['school_id', 'name']],
        'student_houses_school_name_unique' => ['student_houses', ['school_id', 'name']],
        'lead_stages_school_name_unique' => ['lead_stages', ['school_id', 'name']],
        'lead_sources_school_name_unique' => ['lead_sources', ['school_id', 'name']],
        'time_slots_school_name_unique' => ['time_slots', ['school_id', 'name']],
        'bank_accounts_school_account_unique' => ['bank_accounts', ['school_id', 'account_number']],
        'fee_types_group_name_unique' => ['fee_types', ['fee_group_id', 'name']],
        'id_card_templates_title_unique' => ['id_card_templates', ['title']],
    ];

    public function up(): void
    {
        app(ReferenceDataDeduplicator::class)->run();

        foreach (self::INDEXES as $name => [$table, $columns]) {
            if (!Schema::hasTable($table) || $this->hasIndex($table, $name)) {
                continue;
            }
            if (!$this->allColumnsExist($table, $columns)) {
                continue;
            }

            // Anything the deduplicator could not collapse (because a row is still
            // referenced) would make this fail, so check before adding.
            if ($remaining = $this->duplicateCount($table, $columns)) {
                echo "  ! {$table}: {$remaining} duplicate key(s) remain, so {$name} was not added.\n"
                   . "    Run `php artisan data:dedupe-reference` and migrate again.\n";
                continue;
            }

            Schema::table($table, fn (Blueprint $t) => $t->unique($columns, $name));
        }

        // Only one academic session may be current. SQLite supports a partial unique index,
        // which enforces it without blocking the many non-current sessions.
        $this->oneCurrentSession();
    }

    public function down(): void
    {
        foreach (self::INDEXES as $name => [$table, $columns]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropUnique($name));
            }
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS academic_sessions_one_current_unique');
        }
    }

    /**
     * Leaves exactly one session marked current, then forbids a second.
     * Two current sessions made AcademicSession::currentId() hide every fee priced in the
     * other one — 262 of 547 fee items when this was measured.
     */
    private function oneCurrentSession(): void
    {
        if (!Schema::hasTable('academic_sessions')) {
            return;
        }

        foreach (DB::table('academic_sessions')->select('school_id')->distinct()->pluck('school_id') as $schoolId) {
            $current = DB::table('academic_sessions')
                ->where('school_id', $schoolId)->where('is_current', true)
                ->orderBy('id')->pluck('id');

            // Same choice AcademicSession::currentId() already makes: the lowest id wins,
            // so nothing changes about which session the app considers current.
            if ($current->count() > 1) {
                DB::table('academic_sessions')->whereIn('id', $current->slice(1))->update(['is_current' => false]);
            }
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_sessions_one_current_unique
                           ON academic_sessions (school_id) WHERE is_current = 1');
        }
    }

    /**
     * How many rows share a key with an earlier row. SQLite's COUNT(DISTINCT …) takes only
     * one expression, so the distinct count comes from a subquery.
     */
    private function duplicateCount(string $table, array $columns): int
    {
        $cols = implode(', ', $columns);
        $total = DB::table($table)->count();
        $distinct = DB::table(DB::raw("(SELECT DISTINCT {$cols} FROM {$table}) as d"))->count();

        return max(0, $total - $distinct);
    }

    private function allColumnsExist(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    private function hasIndex(string $table, string $name): bool
    {
        if (DB::getDriverName() !== 'sqlite') {
            return false;
        }

        return collect(DB::select('PRAGMA index_list(' . DB::getPdo()->quote($table) . ')'))
            ->pluck('name')->contains($name);
    }
};
