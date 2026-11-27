<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\AcademicSession;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentAdmissionWizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

        School::firstOrCreate(['id' => 1], [
            'name' => 'Demo Public School',
            'code' => 'DEMO',
            'email' => 'admin@school.com',
            'phone' => '9876543210',
            'address' => 'Test Address',
        ]);

        AcademicSession::firstOrCreate(['id' => 1], [
            'school_id' => 1,
            'name' => '2026-2027',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $cls = SchoolClass::create([
            'school_id' => 1,
            'name' => 'Class X',
            'numeric_level' => 10,
        ]);

        Section::create([
            'class_id' => $cls->id,
            'name' => 'Section A',
            'capacity' => 40,
        ]);
    }

    public function test_admission_page_loads_successfully()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $response = $this->actingAs($admin)->get('/school/students/create');
        $response->assertStatus(200);
        $response->assertSee('Student Admission');
        $response->assertSee('Academic Enrollment Details');
        $response->assertSee('Candidate Personal Profile');
        $response->assertSee('Parent');
        $response->assertSee('Assign Fee Groups');
    }

    public function test_generate_numbers_endpoint()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        
        $res = $this->actingAs($admin)->getJson('/school/students/generate-numbers?type=admission');
        $res->assertStatus(200);
        $res->assertJsonStructure(['admission_no']);

        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();
        $res2 = $this->actingAs($admin)->getJson("/school/students/generate-numbers?type=roll&class_id={$cls->id}&section_id={$sec->id}");
        $res2->assertStatus(200);
        $res2->assertJsonStructure(['roll_no']);
    }

    public function test_field_check_endpoint()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);

        $res = $this->actingAs($admin)->getJson('/school/students/field-check?field=admission_no&value=UNIQUE_ADM_' . time());
        $res->assertStatus(200);
        $res->assertJson(['status' => 'ok']);
    }

    public function test_search_parents_endpoint()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);

        $res = $this->actingAs($admin)->getJson('/school/search-parents?q=');
        $res->assertStatus(200);
        $res->assertJsonStructure(['results']);
    }

    public function test_store_student_with_all_wireframe_fields_and_accounts()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $postData = [
            'admission_no' => 'ADM_TEST_WIZARD_01',
            'roll_no' => '101',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'admission_date' => '2026-11-15',
            'first_name' => 'Aarav',
            'middle_name' => 'K',
            'last_name' => 'Kapoor',
            'gender' => 'Male',
            'date_of_birth' => '2016-05-10',
            'blood_group' => 'B+',
            'religion' => 'Hindu',
            'national_id_number' => '123498761234',
            'mother_tongue' => 'Hindi',
            'place_of_birth' => 'Delhi',
            'nationality' => 'Indian',
            'student_phone' => '9876500000',
            'student_email' => 'aarav.student@school.test',
            'previous_school_details' => 'St. Xavier School, TC #4521',
            'opening_due_balance' => '2500.00',
            'parent_type' => 'new',
            'guardian_is' => 'father',
            'father_name' => 'Sunil Kapoor',
            'father_middle_name' => 'Kumar',
            'father_phone' => '9811100000',
            'father_occupation' => 'Architect',
            'father_qualification' => 'B.Arch',
            'father_aadhaar' => '889977665544',
            'mother_name' => 'Anjali Kapoor',
            'mother_phone' => '9822200000',
            'mother_occupation' => 'Educator',
            'parent_email' => 'kapoor.parent@school.test',
            'emergency_contact_name' => 'Ramesh Kapoor',
            'emergency_contact_phone' => '9833300000',
            'current_address' => 'Flat 101, Green Heights, Delhi',
            'permanent_address' => 'House 45, Heritage Enclave, Jaipur',
            'height' => '132.5',
            'weight' => '29.0',
            'medical_history' => 'No known allergies. Cleared for sports.',
            'bank_name' => 'State Bank of India',
            'bank_account_no' => '20192837465',
            'ifsc_code' => 'SBIN0001234',
            'custom_fields' => [
                'citizenship_no' => 'CIT-2026-001',
                'cnic' => 'CNIC-9901',
                'extra_field' => 'Bus Stop 3',
            ],
        ];

        $res = $this->actingAs($admin)->postJson('/school/students', $postData);
        $res->assertStatus(200);
        $res->assertJsonFragment(['status' => 200]);

        // Verify Student in Database
        $this->assertDatabaseHas('students', [
            'admission_no' => 'ADM_TEST_WIZARD_01',
            'first_name' => 'Aarav',
            'middle_name' => 'K',
            'student_email' => 'aarav.student@school.test',
            'bank_name' => 'State Bank of India',
            'opening_due_balance' => 2500.00,
        ]);
        $createdStudent = \App\Models\Student::where('admission_no', 'ADM_TEST_WIZARD_01')->first();
        $this->assertNotNull($createdStudent);
        $this->assertEquals('123498761234', $createdStudent->national_id_number);

        // Verify Guardian in Database
        $this->assertDatabaseHas('guardians', [
            'father_name' => 'Sunil Kapoor',
            'father_phone' => '9811100000',
            'mother_name' => 'Anjali Kapoor',
            'parent_email' => 'kapoor.parent@school.test',
        ]);

        // Verify Student & Parent User Provisioning
        $this->assertDatabaseHas('users', [
            'email' => 'aarav.student@school.test',
            'role' => 'STUDENT',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'kapoor.parent@school.test',
            'role' => 'PARENT',
        ]);

        // Verify Profile Page Shows All Data
        $student = \App\Models\Student::where('admission_no', 'ADM_TEST_WIZARD_01')->first();
        $profileRes = $this->actingAs($admin)->get("/school/students/{$student->id}");
        $profileRes->assertStatus(200);
        $profileRes->assertSee('Aarav');
        $profileRes->assertSee('•••• •••• 1234');
        $profileRes->assertSee('Sunil Kapoor');
        $profileRes->assertSee('State Bank of India');
        $profileRes->assertSee('CIT-2026-001');
    }

    public function test_store_sibling_linkage()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        // 1. First student & guardian
        $firstStudent = \App\Models\Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_SIBLING_01',
            'roll_no' => '201',
            'first_name' => 'Kavya',
            'last_name' => 'Mehta',
            'gender' => 'Female',
            'dob' => '2015-02-14',
        ]);

        $parent = \App\Models\Guardian::create([
            'student_id' => $firstStudent->id,
            'father_name' => 'Anil Mehta',
            'father_phone' => '9844411122',
            'mother_name' => 'Pooja Mehta',
            'parent_email' => 'anil.mehta@test.com',
            'guardian_address' => '12 Park Avenue, Mumbai',
        ]);

        // 2. Second student admitted as sibling with parent_type = existing
        $siblingData = [
            'admission_no' => 'ADM_SIBLING_02',
            'roll_no' => '202',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'admission_date' => '2026-11-15',
            'first_name' => 'Rohan',
            'last_name' => 'Mehta',
            'gender' => 'Male',
            'date_of_birth' => '2018-08-20',
            'parent_type' => 'existing',
            'existing_parent_id' => $parent->id,
        ];

        $res = $this->actingAs($admin)->postJson('/school/students', $siblingData);
        $res->assertStatus(200);

        // Check new student linked with same parent account
        $sibling = \App\Models\Student::where('admission_no', 'ADM_SIBLING_02')->first();
        $this->assertNotNull($sibling);
        $siblingGuardian = $sibling->guardian;
        $this->assertNotNull($siblingGuardian);
        $this->assertEquals('Anil Mehta', $siblingGuardian->father_name);
        $this->assertEquals('9844411122', $siblingGuardian->father_phone);
        $this->assertEquals($parent->id, $siblingGuardian->parent_account_id);
    }

    public function test_duplicate_roll_number_in_same_class_and_section_is_rejected()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        // Admit first student with roll_no 15
        $first = [
            'admission_no' => 'ADM_ROLL_TEST_01',
            'roll_no' => '15',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Rahul',
            'gender' => 'Male',
            'date_of_birth' => '2016-01-01',
            'parent_type' => 'new',
            'father_name' => 'Mr. Sharma',
            'father_phone' => '9998887771',
        ];
        $res1 = $this->actingAs($admin)->postJson('/school/students', $first);
        $res1->assertStatus(200);

        // Admit second student with same roll_no 15 in same class & section
        $second = [
            'admission_no' => 'ADM_ROLL_TEST_02',
            'roll_no' => '15',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Rohan',
            'gender' => 'Male',
            'date_of_birth' => '2016-02-02',
            'parent_type' => 'new',
            'father_name' => 'Mr. Verma',
            'father_phone' => '9998887772',
        ];
        $res2 = $this->actingAs($admin)->postJson('/school/students', $second);
        $res2->assertStatus(422);
        $res2->assertJsonValidationErrors(['roll_no']);

        // Check fieldCheck endpoint also returns 'taken' for this roll_no
        $checkRes = $this->actingAs($admin)->getJson("/school/students/field-check?field=roll_no&value=15&class_id={$cls->id}&section_id={$sec->id}");
        $checkRes->assertStatus(200);
        $checkRes->assertJson(['status' => 'taken']);
    }

    public function test_opening_due_balance_creates_fee_allocation_and_ledger_entry()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $postData = [
            'admission_no' => 'ADM_OPENING_DUE_01',
            'roll_no' => '88',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Kunal',
            'gender' => 'Male',
            'date_of_birth' => '2015-06-15',
            'parent_type' => 'new',
            'father_name' => 'Rajesh',
            'father_phone' => '9877700011',
            'opening_due_balance' => 4500.00,
        ];

        $res = $this->actingAs($admin)->postJson('/school/students', $postData);
        $res->assertStatus(200);

        $student = \App\Models\Student::where('admission_no', 'ADM_OPENING_DUE_01')->first();
        $this->assertNotNull($student);

        // Verify fee allocation was generated
        $allocation = \App\Models\StudentFeeAllocation::where('student_id', $student->id)->first();
        $this->assertNotNull($allocation, 'Opening due balance fee allocation should be created.');
        $this->assertEquals(4500.00, (float)$allocation->final_amount);
        $this->assertEquals(\App\Models\StudentFeeAllocation::STATUS_UNPAID, $allocation->status);
        $this->assertTrue((bool)$allocation->feeMaster->is_arrears);

        // Verify fee ledger entry was recorded
        $ledger = \App\Models\FeeLedgerEntry::where('allocation_id', $allocation->id)->first();
        $this->assertNotNull($ledger, 'Fee ledger entry should be recorded for opening due balance.');
        $this->assertEquals(4500.00, (float)$ledger->delta_final);
    }

    public function test_user_accounts_have_must_change_password_flag()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $postData = [
            'admission_no' => 'ADM_PWD_FLAG_01',
            'roll_no' => '99',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Meera',
            'gender' => 'Female',
            'date_of_birth' => '2017-03-22',
            'student_email' => 'meera.pwd@school.test',
            'parent_type' => 'new',
            'father_name' => 'Ravi',
            'father_phone' => '9888800022',
            'parent_email' => 'ravi.pwd@school.test',
        ];

        $res = $this->actingAs($admin)->postJson('/school/students', $postData);
        $res->assertStatus(200);

        $studentUser = User::where('email', 'meera.pwd@school.test')->first();
        $this->assertNotNull($studentUser);
        $this->assertTrue((bool)$studentUser->must_change_password);

        $parentUser = User::where('email', 'ravi.pwd@school.test')->first();
        $this->assertNotNull($parentUser);
        $this->assertTrue((bool)$parentUser->must_change_password);
    }

    public function test_uploaded_documents_are_stored_privately_and_downloadable()
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $file = \Illuminate\Http\UploadedFile::fake()->create('birth_certificate.pdf', 500, 'application/pdf');

        $postData = [
            'admission_no' => 'ADM_DOC_TEST_01',
            'roll_no' => '77',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Divya',
            'gender' => 'Female',
            'date_of_birth' => '2016-09-09',
            'parent_type' => 'new',
            'father_name' => 'Naresh',
            'father_phone' => '9866600033',
            'documents' => [
                [
                    'name' => 'Birth Certificate',
                    'file' => $file,
                ]
            ],
        ];

        $res = $this->actingAs($admin)->post('/school/students', $postData);
        $res->assertStatus(302);

        $student = \App\Models\Student::where('admission_no', 'ADM_DOC_TEST_01')->first();
        $doc = \App\Models\StudentDocument::where('student_id', $student->id)->first();
        $this->assertNotNull($doc);

        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($doc->file_path);

        // Download document through authenticated route
        $downloadRes = $this->actingAs($admin)->get("/school/students/documents/{$doc->id}/download");
        $downloadRes->assertStatus(200);
    }

    public function test_atomic_admission_number_generator()
    {
        $generator = app(\App\Services\Students\AdmissionNumberGenerator::class);
        $p1 = $generator->preview();
        $this->assertNotEmpty($p1);

        $claimed = $generator->claimNext();
        $this->assertEquals($p1, $claimed);

        $p2 = $generator->preview();
        $this->assertNotEquals($claimed, $p2);
    }
}
