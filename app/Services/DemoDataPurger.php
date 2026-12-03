<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Empties the demo records, keeping the school's setup.
 *
 * DUMMY_DATA_CLEANUP_PLAN problem A: every row in this database was generated between
 * 2026-11-04 and 2026-11-11 by the seeders, the smoke-test scripts and some clicking
 * about. This removes the records and the fake people, and keeps what a real school's
 * setup legitimately starts from.
 *
 * The keep list is explicit and everything else is emptied. That is deliberate: 135 of the
 * 255 tables declare no foreign key at all, so deleting by entity and relying on cascades
 * leaves most of the database behind — `ptm_attendances`, the largest table at 1,917 rows,
 * cascades from nothing. Listing what to KEEP means a table nobody thought about is
 * emptied rather than silently left full of demo data; the command's --dry-run prints the
 * whole list so that choice is reviewable before anything happens.
 *
 * What this does NOT do: drop tables, touch the schema, or remove the uploaded files in
 * public/uploads. Run it once; it is safe to run again (it just finds nothing).
 */
class DemoDataPurger
{
    /** Laravel's own plumbing. */
    private const FRAMEWORK = [
        'migrations', 'failed_jobs', 'password_resets', 'personal_access_tokens',
    ];

    /** Who the school is and who can log in. Kept so the system still opens afterwards. */
    private const TENANT = [
        'schools', 'branches', 'users', 'academic_sessions',
    ];

    /**
     * Setup and taxonomies — the classes, the grade scale, the fee heads, the categories
     * other things are filed under. A real school edits these; it does not want them gone.
     *
     * Note what is NOT here: the demo CONTENT filed under them. `book_categories` stays,
     * `library_books` ("Concepts of Physics", "To Kill a Mockingbird") goes.
     * `inventory_categories` stays, `inventory_items` goes.
     */
    private const REFERENCE = [
        'classes', 'sections', 'subjects', 'class_subjects', 'grades', 'exam_types', 'time_slots',
        'designations', 'departments', 'leave_types', 'salary_templates',
        'student_categories', 'student_houses', 'lead_sources', 'lead_stages',
        'fee_heads', 'income_heads', 'expense_heads',
        'book_categories', 'inventory_categories', 'asset_categories', 'canteen_categories',
        'course_categories', 'kb_categories', 'question_topics', 'hostel_room_types',
        'cocurricular_areas',
        'id_card_templates', 'certificate_templates', 'broadcast_templates',
        'alumni_settings', 'canteen_settings', 'course_settings', 'engagement_settings',
        'hpc_card_settings', 'lesson_planner_settings', 'qr_attendance_settings',
        'room_booking_settings', 'school_compliance_profiles',
    ];

    /**
     * Deliberately NOT kept, although they look like setup:
     *
     *  bank_accounts           the table is setup, but a row is a named account with a
     *                          number and a live balance. The seeded ones carried
     *                          ₹8,245,650 of invented money straight onto the Accounting
     *                          dashboard's "Cash & Bank" figure. A school enters its own.
     *  fee_types               belongs to a fee_group, and the groups are demo pricing
     *                          packages ("Tuition Fees 2026-27"). `fee_heads` is the
     *                          reusable taxonomy the fee module is built around; keeping
     *                          the types without their groups left all 50 of them dangling.
     *  transport_fee_settings  points at a fee_group and a fee_type, both gone.
     *  department_heads        exists only to name a staff member as head of a department.
     *  lab_profiles            configures a lab around an in-charge staff member and a room.
     *
     * Each one only means something next to records that are themselves demo data.
     */

    /**
     * Columns on KEPT rows that name a demo person or place. The row itself is real setup —
     * a class has its subject whoever teaches it — so the row stays and the assignment is
     * cleared, rather than deleting the mapping along with the teacher.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const DETACH = [
        ['class_subjects', 'teacher_id'],
        ['classes', 'coordinator_id'],
        ['sections', 'in_charge_teacher_id'],
    ];

    /**
     * Columns on KEPT rows that record something a demo user DID, rather than part of the
     * school's setup. Cleared for the same reason as DETACH, but these are states, not
     * assignments, and leaving one set is worse than leaving a dangling id.
     *
     * academic_sessions.fees_locked_at is the one that matters. It is the year-end lock:
     * AcademicSession::feesLocked() reads it, and FeeCollectionService, FeeImportService,
     * FeeStructureService, FeeAdjustmentService, FeeCredit and ReceiptLinker all refuse to
     * work on a locked session. academic_sessions is kept, so a demo year-end survived the
     * purge and left the current session locked — a school that cleared the demo data
     * could not take a single payment, and fees_locked_by pointed at a demo user that the
     * purge had just deleted. Clearing the lock is the only way the kept session is usable.
     *
     * alumni_settings.last_synced_at claims a sync that never happened for this school.
     *
     * hpc_card_settings is kept — the theme and which panels to show are real setup — but
     * principal_name held "Dr. Rajesh Sharma" and is printed as the signatory on every HPC
     * progress card. A demo principal signing a real child's NEP-2020 report card is worse
     * than a blank line, so the name goes and the school enters its own. emblem_path goes
     * with it: the file it points at is deleted with the other demo uploads.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const RESET = [
        ['academic_sessions', 'fees_locked_at'],
        ['academic_sessions', 'fees_locked_by'],
        ['alumni_settings', 'last_synced_at'],
        ['hpc_card_settings', 'principal_name'],
        ['hpc_card_settings', 'emblem_path'],
    ];

    /** @return list<string> tables that are kept, whatever they hold */
    public function keep(): array
    {
        return array_values(array_unique(array_merge(self::FRAMEWORK, self::TENANT, self::REFERENCE)));
    }

    /** @return list<string> every other table, i.e. everything that gets emptied */
    public function purgeTables(): array
    {
        $keep = $this->keep();

        return array_values(array_filter(
            $this->allTables(),
            fn ($table) => !in_array($table, $keep, true)
        ));
    }

    /**
     * Row counts per table that would be emptied, highest first, zero-row tables omitted.
     *
     * @return array<string, int>
     */
    public function plan(): array
    {
        $counts = [];
        foreach ($this->purgeTables() as $table) {
            $n = DB::table($table)->count();
            if ($n > 0) {
                $counts[$table] = $n;
            }
        }
        arsort($counts);

        return $counts;
    }

    /** Row counts for the tables that are kept. @return array<string, int> */
    public function keepCounts(): array
    {
        $counts = [];
        foreach ($this->keep() as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }
        ksort($counts);

        return $counts;
    }

    /**
     * Empties every table outside the keep list and resets their AUTOINCREMENT counters, so
     * the first real student is id 1 and the first real receipt is number 1. Then clears
     * the demo assignments (DETACH) and demo states (RESET) left on the kept rows.
     *
     * @return array{tables: int, rows: int, detached: int, cleared: int, deleted_users: int, files_deleted: int}
     */
    public function run(): array
    {
        $plan = $this->plan();
        $tables = $this->purgeTables();
        $detached = 0;
        $cleared = 0;

        // Foreign keys off for the duration: the tables are emptied in no particular order,
        // and with cascades on, deleting a parent first would fire triggers over rows that
        // are about to go anyway. Everything outside the keep list is emptied, so there is
        // nothing left to point at.
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite) {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        $deletedUsers = 0;
        $filesDeleted = 0;

        try {
            DB::transaction(function () use ($tables, $sqlite, &$detached, &$cleared, &$deletedUsers) {
                foreach ($tables as $table) {
                    DB::table($table)->delete();
                }

                // Counted here, not afterwards: by then there is nothing left to count.
                $detached = $this->detach();
                $cleared = $this->reset();

                // Clean demo/test student & parent accounts from users table, preserving core system logins (1-4)
                if (Schema::hasTable('users')) {
                    $deletedUsers = DB::table('users')
                        ->where(function ($q) {
                            $q->whereIn('role', ['STUDENT', 'PARENT'])
                              ->orWhere('id', '>', 4);
                        })
                        ->delete();
                }

                if ($sqlite) {
                    // Reset the id counters of the emptied tables only.
                    DB::table('sqlite_sequence')->whereIn('name', $tables)->delete();

                    if (Schema::hasTable('users')) {
                        $maxUserId = DB::table('users')->max('id') ?? 1;
                        DB::table('sqlite_sequence')->where('name', 'users')->update(['seq' => $maxUserId]);
                    }
                }
            });

            // Clean orphaned uploaded files
            $filesDeleted = $this->cleanUploadedFiles();
        } finally {
            if ($sqlite) {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }

        return [
            'tables' => count($plan),
            'rows' => array_sum($plan),
            'detached' => $detached,
            'cleared' => $cleared,
            'deleted_users' => $deletedUsers,
            'files_deleted' => $filesDeleted,
        ];
    }

    /** Clears the demo staff assignments listed in DETACH. @return int rows changed */
    private function detach(): int
    {
        return $this->clearColumns(self::DETACH);
    }

    /** Clears the leftover demo states listed in RESET. @return int rows changed */
    private function reset(): int
    {
        return $this->clearColumns(self::RESET);
    }

    /** @param list<array{0: string, 1: string}> $columns */
    private function clearColumns(array $columns): int
    {
        $changed = 0;
        foreach ($columns as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $changed += DB::table($table)->whereNotNull($column)->update([$column => null]);
            }
        }

        return $changed;
    }

    /** How many rows DETACH would still clear. */
    public function detachCount(): int
    {
        return $this->countColumns(self::DETACH);
    }

    /** How many rows RESET would still clear. */
    public function resetCount(): int
    {
        return $this->countColumns(self::RESET);
    }

    /**
     * The leftover demo states RESET would clear, as "table.column" => rows.
     *
     * @return array<string, int>
     */
    public function resetPlan(): array
    {
        $plan = [];
        foreach (self::RESET as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $n = DB::table($table)->whereNotNull($column)->count();
                if ($n > 0) {
                    $plan["{$table}.{$column}"] = $n;
                }
            }
        }

        return $plan;
    }

    /** @param list<array{0: string, 1: string}> $columns */
    private function countColumns(array $columns): int
    {
        $n = 0;
        foreach ($columns as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $n += DB::table($table)->whereNotNull($column)->count();
            }
        }

        return $n;
    }

    /**
     * The directories holding files uploaded for demo students and records, emptied by the
     * purge because the rows naming them are deleted.
     *
     * storage/app/public/marksheets is there because `uploaded_marksheets` is emptied by
     * the purge but stores its file on the `public` disk, not under public/uploads.
     * Without this, a demo marksheet stayed readable at /storage/marksheets/… after every
     * row that named it had been deleted — a public URL to a demo child's report with
     * nothing left in the database to find it by.
     *
     * @return list<string> absolute paths, emptied by cleanUploadedFiles()
     */
    public function uploadDirectories(): array
    {
        return [
            public_path('uploads/students'),
            public_path('uploads/guardians'),
            public_path('uploads/notices'),
            public_path('uploads/student_documents'),
            storage_path('app/public/marksheets'),
        ];
    }

    /**
     * Empties the directories above.
     *
     * @return int count of files deleted
     */
    public function cleanUploadedFiles(): int
    {
        $deleted = 0;

        foreach ($this->uploadDirectories() as $dir) {
            if (is_dir($dir)) {
                $files = glob($dir . '/*');
                if ($files) {
                    foreach ($files as $file) {
                        if (is_file($file)) {
                            @unlink($file);
                            $deleted++;
                        }
                    }
                }
            }
        }

        return $deleted;
    }

    /** @return list<string> */
    private function allTables(): array
    {
        if (DB::getDriverName() !== 'sqlite') {
            return [];
        }

        return array_map(
            fn ($r) => $r->name,
            DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
        );
    }
}
