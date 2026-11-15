<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * classes:dedupe removes copies left by repeated set-up scripts, and only copies nothing uses.
 */
class DedupeClassesTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private int $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = $this->makeSchool()->id;

        // These tests have to BUILD the duplicate state that classes:dedupe exists to clean
        // up, and sections_class_name_unique now forbids it. Dropping the index for the test
        // is the point: the command must keep working on a database that filled up before
        // the index existed. RefreshDatabase rolls the drop back after each test.
        DB::statement('DROP INDEX IF EXISTS sections_class_name_unique');
    }

    private function makeClass(string $name, array $sections = []): int
    {
        $id = DB::table('classes')->insertGetId(['school_id' => $this->school, 'name' => $name, 'numeric_level' => 1, 'created_at' => now(), 'updated_at' => now()]);
        foreach ($sections as $s) {
            DB::table('sections')->insert(['class_id' => $id, 'name' => $s, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $id;
    }

    private function sectionId(int $classId, string $name): int
    {
        return (int) DB::table('sections')->where('class_id', $classId)->where('name', $name)->value('id');
    }

    private function enrol(int $classId, int $sectionId): void
    {
        $student = DB::table('students')->insertGetId(['school_id' => $this->school, 'admission_no' => 'D-' . random_int(1000, 99999), 'first_name' => 'S', 'last_name' => 'T', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $session = DB::table('academic_sessions')->insertGetId(['school_id' => $this->school, 'name' => 'S' . random_int(1, 99999), 'is_current' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('student_enrollments')->insert(['student_id' => $student, 'session_id' => $session, 'class_id' => $classId, 'section_id' => $sectionId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function subjectRow(int $classId, ?int $sectionId): void
    {
        $subject = DB::table('subjects')->insertGetId(['name' => 'Sub' . random_int(1, 99999), 'created_at' => now(), 'updated_at' => now()] + (\Schema::hasColumn('subjects', 'school_id') ? ['school_id' => $this->school] : []));
        DB::table('class_subjects')->insert(['class_id' => $classId, 'subject_id' => $subject, 'section_id' => $sectionId, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_dry_run_changes_nothing_and_says_what_it_would_do()
    {
        $this->makeClass('Class 12 Commerce', ['A']);
        $this->makeClass('Class 12 Commerce', ['A']);

        $this->artisan('classes:dedupe')->expectsOutputToContain('delete 1')->expectsOutputToContain('Dry run: nothing was changed')->assertSuccessful();

        $this->assertSame(2, DB::table('classes')->count());
        $this->assertSame(2, DB::table('sections')->count());
    }

    public function test_unused_copies_of_a_class_are_deleted_and_the_lowest_unused_one_stays()
    {
        $keep = $this->makeClass('Class 12 Commerce', ['A']);
        $this->makeClass('Class 12 Commerce', ['A']);
        $this->makeClass('Class 12 Commerce', ['A']);
        $other = $this->makeClass('Class 11', ['A', 'B']);

        $this->artisan('classes:dedupe --apply')->assertSuccessful();

        $this->assertSame([$keep, $other], DB::table('classes')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(1, DB::table('sections')->where('class_id', $keep)->count());
        $this->assertSame(2, DB::table('sections')->where('class_id', $other)->count()); // different classes are never merged
    }

    public function test_the_copy_that_is_in_use_stays_even_if_it_is_not_the_first()
    {
        $first = $this->makeClass('Class 8', ['A']);
        $used = $this->makeClass('Class 8', ['A']);
        $this->enrol($used, $this->sectionId($used, 'A'));

        $this->artisan('classes:dedupe --apply')->assertSuccessful();

        $this->assertSame([$used], DB::table('classes')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(1, DB::table('student_enrollments')->count());
        $this->assertFalse(DB::table('classes')->where('id', $first)->exists());
    }

    public function test_a_copy_with_anything_pointing_at_it_is_kept_and_reported()
    {
        $a = $this->makeClass('Class 9', ['A']);
        $b = $this->makeClass('Class 9', ['A']);
        $c = $this->makeClass('Class 9', ['A']);
        $this->enrol($a, $this->sectionId($a, 'A'));
        $this->subjectRow($b, null);   // a subject assigned to the copy

        $this->artisan('classes:dedupe --apply')->expectsOutputToContain("Class #{$b} \"Class 9\" is a copy of #{$a} but is in use")->assertSuccessful();

        $this->assertTrue(DB::table('classes')->where('id', $b)->exists());   // in use: kept
        $this->assertFalse(DB::table('classes')->where('id', $c)->exists());  // unused: gone
        $this->assertSame(1, DB::table('class_subjects')->count());
    }

    public function test_section_a_and_a_are_the_same_section_and_students_move_to_the_busier_one()
    {
        $class = $this->makeClass('Nursery', ['Section A', 'A', 'Section B', 'B']);
        $big = $this->sectionId($class, 'Section A');
        $small = $this->sectionId($class, 'A');
        $this->enrol($class, $big);
        $this->enrol($class, $big);
        $this->enrol($class, $small);

        $this->artisan('classes:dedupe --apply')->assertSuccessful();

        $this->assertSame(['Section A', 'Section B'], DB::table('sections')->where('class_id', $class)->orderBy('id')->pluck('name')->all());
        $this->assertSame(3, DB::table('student_enrollments')->where('section_id', $big)->count());  // the odd student moved
        $this->assertSame(0, DB::table('student_enrollments')->where('section_id', $small)->count());
    }

    public function test_a_spare_section_that_other_records_use_is_not_touched()
    {
        $class = $this->makeClass('Nursery', ['A', 'A']);
        [$first, $second] = DB::table('sections')->where('class_id', $class)->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all();
        $this->subjectRow($class, $first);     // a subject is set up on the spare…
        $this->subjectRow($class, $second);
        $this->enrol($class, $second);         // …and the other one is the busier section

        $this->artisan('classes:dedupe --apply')->expectsOutputToContain('hold 1 record(s) in class_subjects')->assertSuccessful();

        $this->assertSame(2, DB::table('sections')->where('class_id', $class)->count());
        $this->assertSame(2, DB::table('class_subjects')->count());
        $this->assertSame(1, DB::table('student_enrollments')->where('section_id', $second)->count());
    }

    public function test_the_busier_section_is_kept_not_just_the_first()
    {
        $class = $this->makeClass('Class 3', ['A', 'Section A']);
        [$first, $second] = DB::table('sections')->where('class_id', $class)->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all();
        $this->enrol($class, $second);

        $this->artisan('classes:dedupe --apply')->assertSuccessful();

        $this->assertSame([$second], DB::table('sections')->where('class_id', $class)->pluck('id')->map(fn ($i) => (int) $i)->all());
    }

    public function test_running_it_again_finds_nothing_to_do()
    {
        $this->makeClass('Class 7', ['A', 'A']);
        $this->makeClass('Class 7', ['A']);

        $this->artisan('classes:dedupe --apply')->assertSuccessful();
        $this->artisan('classes:dedupe')->expectsOutputToContain('Nothing to delete.')->assertSuccessful();
    }
}
