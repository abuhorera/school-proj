<?php

use App\Services\ReferenceDataDeduplicator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Collapses the class↔subject mapping, and stops it filling up again.
 *
 * Follow-up to add_reference_data_unique_indexes. Collapsing the duplicate `subjects` rows
 * left this table saying the same thing several times over: 206 rows describing 59 distinct
 * (class, subject, section) triples, because every mapping that pointed at one of the 56
 * duplicate copies of a subject was repointed at the one that was kept. Nothing was
 * orphaned, but a class would list the same subject several times.
 *
 * The index uses COALESCE(section_id, 0) because 24 rows have no section, and SQLite treats
 * NULLs as distinct — a plain unique index over the three columns would let
 * (class, subject, NULL) be inserted again and again.
 */
return new class extends Migration
{
    private const INDEX = 'class_subjects_class_subject_section_unique';

    public function up(): void
    {
        if (!Schema::hasTable('class_subjects')) {
            return;
        }

        app(ReferenceDataDeduplicator::class)->run();

        if (DB::getDriverName() !== 'sqlite' || $this->hasIndex()) {
            return;
        }

        $remaining = DB::table('class_subjects')->count()
            - DB::table(DB::raw('(SELECT DISTINCT class_id, subject_id, COALESCE(section_id, 0) AS s FROM class_subjects) as d'))->count();

        if ($remaining > 0) {
            echo "  ! class_subjects still has {$remaining} duplicate mapping(s); " . self::INDEX . " was not added.\n";

            return;
        }

        DB::statement('CREATE UNIQUE INDEX ' . self::INDEX . '
                       ON class_subjects (class_id, subject_id, COALESCE(section_id, 0))');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS ' . self::INDEX);
        }
    }

    private function hasIndex(): bool
    {
        return collect(DB::select("PRAGMA index_list('class_subjects')"))
            ->pluck('name')->contains(self::INDEX);
    }
};
