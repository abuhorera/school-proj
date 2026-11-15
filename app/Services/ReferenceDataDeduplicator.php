<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Collapses duplicate rows in the school's reference tables.
 *
 * These tables filled up because nothing stopped a duplicate being created — not the
 * seeders (they key on natural keys), but the application's own create forms, driven
 * repeatedly by the smoke-test scripts. See docs/DUMMY_DATA_CLEANUP_PLAN.md §2.1.
 *
 * For each table the rows are grouped by their natural key. The lowest id is kept, every
 * reference to the others is repointed at it, and the duplicates are then deleted.
 *
 * Safety: a duplicate is only deleted once nothing points at it any more. References are
 * found from the database's own declared foreign keys plus EXTRA_REFERENCES below, for the
 * columns this schema never declared (135 of 255 tables have no foreign keys at all). If a
 * row still has a reference after repointing, it is reported as blocked and left alone —
 * this service never orphans a row and never aborts half-done.
 */
class ReferenceDataDeduplicator
{
    /**
     * table => the columns that together identify one real row.
     * Verified against the live schema: none of these columns is nullable.
     */
    public const KEYS = [
        'academic_sessions' => ['school_id', 'name'],
        'sections' => ['class_id', 'name'],
        'subjects' => ['school_id', 'code'],
        'grades' => ['school_id', 'name'],
        'exam_types' => ['school_id', 'name'],
        'designations' => ['school_id', 'name'],
        'departments' => ['school_id', 'name'],
        'leave_types' => ['school_id', 'name'],
        'student_categories' => ['school_id', 'name'],
        'student_houses' => ['school_id', 'name'],
        'lead_stages' => ['school_id', 'name'],
        'lead_sources' => ['school_id', 'name'],
        'time_slots' => ['school_id', 'name'],
        'bank_accounts' => ['school_id', 'account_number'],
        'fee_types' => ['fee_group_id', 'name'],
        'id_card_templates' => ['title'],

        // The class↔subject mapping. It is here because collapsing duplicate `subjects`
        // leaves this table with several rows that now say the same thing: 206 rows
        // describing 59 distinct (class, subject, section) triples. Nothing references a
        // mapping row, so collapsing them is safe.
        'class_subjects' => ['class_id', 'subject_id', 'section_id'],
    ];

    /**
     * Referencing columns the schema does not declare as foreign keys, verified one by one
     * against the models. Columns that merely LOOK like a reference are deliberately absent:
     * `course_lessons.section_id` points at course_sections, `library_books.category_id` and
     * `inventory_items.category_id` at their own category tables, `incomes.source_id` is not
     * a lead source. Repointing those would corrupt unrelated data.
     *
     * @var array<string, list<array{0: string, 1: string}>>  target table => [[table, column]]
     */
    private const EXTRA_REFERENCES = [
        'academic_sessions' => [
            ['fee_groups', 'session_id'], ['fee_imports', 'session_id'], ['online_exams', 'session_id'],
            ['surveys', 'academic_session_id'], ['classroom_assessments', 'academic_session_id'],
            ['hpc_cards', 'academic_session_id'], ['lab_batches', 'academic_session_id'],
        ],
        'sections' => [
            ['class_subjects', 'section_id'],
            ['ptm_meetings', 'section_id'], ['lesson_plans', 'section_id'],
            ['uploaded_marksheets', 'section_id'], ['cbc_assessments', 'section_id'],
            ['online_exams', 'section_id'], ['osm_sessions', 'section_id'],
            ['classroom_assessments', 'section_id'], ['room_temporary_allocations', 'section_id'],
            ['study_classworks', 'section_id'], ['study_homeworks', 'section_id'],
            ['lab_batches', 'section_id'], ['lab_batch_students', 'section_id'],
            ['lab_sessions', 'section_id'], ['lab_issues', 'section_id'],
        ],
        'subjects' => [
            ['cbc_strands', 'subject_id'], ['cbc_assessments', 'subject_id'],
            ['question_topics', 'subject_id'], ['online_questions', 'subject_id'],
            ['online_exams', 'subject_id'], ['osm_sessions', 'subject_id'],
            ['study_syllabuses', 'subject_id'], ['study_materials', 'subject_id'],
            ['study_classworks', 'subject_id'], ['study_homeworks', 'subject_id'],
            ['lab_sessions', 'subject_id'], ['fee_review_marks', 'subject_id'],
        ],
        'exam_types' => [['osm_sessions', 'exam_type_id']],
        'student_categories' => [['students', 'category_id']],
        'student_houses' => [['students', 'house_id']],
        'lead_stages' => [['leads', 'lead_stage_id']],
        'lead_sources' => [['leads', 'lead_source_id']],
        'bank_accounts' => [['fee_bank_deposits', 'bank_account_id']],
        'fee_types' => [['transport_fee_settings', 'fee_type_id']],
    ];

    /**
     * Column names that identify a reference to each target, used only to BLOCK a delete —
     * the safety net for a referencing column nobody has mapped yet. Over-inclusive on
     * purpose: blocking a delete is cheap, orphaning a row is not.
     */
    private const REFERENCE_PATTERNS = [
        'academic_sessions' => ['session_id', 'academic_session_id'],
        'sections' => ['section_id'],
        'subjects' => ['subject_id'],
        'grades' => ['grade_id'],
        'exam_types' => ['exam_type_id'],
        'designations' => ['designation_id'],
        'departments' => ['department_id'],
        'leave_types' => ['leave_type_id'],
        'student_categories' => ['category_id', 'student_category_id'],
        'student_houses' => ['house_id', 'student_house_id'],
        'lead_stages' => ['lead_stage_id', 'stage_id'],
        'lead_sources' => ['lead_source_id', 'source_id'],
        'time_slots' => ['time_slot_id', 'slot_id'],
        'bank_accounts' => ['bank_account_id'],
        'fee_types' => ['fee_type_id'],
        'id_card_templates' => ['id_card_template_id'],
    ];

    /**
     * Columns the patterns above match by name but which point somewhere else entirely,
     * verified against the models. Without these the net would block every delete:
     * `course_lessons.section_id` is a course_sections id, the various `category_id`s
     * belong to each module's own category table, and `incomes.source_id` is not a lead.
     */
    private const NOT_REFERENCES = [
        'course_lessons.section_id',
        'library_books.category_id',
        'inventory_items.category_id',
        'kb_articles.category_id',
        'canteen_products.category_id',
        'courses.category_id',
        'expenses.source_id',
        'incomes.source_id',
    ];

    /**
     * What a run would change, without changing anything.
     *
     * @return array<string, array{groups: int, duplicates: int, examples: list<string>}>
     */
    public function plan(): array
    {
        $out = [];

        foreach (array_keys(self::KEYS) as $table) {
            $groups = $this->duplicateGroups($table);
            if ($groups->isEmpty()) {
                continue;
            }

            $out[$table] = [
                'groups' => $groups->count(),
                'duplicates' => $groups->sum(fn ($g) => count($g['duplicates'])),
                'examples' => $groups->take(3)
                    ->map(fn ($g) => sprintf('%s (keep #%d, drop %d)', $g['label'], $g['keeper'], count($g['duplicates'])))
                    ->values()->all(),
            ];
        }

        return $out;
    }

    /**
     * Repoints references and deletes the duplicates.
     *
     * @return array<string, array{deleted: int, repointed: int, blocked: list<string>}>
     */
    public function run(): array
    {
        $summary = [];

        foreach (array_keys(self::KEYS) as $table) {
            $groups = $this->duplicateGroups($table);
            if ($groups->isEmpty()) {
                continue;
            }

            $deleted = 0;
            $repointed = 0;
            $blocked = [];

            DB::transaction(function () use ($table, $groups, &$deleted, &$repointed, &$blocked) {
                foreach ($groups as $group) {
                    foreach ($group['duplicates'] as $dupId) {
                        $repointed += $this->repoint($table, $dupId, $group['keeper']);

                        if ($holder = $this->stillReferenced($table, $dupId)) {
                            $blocked[] = "{$group['label']} #{$dupId} is still used by {$holder}";
                            continue;
                        }

                        DB::table($table)->where('id', $dupId)->delete();
                        $deleted++;
                    }
                }
            });

            $summary[$table] = ['deleted' => $deleted, 'repointed' => $repointed, 'blocked' => $blocked];
        }

        return $summary;
    }

    /**
     * Groups of rows sharing a natural key, as {label, keeper, duplicates}.
     * The lowest id wins because it is the one the seeders and the real setup created first.
     *
     * @return \Illuminate\Support\Collection<int, array{label: string, keeper: int, duplicates: list<int>}>
     */
    private function duplicateGroups(string $table): \Illuminate\Support\Collection
    {
        if (!Schema::hasTable($table)) {
            return collect();
        }

        $key = self::KEYS[$table];

        return DB::table($table)->select(array_merge(['id'], $key))->orderBy('id')->get()
            ->groupBy(fn ($row) => implode("\0", array_map(fn ($c) => (string) $row->{$c}, $key)))
            ->filter(fn ($rows) => $rows->count() > 1)
            ->map(fn ($rows) => [
                'label' => $table . ' ' . implode(' / ', array_map(fn ($c) => (string) $rows->first()->{$c}, $key)),
                'keeper' => (int) $rows->first()->id,
                'duplicates' => $rows->slice(1)->pluck('id')->map(fn ($i) => (int) $i)->all(),
            ])
            ->values();
    }

    /** Points every known reference at $keeper instead of $dupId. Returns rows changed. */
    private function repoint(string $table, int $dupId, int $keeper): int
    {
        $changed = 0;

        foreach ($this->referencesTo($table) as [$refTable, $refColumn]) {
            $changed += DB::table($refTable)->where($refColumn, $dupId)->update([$refColumn => $keeper]);
        }

        return $changed;
    }

    /**
     * The first thing still pointing at $dupId, as "table.column", or null.
     *
     * This checks the wide net, not just the mapped references, so a referencing column
     * that nobody has mapped yet stops the delete instead of being orphaned by it. The
     * caller reports what blocked, which is how the missing mapping gets noticed.
     */
    private function stillReferenced(string $table, int $dupId): ?string
    {
        foreach ($this->possibleReferencesTo($table) as [$refTable, $refColumn]) {
            if (DB::table($refTable)->where($refColumn, $dupId)->exists()) {
                return "{$refTable}.{$refColumn}";
            }
        }

        return null;
    }

    /**
     * Every column that might reference $table: the mapped ones plus anything whose name
     * matches, minus the verified false positives.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function possibleReferencesTo(string $table): array
    {
        if (isset($this->possible[$table])) {
            return $this->possible[$table];
        }

        $found = [];
        foreach ($this->referencesTo($table) as [$refTable, $refColumn]) {
            $found[$refTable . '.' . $refColumn] = [$refTable, $refColumn];
        }

        foreach ($this->allTables() as $refTable) {
            if ($refTable === $table) {
                continue;
            }

            foreach (self::REFERENCE_PATTERNS[$table] ?? [] as $column) {
                $id = $refTable . '.' . $column;
                if (in_array($id, self::NOT_REFERENCES, true) || isset($found[$id])) {
                    continue;
                }
                if (Schema::hasColumn($refTable, $column)) {
                    $found[$id] = [$refTable, $column];
                }
            }
        }

        return $this->possible[$table] = array_values($found);
    }

    /**
     * Resolved once per table: this walks every table in the schema, which is far too much
     * work to repeat for each of the hundreds of duplicate rows.
     *
     * @var array<string, list<array{0: string, 1: string}>>
     */
    private array $possible = [];

    /** @var list<string>|null */
    private ?array $tables = null;

    /** @return list<string> */
    private function allTables(): array
    {
        if ($this->tables === null) {
            $this->tables = DB::getDriverName() === 'sqlite'
                ? array_map(
                    fn ($r) => $r->name,
                    DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
                )
                : [];
        }

        return $this->tables;
    }

    /**
     * Every (table, column) that references $table: the declared foreign keys this schema
     * does have, plus the verified undeclared ones.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function referencesTo(string $table): array
    {
        $refs = array_merge($this->declaredReferencesTo($table), self::EXTRA_REFERENCES[$table] ?? []);

        $usable = [];
        foreach ($refs as [$refTable, $refColumn]) {
            if (Schema::hasTable($refTable) && Schema::hasColumn($refTable, $refColumn)) {
                $usable[$refTable . '.' . $refColumn] = [$refTable, $refColumn];
            }
        }

        return array_values($usable);
    }

    /**
     * Declared foreign keys pointing at each table, read once. Scanning PRAGMA
     * foreign_key_list over 255 tables is not something to repeat per target.
     *
     * @var array<string, list<array{0: string, 1: string}>>|null
     */
    private ?array $declared = null;

    /** @return list<array{0: string, 1: string}> */
    private function declaredReferencesTo(string $table): array
    {
        if ($this->declared === null) {
            $this->declared = [];

            if (DB::getDriverName() === 'sqlite') {
                foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'") as $row) {
                    foreach (DB::select('PRAGMA foreign_key_list(' . DB::getPdo()->quote($row->name) . ')') as $fk) {
                        $this->declared[$fk->table][] = [$row->name, $fk->from];
                    }
                }
            }
            // On other drivers the EXTRA_REFERENCES list still applies.
        }

        return $this->declared[$table] ?? [];
    }
}
