<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\Student;
use App\Support\IdCard;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * A printed ID card is a document the school hands a child, and a gate, a library desk
 * or a hospital reads it back. Every line on it must come from a record.
 *
 * The card used to end each line in a fallback literal, so a student with no guardian
 * record printed "Parent / Guardian" as the father's name and "9876543210" as the
 * emergency contact, and every staff card printed blood group "B+" although `staff` has
 * no blood_group column. The photo was looked for at public/uploads/<students.photo>,
 * but that column already holds "uploads/...", so no card ever printed a photo. And no
 * permission rule covered the module, so a cashier could print any class's cards.
 */
class IdCardPrintTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    /**
     * ModuleAccess keeps a static per-user cache of the grant matrix. PHP statics
     * outlive RefreshDatabase, so a cached entry for user 1 here is still there when the
     * next test creates its own user 1 and gets this test's teacher's grants — which
     * 403s it. TeacherModuleAccessTest guards its own setUp for the same reason; this
     * guards both ends so the leak cannot travel either way.
     */
    protected function setUp(): void
    {
        parent::setUp();
        ModuleAccess::flush();
    }

    protected function tearDown(): void
    {
        ModuleAccess::flush();
        parent::tearDown();
    }

    private function template(array $fields, string $type = 'Student'): int
    {
        return DB::table('id_card_templates')->insertGetId([
            'title' => 'Test design',
            'card_type' => $type,
            'layout' => 'Vertical',
            'bg_color' => '#1e40af',
            'width_mm' => 54,
            'height_mm' => 85.6,
            'is_default' => 1,
            'fields_json' => json_encode($fields),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_every_tab_renders_on_an_empty_school(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        foreach (['students', 'staff', 'designs'] as $tab) {
            $this->get('/school/id-cards/' . $tab)->assertOk();
        }
    }

    public function test_card_prints_the_record_and_invents_nothing(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 7', 'B');
        $student = $this->makeStudent([
            'first_name' => 'Asha', 'last_name' => 'Rao',
            'dob' => '2014-03-09', 'blood_group' => 'A+', 'roll_no' => '7',
        ], $class, $section);

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            'template_id' => $this->template([
                'Photo', 'Student Name', 'Class & Section', 'Admission No',
                'Roll No', 'Blood Group', 'Father Name', 'Emergency Contact', 'Barcode',
            ]),
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('Asha Rao', $html);
        $this->assertStringContainsString('Class 7', $html);
        $this->assertStringContainsString('A+', $html);
        // The guardian's recorded name, not the literal the card used to print.
        $this->assertStringContainsString('Test Parent', $html);

        foreach (['Parent / Guardian', '9876543210', '01 Jan, 2015', 'Section A', 'YISADM-'] as $invented) {
            $this->assertStringNotContainsString($invented, $html, $invented . ' is not in the database');
        }
    }

    public function test_a_field_with_no_value_prints_no_row(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        // No blood group and no roll number on file.
        $student = $this->makeStudent(['first_name' => 'Noor', 'last_name' => 'Ali']);

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            'template_id' => $this->template(['Student Name', 'Blood Group', 'Roll No', 'Admission No']),
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('Noor Ali', $html);
        $this->assertStringNotContainsString('Blood Group', $html);
        $this->assertStringNotContainsString('Roll No', $html);
    }

    public function test_staff_card_omits_blood_group_because_the_column_does_not_exist(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();
        $staff = Staff::create([
            'school_id' => $school->id, 'employee_id' => 'EMP-1',
            'first_name' => 'Ravi', 'last_name' => 'Kumar', 'designation' => 'Teacher',
        ]);

        $html = $this->post('/school/id-cards/staff/generate', [
            'staff_ids' => [$staff->id],
            'template_id' => $this->template(['Staff Name', 'Blood Group', 'Employee Code'], 'Staff'),
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('Ravi Kumar', $html);
        $this->assertStringContainsString('EMP-1', $html);
        $this->assertStringNotContainsString('B+', $html);
    }

    public function test_the_design_decides_which_fields_print(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $student = $this->makeStudent(['first_name' => 'Mira', 'last_name' => 'Das', 'blood_group' => 'O-']);

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            // fields_json was stored and never read: the card printed the same six rows
            // for every design, so the eight seeded templates differed only in colour.
            'template_id' => $this->template(['Student Name', 'Admission No']),
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('Admission No', $html);
        $this->assertStringNotContainsString('O-', $html);
    }

    public function test_a_student_from_another_school_is_rejected(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $mine = $this->makeStudent();
        $otherSchool = \App\Models\School::create(['name' => 'Other School', 'code' => 'OTH-1']);
        $outsider = Student::create([
            'school_id' => $otherSchool->id, 'admission_no' => 'OTHER-1', 'first_name' => 'Outside',
        ]);

        $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$mine->id, $outsider->id],
            'output_type' => 'preview',
        ])->assertSessionHasErrors('student_ids.1');
    }

    public function test_an_unknown_paper_size_never_reaches_the_stylesheet(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $student = $this->makeStudent();

        $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            // The raw request value was interpolated straight into a CSS @page rule.
            'paper' => 'a4} body{display:none',
            'output_type' => 'preview',
        ])->assertSessionHasErrors('paper');
    }

    public function test_finance_roles_may_not_read_or_print_id_cards(): void
    {
        $this->makeSchool();
        $student = $this->makeStudent();

        foreach (['CASHIER', 'ACCOUNTANT'] as $role) {
            $this->actingAsRole($role);
            $this->get('/school/id-cards/students')->assertForbidden();
            $this->get('/school/id-cards/designs')->assertForbidden();
            $this->post('/school/id-cards/students/generate', ['student_ids' => [$student->id]])
                ->assertForbidden();
        }
    }

    /**
     * A teacher holds the role ability, so whether they may open the module is then a
     * per-user question answered by the admin's grants (EnsureModuleAllowed). Both halves
     * have to work: an ungranted teacher is refused, a granted one gets in.
     */
    public function test_a_teacher_needs_the_module_granted(): void
    {
        $this->makeSchool();
        $teacher = $this->actingAsRole('TEACHER');

        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([]));
        $this->get('/school/id-cards/students')->assertForbidden();

        ModuleAccess::saveUserMatrix(
            $teacher,
            Modules::expandGrants(['id_cards' => ['view', 'create']])
        );
        $this->get('/school/id-cards/students')->assertOk();
    }

    public function test_the_last_design_of_a_type_cannot_be_deleted(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $only = $this->template(['Student Name']);

        $this->delete('/school/id-cards/templates/' . $only)->assertSessionHas('error');
        $this->assertDatabaseHas('id_card_templates', ['id' => $only]);
    }

    public function test_a_new_design_with_no_fields_takes_the_standard_set(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        $this->post('/school/id-cards/templates/store', [
            'title' => 'Plain', 'card_type' => 'Student',
            'layout' => 'Vertical', 'bg_color' => '#123456',
        ])->assertRedirect();

        $row = DB::table('id_card_templates')->where('title', 'Plain')->first();
        $this->assertNotNull($row);
        $this->assertNotEmpty(json_decode($row->fields_json, true));
    }

    /**
     * `students.photo` holds a path relative to public/. The card looked for it under
     * public/uploads/<that path>, so the file was never found and every card fell back
     * to the holder's initial, however many students had a photo on file.
     */
    public function test_a_photo_on_file_is_printed(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        $dir = public_path('uploads/students');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $relative = 'uploads/students/idcard_test_' . uniqid() . '.png';
        file_put_contents(public_path($relative), base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='
        ));

        try {
            $student = $this->makeStudent(['first_name' => 'Ila', 'last_name' => 'Sen', 'photo' => $relative]);

            $html = $this->post('/school/id-cards/students/generate', [
                'student_ids' => [$student->id],
                'template_id' => $this->template(['Photo', 'Student Name']),
                'output_type' => 'preview',
            ])->assertOk()->content();

            $this->assertStringContainsString($relative, $html);
            $this->assertStringNotContainsString('uploads/uploads/', $html);
            $this->assertStringNotContainsString('<small>No photo</small>', $html);
        } finally {
            @unlink(public_path($relative));
        }
    }

    /** A student with no photo is told so, rather than shown an initial as a likeness. */
    public function test_a_missing_photo_is_stated(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $student = $this->makeStudent(['first_name' => 'Ila', 'last_name' => 'Sen']);

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            'template_id' => $this->template(['Photo', 'Student Name']),
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('<small>No photo</small>', $html);
    }

    /**
     * Imposition. 15 CR80 portrait cards at 10 mm margin and 3 mm gap fit 3 × 3 on A4,
     * so they take two sheets, and the page break goes BETWEEN sheets: `break-after:
     * always` on every sheet emitted one after the last one too, which with a zero
     * page margin reliably produced a trailing blank page on every print.
     */
    public function test_cards_are_imposed_across_sheets_without_a_trailing_break(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 2', 'A');
        $ids = [];
        for ($i = 0; $i < 15; $i++) {
            $ids[] = $this->makeStudent(['first_name' => 'S' . $i, 'last_name' => 'T'], $class, $section)->id;
        }

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => $ids,
            'template_id' => $this->template(['Student Name', 'Admission No']),
            'card_size' => 'cr80_portrait', 'paper' => 'a4', 'paper_orientation' => 'portrait',
            'margin_mm' => 10, 'gap_mm' => 3, 'cut_marks' => 1,
            'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertSame(2, substr_count($html, 'class="imp-page"'), 'nine cards per A4 sheet');
        $this->assertStringContainsString('3 &times; 3 = 9 per sheet', $html);
        $this->assertStringContainsString('.imp-page + .imp-page', $html);
        $this->assertStringNotContainsString('page-break-after: always', $html);
        // Background graphics off is the browser default and takes the coloured band
        // with it, so the sheet asks for exact colour and says so in the toolbar.
        $this->assertStringContainsString('print-color-adjust: exact', $html);
        $this->assertStringContainsString('Background graphics', $html);
    }

    /** A card that cannot fit the chosen paper says so instead of being clipped silently. */
    public function test_an_oversized_card_is_flagged(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $student = $this->makeStudent();

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            'template_id' => $this->template(['Student Name']),
            'card_size' => 'a6_landscape', 'paper' => 'a4', 'paper_orientation' => 'portrait',
            'margin_mm' => 40, 'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('does not fit', $html);
    }

    /** The landscape card used to lose its footer band into a third flex column. */
    public function test_a_landscape_card_keeps_its_footer(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $student = $this->makeStudent(['first_name' => 'Dev', 'last_name' => 'Roy']);

        $html = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$student->id],
            'template_id' => $this->template(['Student Name', 'Admission No', 'Barcode', 'Authorized Signature']),
            'card_size' => 'cr80_landscape', 'output_type' => 'preview',
        ])->assertOk()->content();

        $this->assertStringContainsString('erp-card is-landscape', $html);
        $this->assertStringContainsString('card-foot', $html);
        $this->assertStringContainsString('"foot foot"', $html);
        $this->assertStringContainsString('Authorized Signatory', $html);
    }

    /** The gallery shows what a design prints, and names a field nothing can fill. */
    public function test_the_designs_gallery_names_an_unfillable_field(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();
        $this->template(['Student Name', 'Library Code']);

        $html = $this->get('/school/id-cards/designs')->assertOk()->content();

        $this->assertStringContainsString('Nothing in the records answers Library Code', $html);
    }

    /**
     * The ZIP export, for a PVC card printer. Two people with no id number used to
     * collide on one filename and the second card silently replaced the first.
     */
    public function test_the_zip_export_holds_one_png_per_card(): void
    {
        if (!class_exists(\ZipArchive::class) || !function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('This PHP build has no ZIP or GD extension.');
        }

        $this->makeSchool();
        $this->actingAsAdmin();
        $a = $this->makeStudent(['first_name' => 'Ada', 'last_name' => 'Lo', 'admission_no' => 'ADM-A']);
        $b = $this->makeStudent(['first_name' => 'Bo', 'last_name' => 'Li', 'admission_no' => 'ADM-B']);

        $response = $this->post('/school/id-cards/students/generate', [
            'student_ids' => [$a->id, $b->id],
            'template_id' => $this->template(['Photo', 'Student Name', 'Admission No', 'Barcode']),
            'output_type' => 'images',
        ])->assertOk();

        $this->assertInstanceOf(
            \Symfony\Component\HttpFoundation\BinaryFileResponse::class,
            $response->baseResponse
        );
        $path = $response->baseResponse->getFile()->getPathname();

        try {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $this->assertSame(2, $zip->numFiles);
            $names = [$zip->getNameIndex(0), $zip->getNameIndex(1)];
            sort($names);
            $this->assertSame(['ID_Card_ADM-A.png', 'ID_Card_ADM-B.png'], $names);
            // A real PNG, not an empty or truncated buffer.
            $this->assertStringStartsWith("\x89PNG", $zip->getFromIndex(0));
            $zip->close();
        } finally {
            @unlink($path);
        }
    }

    public function test_code39_encodes_a_scannable_symbol(): void
    {
        $code = IdCard::code39('ADM-12');

        $this->assertNotNull($code);
        $this->assertSame('ADM-12', $code['text']);
        // Six characters plus the two '*' guards, nine elements each, with a narrow
        // inter-character gap between all eight.
        $this->assertCount(8 * 9 + 7, $code['bars']);
        $this->assertTrue($code['bars'][0]['dark'], 'a Code 39 symbol starts on a bar');
        $this->assertNull(IdCard::code39(null));
    }
}
