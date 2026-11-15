<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * DUMMY_DATA_CLEANUP_PLAN Phase 1: seeding twice must not duplicate anything.
 *
 * `db:seed` is run by hand during development and on every new environment. If a second
 * run appends another copy of the school, its sessions, classes and reference data, the
 * database quietly fills with duplicates that are then very hard to unpick — two sessions
 * both marked current, N sections on one class, and so on.
 *
 * These tests run the real DatabaseSeeder (and the ModulesSuiteSeeder it calls) twice
 * against an in-memory database and assert the second run changes nothing.
 */
class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    /** Tables that must hold exactly the same number of rows after a second seed. */
    private const SINGLETON = [
        'schools' => 1,
    ];

    /** Reference tables a second seed must not grow. */
    private const REFERENCE = [
        'academic_sessions', 'branches', 'classes', 'sections', 'subjects', 'class_subjects',
        'users', 'staff', 'students', 'guardians', 'student_enrollments',
        'fee_groups', 'fee_types', 'fee_masters', 'student_fee_allocations',
        'book_categories', 'library_books', 'designations', 'departments', 'leave_types',
        'grades', 'exam_types', 'time_slots', 'student_categories', 'student_houses',
        'lead_sources', 'lead_stages', 'bank_accounts', 'id_card_templates',
        'income_heads', 'expense_heads', 'fee_heads',
    ];

    /** @return array<string, int> table => row count, for tables that exist */
    private function counts(): array
    {
        $out = [];
        foreach (array_merge(array_keys(self::SINGLETON), self::REFERENCE) as $table) {
            if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                $out[$table] = DB::table($table)->count();
            }
        }

        return $out;
    }

    private function seed_once(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeding_twice_does_not_duplicate_the_school_or_its_reference_data()
    {
        $this->seed_once();
        $first = $this->counts();

        $this->seed_once();
        $second = $this->counts();

        $grown = [];
        foreach ($first as $table => $count) {
            if ($second[$table] > $count) {
                $grown[$table] = "{$count} -> {$second[$table]}";
            }
        }

        $this->assertSame([], $grown, "Seeding twice duplicated rows in:\n" . json_encode($grown, JSON_PRETTY_PRINT));
    }

    public function test_there_is_only_ever_one_school_and_one_current_session()
    {
        $this->seed_once();
        $this->seed_once();

        $this->assertSame(1, DB::table('schools')->count(), 'a second seed must not create a second school');
        $this->assertSame(
            1,
            DB::table('academic_sessions')->where('is_current', true)->count(),
            'exactly one session may be marked current'
        );
    }

    /**
     * The guards added to the bulk-record seeders skip work when the data is already there.
     * This proves they do not skip on a fresh database — a guard that always matched would
     * make every "no duplicates" assertion above pass for the wrong reason.
     */
    public function test_seeding_actually_produces_data()
    {
        $this->seed_once();

        foreach ([
            'schools', 'users', 'students', 'guardians', 'classes', 'sections', 'subjects',
            'fee_groups', 'fee_masters', 'student_fee_allocations', 'fee_payments',
            'attendances', 'exams', 'exam_marks', 'notices', 'events',
            'book_categories', 'library_books', 'canteen_wallets', 'kb_articles',
        ] as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "{$table} is empty after seeding");
        }
    }

    /** Each module seeder must put something in the database the first time it runs. */
    public function test_each_module_seeder_produces_data_on_a_fresh_database()
    {
        $this->seed_once();

        foreach ([
            \Database\Seeders\AssessmentSeeder::class => 'assessment_occurrences',
            \Database\Seeders\ComplianceSeeder::class => 'compliance_documents',
            \Database\Seeders\SurveySeeder::class => 'surveys',
            \Database\Seeders\QrCodeAttendanceSeeder::class => 'qr_attendance_scans',
            \Database\Seeders\ManagementSeeder::class => 'income_heads',
            \Database\Seeders\HumanResourceSeeder::class => 'staff_attendances',
        ] as $class => $table) {
            DB::table($table)->delete();
            $this->seed($class);

            $this->assertGreaterThan(
                0,
                DB::table($table)->count(),
                class_basename($class) . " left {$table} empty — its guard is skipping work it should do"
            );
        }
    }

    public function test_one_seed_leaves_exactly_one_current_session()
    {
        $this->seed_once();

        $this->assertSame(1, DB::table('academic_sessions')->where('is_current', true)->count());
    }

    /**
     * The 23 module seeders are not called by DatabaseSeeder — nothing calls them, so they
     * are run by hand (`db:seed --class=AcademicSeeder`), repeatedly, during development.
     * Each one must survive that.
     */
    public function test_every_module_seeder_can_be_run_twice()
    {
        $this->seed_once();   // the module seeders assume a school exists

        $seeders = collect(glob(database_path('seeders/*.php')))
            ->map(fn ($path) => 'Database\\Seeders\\' . basename($path, '.php'))
            ->reject(fn ($class) => in_array($class, [
                'Database\\Seeders\\DatabaseSeeder',       // covered above
                'Database\\Seeders\\ModulesSuiteSeeder',   // called by DatabaseSeeder, covered above
            ], true))
            ->filter(fn ($class) => class_exists($class))
            ->values();

        $this->assertGreaterThan(15, $seeders->count(), 'expected to find the module seeders');

        $grown = [];
        foreach ($seeders as $class) {
            $this->seed($class);
            $before = $this->allTableCounts();

            $this->seed($class);
            $after = $this->allTableCounts();

            foreach ($before as $table => $count) {
                if (($after[$table] ?? 0) > $count) {
                    $grown[class_basename($class)][$table] = "{$count} -> {$after[$table]}";
                }
            }
        }

        $this->assertSame([], $grown, "Seeders that duplicate on a second run:\n" . json_encode($grown, JSON_PRETTY_PRINT));
    }

    /** @return array<string, int> every table => row count */
    private function allTableCounts(): array
    {
        $out = [];
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'") as $row) {
            $out[$row->name] = DB::table($row->name)->count();
        }

        return $out;
    }

    public function test_a_class_keeps_its_own_two_sections()
    {
        $this->seed_once();
        $this->seed_once();

        $worst = DB::table('sections')
            ->selectRaw('class_id, COUNT(*) as n')
            ->groupBy('class_id')
            ->orderByDesc('n')
            ->first();

        $this->assertLessThanOrEqual(2, (int) $worst->n, "class #{$worst->class_id} has {$worst->n} sections");
    }
}
