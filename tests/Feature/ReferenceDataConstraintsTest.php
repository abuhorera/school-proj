<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentCategory;
use App\Models\StudentHouse;
use App\Models\TimeSlot;
use App\Services\ReferenceDataDeduplicator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * DUMMY_DATA_CLEANUP_PLAN Phase 1 items 2 and 3.
 *
 * The reference tables collected up to 66 copies of the same row because nothing refused a
 * duplicate — not the seeders, but the application's own create forms. These tests cover
 * the three things that now stop it: a unique index per table, one-current-session, and a
 * deduplicator that collapses what is already there without orphaning anything.
 */
class ReferenceDataConstraintsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = $this->makeSchool();
    }

    // ------------------------------------------------------- unique indexes

    public function test_a_duplicate_reference_row_is_refused_by_the_database()
    {
        StudentHouse::create(['school_id' => $this->school->id, 'name' => 'Golden Lions', 'code' => 'GLD']);

        $this->expectException(QueryException::class);
        StudentHouse::create(['school_id' => $this->school->id, 'name' => 'Golden Lions', 'code' => 'GLD2']);
    }

    public function test_the_same_name_is_allowed_for_a_different_school()
    {
        $other = School::create(['name' => 'Second School', 'code' => 'SND-1']);

        StudentHouse::create(['school_id' => $this->school->id, 'name' => 'Golden Lions']);
        StudentHouse::create(['school_id' => $other->id, 'name' => 'Golden Lions']);

        $this->assertSame(2, StudentHouse::count(), 'the index is per school, not global');
    }

    public function test_two_classes_may_each_have_a_section_a()
    {
        [$classA] = $this->makeClassWithSection('Class 1', 'Section A');
        [$classB] = $this->makeClassWithSection('Class 2', 'Section A');

        $this->assertNotSame($classA->id, $classB->id);
        $this->assertSame(2, Section::where('name', 'Section A')->count());
    }

    public function test_one_class_cannot_have_two_sections_of_the_same_name()
    {
        [$class] = $this->makeClassWithSection('Class 3', 'Section A');

        $this->expectException(QueryException::class);
        Section::create(['class_id' => $class->id, 'name' => 'Section A']);
    }

    // ------------------------------------------------- one current session

    public function test_only_one_session_can_be_current()
    {
        $first = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2026-27']);
        $first->makeCurrent();

        $second = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2027-28']);
        $second->makeCurrent();

        $this->assertSame(1, AcademicSession::where('is_current', true)->count());
        $this->assertTrue($second->fresh()->is_current);
        $this->assertFalse($first->fresh()->is_current);
        $this->assertSame($second->id, AcademicSession::currentId());
    }

    public function test_a_new_session_is_not_current_by_default()
    {
        // The column's own default is 1, which is how two sessions ended up current.
        // The model overrides it.
        $session = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2030-31']);

        $this->assertFalse((bool) $session->fresh()->is_current);
    }

    public function test_marking_a_second_session_current_directly_is_refused()
    {
        AcademicSession::create(['school_id' => $this->school->id, 'name' => '2026-27'])->makeCurrent();
        $other = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2027-28']);

        $this->expectException(QueryException::class);
        DB::table('academic_sessions')->where('id', $other->id)->update(['is_current' => true]);
    }

    // ------------------------------------------------------- deduplication

    public function test_the_deduplicator_collapses_duplicates_and_repoints_what_used_them()
    {
        // Build the mess the unique index now prevents, bypassing both model and index.
        DB::statement('DROP INDEX IF EXISTS student_houses_school_name_unique');
        $keep = DB::table('student_houses')->insertGetId(['school_id' => $this->school->id, 'name' => 'Golden Lions']);
        $dupe = DB::table('student_houses')->insertGetId(['school_id' => $this->school->id, 'name' => 'Golden Lions']);

        $student = $this->makeStudent();
        DB::table('students')->where('id', $student->id)->update(['house_id' => $dupe]);

        $plan = app(ReferenceDataDeduplicator::class)->plan();
        $this->assertSame(1, $plan['student_houses']['groups']);
        $this->assertSame(1, $plan['student_houses']['duplicates']);

        $summary = app(ReferenceDataDeduplicator::class)->run();

        $this->assertSame(1, $summary['student_houses']['deleted']);
        $this->assertSame([], $summary['student_houses']['blocked']);
        $this->assertNull(DB::table('student_houses')->find($dupe), 'the duplicate is gone');
        $this->assertSame(
            $keep,
            (int) DB::table('students')->where('id', $student->id)->value('house_id'),
            'the student must now point at the row that was kept, not at nothing'
        );
    }

    public function test_the_deduplicator_leaves_a_row_alone_when_something_unmapped_still_uses_it()
    {
        DB::statement('DROP INDEX IF EXISTS student_categories_school_name_unique');
        DB::table('student_categories')->insert(['school_id' => $this->school->id, 'name' => 'General']);
        $dupe = DB::table('student_categories')->insertGetId(['school_id' => $this->school->id, 'name' => 'General']);

        // kb_articles.category_id is a known false positive, so it must NOT block.
        DB::table('kb_categories')->insert(['id' => $dupe, 'name' => 'Unrelated']);
        DB::table('kb_articles')->insert(['category_id' => $dupe, 'title' => 'x', 'slug' => 'x', 'content' => 'x']);

        $summary = app(ReferenceDataDeduplicator::class)->run();

        $this->assertSame(1, $summary['student_categories']['deleted'], 'an unrelated category_id must not block');
        $this->assertSame([], $summary['student_categories']['blocked']);
    }

    public function test_the_deduplicator_does_nothing_on_a_clean_database()
    {
        StudentHouse::create(['school_id' => $this->school->id, 'name' => 'Red Tigers']);
        TimeSlot::create(['school_id' => $this->school->id, 'name' => 'Period 1', 'start_time' => '09:00', 'end_time' => '09:45']);
        StudentCategory::create(['school_id' => $this->school->id, 'name' => 'General']);

        $this->assertSame([], app(ReferenceDataDeduplicator::class)->plan());
        $this->assertSame([], app(ReferenceDataDeduplicator::class)->run());
    }

    public function test_the_dedupe_command_reports_a_clean_database()
    {
        $this->artisan('data:dedupe-reference --dry-run')
            ->expectsOutputToContain('No duplicate reference data')
            ->assertSuccessful();
    }

    // ----------------------------------------------------- form validation

    public function test_the_house_form_rejects_a_duplicate_with_a_readable_error()
    {
        $this->actingAsAdmin();
        StudentHouse::create(['school_id' => $this->school->id, 'name' => 'Golden Lions']);

        $this->post(route('students.houses.store'), ['name' => 'Golden Lions', 'code' => 'GLD'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, StudentHouse::where('name', 'Golden Lions')->count());
    }

    public function test_the_category_form_rejects_a_duplicate()
    {
        $this->actingAsAdmin();
        StudentCategory::create(['school_id' => $this->school->id, 'name' => 'Staff Ward Quota']);

        $this->post(route('students.categories.store'), ['name' => 'Staff Ward Quota'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, StudentCategory::where('name', 'Staff Ward Quota')->count());
    }

    /**
     * The 11 controllers that manage reference data do not all validate uniqueness. Where
     * one does not, the unique index would surface as a 500 — the handler turns it into a
     * validation error instead, so the user sees the form again with a message.
     */
    public function test_a_unique_violation_becomes_a_validation_error_not_a_server_error()
    {
        $this->actingAsAdmin();
        TimeSlot::create(['school_id' => $this->school->id, 'name' => 'Zero Period', 'start_time' => '07:00', 'end_time' => '07:45']);

        $response = $this->post(route('academics.time-slots.store'), [
            'name' => 'Zero Period', 'start_time' => '08:00', 'end_time' => '08:45',
        ]);

        $response->assertSessionHasErrors();
        $this->assertSame(1, TimeSlot::where('name', 'Zero Period')->count());
    }
}
