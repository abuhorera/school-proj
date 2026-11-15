<?php

namespace Tests\Feature\Fees;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Collect Fees: every way of finding a student obeys the chosen class and section.
 * (A hard-coded "Quick Load: Shaurya Mishra" button used to appear whatever was filtered.)
 */
class CounterFinderTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private SchoolClass $c5;
    private SchoolClass $c6;
    private Section $alpha;   // class 5
    private Section $beta;    // class 5
    private Section $gamma;   // class 6
    private Student $shaurya;
    private Student $meera;
    private Student $ravi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        [$this->c5, $this->alpha] = $this->makeClassWithSection('Class 5', 'Alpha');
        $this->beta = Section::create(['class_id' => $this->c5->id, 'name' => 'Beta']);
        [$this->c6, $this->gamma] = $this->makeClassWithSection('Class 6', 'Gamma');

        $this->shaurya = $this->makeStudent(['first_name' => 'Shaurya', 'last_name' => 'Mishra', 'admission_no' => 'ADM-008'], $this->c5, $this->alpha);
        $this->meera = $this->makeStudent(['first_name' => 'Meera', 'last_name' => 'Nair', 'admission_no' => 'ADM-021'], $this->c5, $this->beta);
        $this->ravi = $this->makeStudent(['first_name' => 'Ravi', 'last_name' => 'Verma', 'admission_no' => 'ADM-030'], $this->c6, $this->gamma);
    }

    private function find(array $q = [])
    {
        return $this->get(route('fees.collect', $q))->assertOk();
    }

    // ------------------------------------------------------------- the original bug

    public function test_no_student_is_hard_coded_into_the_page()
    {
        $r = $this->find();

        $r->assertDontSee('Quick Load')->assertDontSee('YISADM-008')->assertDontSee('multischoolerp')->assertSee('Search or Select Student to Begin Fee Billing');
        $this->assertSame('prompt', $r->viewData('found')['state']);
    }

    public function test_a_class_with_no_students_says_so_instead_of_offering_another_student()
    {
        $empty = SchoolClass::create(['school_id' => 1, 'name' => 'Class 9']);

        $r = $this->find(['class_id' => $empty->id])->assertSee('There are no active students in Class 9')->assertDontSee('Shaurya')->assertDontSee('Quick Load');
        $this->assertSame('empty', $r->viewData('found')['state']);
    }

    // ------------------------------------------------------------- class and section

    public function test_a_class_lists_only_its_students()
    {
        $r = $this->find(['class_id' => $this->c5->id]);

        $r->assertSee('Shaurya')->assertSee('Meera')->assertDontSee('Ravi');
        $this->assertSame(2, $r->viewData('filteredStudents')->total());
    }

    public function test_a_section_narrows_the_class()
    {
        $this->find(['class_id' => $this->c5->id, 'section_id' => $this->beta->id])->assertSee('Meera')->assertDontSee('Shaurya')->assertDontSee('Ravi');
        $this->find(['class_id' => $this->c5->id, 'section_id' => $this->alpha->id])->assertSee('Shaurya')->assertDontSee('Meera');
    }

    public function test_a_section_alone_finds_its_class_too()
    {
        $r = $this->find(['section_id' => $this->gamma->id]);

        $r->assertSee('Ravi')->assertDontSee('Shaurya');
        $this->assertSame($this->c6->id, $r->viewData('found')['class_id']);
    }

    public function test_a_section_from_another_class_is_ignored_with_a_note()
    {
        $r = $this->find(['class_id' => $this->c5->id, 'section_id' => $this->gamma->id])->assertSee('not in the chosen class')->assertSee('Shaurya')->assertSee('Meera')->assertDontSee('Ravi');

        $this->assertNull($r->viewData('found')['section_id']);
    }

    public function test_the_section_choices_are_the_real_sections_of_the_chosen_class()
    {
        $this->find(['class_id' => $this->c5->id])->assertSee('Alpha')->assertSee('Beta')->assertDontSee('Gamma</option>', false)
            ->assertDontSee('<option value="1" >A</option>', false);

        $all = $this->find();
        $all->assertSee('Class 5 – Alpha')->assertSee('Class 6 – Gamma');
    }

    public function test_the_chosen_section_stays_selected()
    {
        $this->find(['class_id' => $this->c5->id, 'section_id' => $this->beta->id])
            ->assertSee('<option value="' . $this->beta->id . '" selected>Beta</option>', false);
    }

    public function test_students_who_left_are_not_listed()
    {
        $gone = $this->makeStudent(['first_name' => 'Gone', 'admission_no' => 'ADM-099', 'status' => 'transferred'], $this->c5, $this->alpha);

        $this->find(['class_id' => $this->c5->id])->assertDontSee('Gone');
        $this->find(['class_id' => $this->c5->id, 'search' => 'Gone'])->assertSee('No active student in Class 5');
        // but a leaver can still be opened by admission number, e.g. to collect old dues
        $this->assertSame($gone->id, $this->find(['admission_no' => 'ADM-099'])->viewData('selectedStudent')->id);
    }

    public function test_only_students_who_owe_can_be_listed()
    {
        [, $m] = $this->makeFeeGroup(['Tuition' => 1000], 'Term');
        $this->allocate($this->meera, $m[0]);

        $r = $this->find(['class_id' => $this->c5->id, 'due_only' => 1]);
        $r->assertSee('Meera')->assertDontSee('Shaurya');

        $none = $this->find(['class_id' => $this->c6->id, 'due_only' => 1])->assertSee('No active student owes fees in Class 6');
        $this->assertSame('empty', $none->viewData('found')['state']);
    }

    // ------------------------------------------------------------- opening one student

    public function test_opening_a_student_by_admission_number_respects_the_filter()
    {
        $this->assertSame($this->shaurya->id, $this->find(['admission_no' => 'ADM-008'])->viewData('selectedStudent')->id);
        $this->assertSame($this->shaurya->id, $this->find(['admission_no' => 'adm-008', 'class_id' => $this->c5->id])->viewData('selectedStudent')->id);

        $r = $this->find(['admission_no' => 'ADM-008', 'class_id' => $this->c6->id])->assertSee('is not in Class 6')->assertSee('This student is not in the chosen class');
        $this->assertNull($r->viewData('selectedStudent'));
        $this->assertSame('outside', $r->viewData('found')['state']);

        $this->find(['student_id' => $this->shaurya->id, 'section_id' => $this->beta->id])->assertSee('is not in Class 5 – section Beta');
    }

    public function test_an_unknown_admission_number_is_reported()
    {
        $r = $this->find(['admission_no' => 'NOPE-1'])->assertSee('No student has the admission number NOPE-1');
        $this->assertNull($r->viewData('selectedStudent'));
    }

    // ------------------------------------------------------------- the search box

    public function test_searching_by_name_finds_students_inside_the_class_only()
    {
        $this->find(['search' => 'Ravi'])->assertSee('Ravi');                                   // no filter: found
        $r = $this->find(['search' => 'Ravi', 'class_id' => $this->c5->id]);                     // wrong class: not found
        $r->assertSee('No active student in Class 5 matches')->assertDontSee('ADM-030');
        $this->assertNull($r->viewData('selectedStudent'));
    }

    public function test_a_single_match_opens_the_student_and_several_are_listed()
    {
        $this->assertSame($this->meera->id, $this->find(['search' => 'meera'])->viewData('selectedStudent')->id);

        $r = $this->find(['search' => 'a', 'class_id' => $this->c5->id]);   // 'a' is in both Shaurya and Meera
        $this->assertNull($r->viewData('selectedStudent'));
        $this->assertSame(2, $r->viewData('filteredStudents')->total());
    }

    public function test_an_exact_admission_number_in_the_search_box_opens_that_student()
    {
        $this->assertSame($this->ravi->id, $this->find(['search' => 'adm-030'])->viewData('selectedStudent')->id);
        // exact number of a student outside the chosen class does not open them
        $this->assertNull($this->find(['search' => 'ADM-030', 'class_id' => $this->c5->id])->viewData('selectedStudent'));
    }

    public function test_every_word_typed_has_to_match()
    {
        $this->assertSame($this->shaurya->id, $this->find(['search' => 'shau mish'])->viewData('selectedStudent')->id);
        $this->find(['search' => 'Shaurya Nair'])->assertSee('No active student matches');
    }

    public function test_percent_and_underscore_are_ordinary_characters_in_a_search()
    {
        $this->find(['search' => '%'])->assertSee('No active student matches');
        $this->find(['search' => '_'])->assertSee('No active student matches');
    }

    // ------------------------------------------------------------- big classes

    public function test_a_big_class_is_paged_and_keeps_its_filter_across_pages()
    {
        foreach (range(1, 55) as $i) {
            $this->makeStudent(['first_name' => sprintf('Pupil%02d', $i), 'admission_no' => sprintf('BIG-%02d', $i)], $this->c6, $this->gamma);
        }

        $page1 = $this->find(['class_id' => $this->c6->id]);
        $this->assertSame(50, $page1->viewData('filteredStudents')->count());
        $this->assertSame(56, $page1->viewData('filteredStudents')->total());
        $page1->assertSee('student-list-pages', false)->assertSee('class_id=' . $this->c6->id, false);

        $page2 = $this->find(['class_id' => $this->c6->id, 'page' => 2]);
        $this->assertSame(6, $page2->viewData('filteredStudents')->count());
    }

    // ------------------------------------------------------------- suggestions and JSON list

    public function test_suggestions_follow_the_class_and_skip_leavers()
    {
        $this->makeStudent(['first_name' => 'Meena', 'admission_no' => 'ADM-050', 'status' => 'transferred'], $this->c5, $this->beta);

        $all = $this->getJson(route('fees.student-suggestions', ['q' => 'me']))->assertOk()->json();
        $this->assertSame(['ADM-021'], collect($all)->pluck('admission_no')->all()); // Meera yes, Meena (left) no

        $this->assertSame([], $this->getJson(route('fees.student-suggestions', ['q' => 'me', 'class_id' => $this->c6->id]))->json());
        $this->assertSame([], $this->getJson(route('fees.student-suggestions', ['q' => 'm']))->json()); // too short to guess
    }

    public function test_the_json_list_is_scoped_and_carries_no_html()
    {
        $r = $this->getJson(route('fees.collect.data', ['class_id' => $this->c5->id]))->assertOk();

        $this->assertEqualsCanonicalizing(['ADM-008', 'ADM-021'], collect($r->json('data'))->pluck('admission_no')->all());
        $row = collect($r->json('data'))->firstWhere('admission_no', 'ADM-008');
        $this->assertSame('Class 5 (Alpha)', $row['class_section']);
        $this->assertStringStartsWith('http', $row['collect_url']);
        $this->assertArrayNotHasKey('action', $row);
    }

    // ------------------------------------------------------------- no invented class

    public function test_a_student_with_no_enrolment_shows_a_dash_not_an_invented_class()
    {
        $orphan = $this->makeStudent(['first_name' => 'Orphan', 'admission_no' => 'ADM-077']);
        StudentEnrollment::where('student_id', $orphan->id)->delete();

        $this->find(['admission_no' => 'ADM-077'])->assertDontSee('Nursery');
        $this->getJson(route('fees.collect.data'))->assertOk();
        $row = collect($this->getJson(route('fees.collect.data'))->json('data'))->firstWhere('admission_no', 'ADM-077');
        $this->assertSame('—', $row['class_section']);
    }
}
