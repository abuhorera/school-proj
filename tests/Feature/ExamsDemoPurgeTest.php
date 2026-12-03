<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\HpcCard;
use App\Models\HpcCardSetting;
use App\Models\SchoolClass;
use App\Models\SchoolComplianceProfile;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\DemoDataPurger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * What data:purge-demo leaves the Exams module in, and what the HPC card prints.
 *
 * The exam reference tables (exam_types, grades, question_topics) are kept and hold real
 * CBSE scales, with no column pointing at a demo person — they came out of the analysis
 * clean. hpc_card_settings is kept too, and that one did not:
 *
 *  - principal_name held 'Dr. Rajesh Sharma' and is printed as the signatory on every HPC
 *    progress card, so a demo principal signed real children's NEP-2020 report cards.
 *  - opening the Card Appearance screen CREATED that row with the same name baked in.
 *  - storeCards() stamped every generated card with a demo school name and address, an
 *    invented UDISE+ code, an invented teacher code, a RANDOMLY GENERATED APAAR id (a
 *    child's government academic account number), and an invented blood group, height and
 *    weight. The same literals were the pre-filled values of the Part A1 edit form, so
 *    saving the form wrote them into the database as though the school had entered them.
 */
class ExamsDemoPurgeTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();
        $school->forceFill(['address' => '12 Real Road, Actual City'])->save();

        $this->session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27',
            'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();
    }

    private function purge(): array
    {
        return app(DemoDataPurger::class)->run();
    }

    // ------------------------------------------------- the exam reference data is kept

    public function test_the_exam_scales_survive_the_purge(): void
    {
        DB::table('exam_types')->insert([
            'school_id' => 1, 'name' => 'Theory Examination', 'abbreviation' => 'TH',
            'weightage' => '80%', 'description' => '', 'sort_order' => 1, 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('grades')->insert([
            'school_id' => 1, 'name' => 'A1', 'min_percentage' => 91, 'max_percentage' => 100,
            'grade_point' => 10, 'description' => 'Outstanding',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->purge();

        $this->assertSame(1, DB::table('exam_types')->count(), 'the grading scheme is setup, not demo data');
        $this->assertSame(1, DB::table('grades')->count());
    }

    public function test_the_exam_records_are_emptied(): void
    {
        $this->purge();

        foreach (['exams', 'exam_schedules', 'exam_marks', 'student_exam_remarks', 'hpc_cards', 'uploaded_marksheets'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} holds records, not setup");
        }
    }

    // ------------------------------------------------- the demo principal is cleared

    public function test_the_demo_principal_does_not_survive_the_purge(): void
    {
        HpcCardSetting::create([
            'theme' => 'playful',
            'edition_label' => 'PARAKH NEP-2020 Validated',
            'principal_name' => 'Dr. Rajesh Sharma',
            'emblem_path' => 'uploads/demo-emblem.png',
        ]);

        $result = $this->purge();

        $setting = HpcCardSetting::first();
        $this->assertNotNull($setting, 'the appearance settings themselves are kept');
        $this->assertSame('playful', $setting->theme);
        $this->assertNull($setting->principal_name, 'a demo principal must not sign a real report card');
        $this->assertNull($setting->emblem_path);
        $this->assertSame(2, $result['cleared']);
    }

    public function test_the_dry_run_names_the_principal_before_anything_is_deleted(): void
    {
        HpcCardSetting::create(['theme' => 'playful', 'principal_name' => 'Dr. Rajesh Sharma']);

        $this->artisan('data:purge-demo --dry-run')
            ->expectsOutputToContain('hpc_card_settings.principal_name')
            ->assertSuccessful();

        $this->assertSame('Dr. Rajesh Sharma', HpcCardSetting::first()->principal_name);
    }

    public function test_opening_the_appearance_screen_does_not_invent_a_principal(): void
    {
        $this->actingAsAdmin();

        $this->get('/school/hpc/card-appearance')->assertOk();

        $setting = HpcCardSetting::first();
        $this->assertNotNull($setting, 'the screen still creates its settings row');
        $this->assertNull($setting->principal_name, 'but it must not name a person nobody entered');
    }

    // ------------------------------------------------- generated cards read the database

    private function studentInClass(array $attrs = []): array
    {
        $class = SchoolClass::create(['school_id' => 1, 'name' => 'Class 3']);
        $section = Section::create(['class_id' => $class->id, 'name' => 'A']);

        $student = Student::create(array_merge([
            'school_id' => 1,
            'admission_no' => 'ADM-' . Str::random(6),
            'first_name' => 'Real',
            'last_name' => 'Child',
            'status' => 'active',
        ], $attrs));

        StudentEnrollment::create([
            'student_id' => $student->id, 'session_id' => $this->session->id,
            'class_id' => $class->id, 'section_id' => $section->id, 'enrolled_at' => now(),
        ]);

        return [$class, $student];
    }

    private function generateCard(SchoolClass $class, Student $student): HpcCard
    {
        $this->actingAsAdmin();

        $this->post('/school/hpc/cards', [
            'school_class_id' => $class->id,
            'student_ids' => [$student->id],
            'term' => 'Full year',
        ])->assertRedirect();

        $card = HpcCard::where('student_id', $student->id)->first();
        $this->assertNotNull($card, 'the card should have been generated');

        return $card;
    }

    public function test_a_generated_card_carries_this_schools_identity_not_the_demo_one(): void
    {
        SchoolComplianceProfile::create(['school_id' => 1, 'udise_code' => '09999900099']);
        [$class, $student] = $this->studentInClass();

        $info = $this->generateCard($class, $student)->general_info_json;

        $this->assertSame('Test School', $info['school_name']);
        $this->assertSame('12 Real Road, Actual City', $info['school_address']);
        $this->assertSame('09999900099', $info['udise_code']);
    }

    public function test_a_generated_card_never_invents_an_apaar_id(): void
    {
        [$class, $student] = $this->studentInClass();

        $info = $this->generateCard($class, $student)->general_info_json;

        $this->assertArrayNotHasKey(
            'apaar_id',
            $info,
            'a government academic account number must come from the student record or be left blank'
        );
    }

    /**
     * APAAR is not the national id. Prefilling it from students.national_id_number would
     * print a child's national id on their report card under the wrong label, so the field
     * is left for the school to fill in even when a national id is on record.
     */
    public function test_the_apaar_id_is_not_taken_from_the_national_id(): void
    {
        [$class, $student] = $this->studentInClass(['national_id_number' => '1234-5678-9012']);

        $card = $this->generateCard($class, $student);

        $this->assertArrayNotHasKey('apaar_id', $card->general_info_json);
        $this->get("/school/hpc/cards/{$card->id}/preview")
            ->assertOk()
            ->assertDontSee('1234-5678-9012');
    }

    public function test_a_generated_card_never_invents_health_facts(): void
    {
        [$class, $student] = $this->studentInClass();

        $info = $this->generateCard($class, $student)->general_info_json;

        foreach (['blood_group', 'height_cm', 'weight_kg'] as $key) {
            $this->assertArrayNotHasKey($key, $info, "{$key} is a medical fact, not a default");
        }
    }

    public function test_a_generated_card_copies_health_facts_that_are_recorded(): void
    {
        [$class, $student] = $this->studentInClass(['blood_group' => 'O-']);
        $student->forceFill(['height' => 132, 'weight' => 28.5])->save();

        $info = $this->generateCard($class, $student)->general_info_json;

        $this->assertSame('O-', $info['blood_group']);
        $this->assertEquals(132, $info['height_cm']);
        $this->assertEquals(28.5, $info['weight_kg']);
    }

    public function test_a_generated_card_leaves_fields_the_schema_cannot_fill_blank(): void
    {
        [$class, $student] = $this->studentInClass();

        $info = $this->generateCard($class, $student)->general_info_json;

        foreach (['village_ward', 'brc', 'crc', 'district', 'state', 'pin_code', 'teacher_code'] as $key) {
            $this->assertArrayNotHasKey($key, $info, "{$key} has no source in this schema and must not be invented");
        }
    }

    // ------------------------------------------------- the printed card invents nothing

    public function test_the_printed_card_shows_no_demo_identity(): void
    {
        [$class, $student] = $this->studentInClass();
        $card = $this->generateCard($class, $student);

        foreach (["/school/hpc/cards/{$card->id}/preview", "/school/hpc/cards/{$card->id}/colour"] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertDontSee('Dr. Rajesh Sharma');
            $response->assertDontSee('YUG INTERNATIONAL SCHOOL');
            $response->assertDontSee('22100405102');
            $response->assertDontSee('Bhatagaon');
            $response->assertDontSee('9845-1234-8765');
            $response->assertSee('Test School');
        }
    }

    public function test_the_part_a1_form_does_not_prefill_invented_values(): void
    {
        [$class, $student] = $this->studentInClass();
        $card = $this->generateCard($class, $student);

        $response = $this->get("/school/hpc/cards/{$card->id}?part=A1");

        $response->assertOk();
        $response->assertDontSee('22100405102');
        $response->assertDontSee('Chhattisgarh');
        $response->assertDontSee('9845-1234-8765');
        $response->assertDontSee('value="115"', false);
    }
}
