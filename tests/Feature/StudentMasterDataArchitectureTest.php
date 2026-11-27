<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\StudentEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentMasterDataArchitectureTest extends TestCase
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
            'name' => 'Class IX',
            'numeric_level' => 9,
        ]);

        Section::create([
            'class_id' => $cls->id,
            'name' => 'Section A',
            'capacity' => 40,
        ]);

        Section::create([
            'class_id' => $cls->id,
            'name' => 'Section B',
            'capacity' => 40,
        ]);
    }

    public function test_student_edit_view_loads_with_existing_data()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'YISADM20269999',
            'roll_no' => '33',
            'first_name' => 'Ishaan',
            'last_name' => 'Awasthi',
            'gender' => 'Male',
            'dob' => '2016-04-12',
            'national_id_number' => '998877665544',
            'bank_name' => 'HDFC Bank',
            'bank_account_no' => '50100234567890',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'session_id' => 1,
            'class_id' => $cls->id,
            'section_id' => $sec->id,
            'enrolled_at' => '2026-04-01',
        ]);

        Guardian::create([
            'student_id' => $student->id,
            'father_name' => 'Nandkishore Awasthi',
            'father_phone' => '9812345678',
        ]);

        $res = $this->actingAs($admin)->get("/school/students/{$student->id}/edit");
        $res->assertStatus(200);
        $res->assertSee('Edit Student Record');
        $res->assertSee('Ishaan');
        $res->assertSee('YISADM20269999');
        $res->assertSee('Nandkishore Awasthi');
    }

    public function test_student_update_modifies_details_and_handles_roll_uniqueness()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $secA = Section::where('class_id', $cls->id)->where('name', 'Section A')->first();
        $secB = Section::where('class_id', $cls->id)->where('name', 'Section B')->first();

        // Student 1
        $st1 = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_ST_01',
            'roll_no' => '10',
            'first_name' => 'Priya',
            'gender' => 'Female',
            'dob' => '2016-01-01',
        ]);
        StudentEnrollment::create([
            'student_id' => $st1->id,
            'session_id' => 1,
            'class_id' => $cls->id,
            'section_id' => $secA->id,
        ]);
        Guardian::create(['student_id' => $st1->id, 'father_name' => 'Mr. P', 'father_phone' => '9111100000']);

        // Student 2 in same section
        $st2 = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_ST_02',
            'roll_no' => '20',
            'first_name' => 'Rohan',
            'gender' => 'Male',
            'dob' => '2016-02-02',
        ]);
        StudentEnrollment::create([
            'student_id' => $st2->id,
            'session_id' => 1,
            'class_id' => $cls->id,
            'section_id' => $secA->id,
        ]);
        Guardian::create(['student_id' => $st2->id, 'father_name' => 'Mr. R', 'father_phone' => '9222200000']);

        // Update Student 2 with new valid name & phone
        $updateData = [
            'admission_no' => 'ADM_ST_02',
            'roll_no' => '25',
            'school_class_id' => $cls->id,
            'section_id' => $secA->id,
            'first_name' => 'Rohan Kumar',
            'gender' => 'Male',
            'date_of_birth' => '2016-02-02',
            'father_name' => 'Mr. R Verma',
            'father_phone' => '9222211111',
        ];
        $res = $this->actingAs($admin)->putJson("/school/students/{$st2->id}", $updateData);
        $res->assertStatus(200);

        $st2->refresh();
        $this->assertEquals('Rohan Kumar', $st2->first_name);
        $this->assertEquals('25', $st2->roll_no);
        $this->assertEquals('9222211111', $st2->guardian->father_phone);

        // Attempt to update Student 2 with Student 1's roll_no (10) in Section A -> Rejected!
        $collisionData = $updateData;
        $collisionData['roll_no'] = '10';
        $collisionRes = $this->actingAs($admin)->putJson("/school/students/{$st2->id}", $collisionData);
        $collisionRes->assertStatus(422);
        $collisionRes->assertJsonValidationErrors(['roll_no']);

        // But changing Student 2 to Section B with roll_no 10 -> Allowed!
        $secBData = $updateData;
        $secBData['section_id'] = $secB->id;
        $secBData['roll_no'] = '10';
        $secBRes = $this->actingAs($admin)->putJson("/school/students/{$st2->id}", $secBData);
        $secBRes->assertStatus(200);
    }

    public function test_sibling_synchronization_when_guardian_details_are_updated()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        // Child 1
        $child1 = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_SIB_A',
            'roll_no' => '01',
            'first_name' => 'Aarav',
            'last_name' => 'Gupta',
            'gender' => 'Male',
            'dob' => '2015-05-05',
        ]);
        StudentEnrollment::create(['student_id' => $child1->id, 'session_id' => 1, 'class_id' => $cls->id, 'section_id' => $sec->id]);
        $g1 = Guardian::create([
            'student_id' => $child1->id,
            'parent_account_id' => 100,
            'father_name' => 'Vikram Gupta',
            'father_phone' => '9988776600',
            'guardian_address' => 'Old Address, Sector 12',
        ]);

        // Child 2 (Sibling sharing parent_account_id = 100)
        $child2 = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_SIB_B',
            'roll_no' => '02',
            'first_name' => 'Ananya',
            'last_name' => 'Gupta',
            'gender' => 'Female',
            'dob' => '2017-07-07',
        ]);
        StudentEnrollment::create(['student_id' => $child2->id, 'session_id' => 1, 'class_id' => $cls->id, 'section_id' => $sec->id]);
        $g2 = Guardian::create([
            'student_id' => $child2->id,
            'parent_account_id' => 100,
            'father_name' => 'Vikram Gupta',
            'father_phone' => '9988776600',
            'guardian_address' => 'Old Address, Sector 12',
        ]);

        // Verify siblings relation
        $this->assertCount(1, $child1->siblings());
        $this->assertEquals($child2->id, $child1->siblings()->first()->id);

        // Update Child 1's guardian address and phone
        $updateData = [
            'admission_no' => 'ADM_SIB_A',
            'roll_no' => '01',
            'school_class_id' => $cls->id,
            'section_id' => $sec->id,
            'first_name' => 'Aarav',
            'gender' => 'Male',
            'date_of_birth' => '2015-05-05',
            'father_name' => 'Vikram Gupta',
            'father_phone' => '9988779999', // New phone
            'guardian_address' => 'New Villa 45, Green Park', // New address
        ];
        $res = $this->actingAs($admin)->putJson("/school/students/{$child1->id}", $updateData);
        $res->assertStatus(200);

        // Assert Child 2's guardian record was automatically synced!
        $g2->refresh();
        $this->assertEquals('9988779999', $g2->father_phone);
        $this->assertEquals('New Villa 45, Green Park', $g2->guardian_address);
    }

    public function test_soft_delete_cascade_sets_inactive_and_deactivates_user_account()
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_DEL_01',
            'roll_no' => '50',
            'first_name' => 'Karan',
            'gender' => 'Male',
            'dob' => '2016-08-18',
            'student_email' => 'karan.sis@school.test',
            'status' => 'active',
        ]);
        StudentEnrollment::create(['student_id' => $student->id, 'session_id' => 1, 'class_id' => $cls->id, 'section_id' => $sec->id]);

        $stUser = User::create([
            'name' => 'Karan',
            'email' => 'karan.sis@school.test',
            'password' => bcrypt('secret'),
            'role' => 'STUDENT',
            'school_id' => 1,
            'email_verified_at' => now(),
        ]);

        // Delete student
        $res = $this->actingAs($admin)->delete("/school/students/{$student->id}");
        $res->assertRedirect(route('students.index'));

        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $studentWithTrashed = Student::withTrashed()->find($student->id);
        $this->assertEquals('inactive', $studentWithTrashed->status);

        // Verify User Account was deactivated
        $stUser->refresh();
        $this->assertNull($stUser->email_verified_at);

        // Restore student
        $restoreRes = $this->actingAs($admin)->post("/school/students/{$student->id}/restore");
        $restoreRes->assertStatus(302);

        $studentWithTrashed->refresh();
        $this->assertNull($studentWithTrashed->deleted_at);
        $this->assertEquals('active', $studentWithTrashed->status);

        $stUser->refresh();
        $this->assertNotNull($stUser->email_verified_at);
    }

    public function test_masked_pii_accessors_protect_aadhaar_and_bank_details()
    {
        $student = new Student([
            'national_id_number' => '123456789012',
            'bank_account_no' => '98765432109876',
        ]);

        $guardian = new Guardian([
            'father_aadhaar' => '444455556666',
            'mother_aadhaar' => '111122223333',
        ]);

        $this->assertEquals('•••• •••• 9012', $student->masked_national_id);
        $this->assertEquals('••••••••••9876', $student->masked_bank_account);
        $this->assertEquals('•••• •••• 6666', $guardian->masked_father_aadhaar);
        $this->assertEquals('•••• •••• 3333', $guardian->masked_mother_aadhaar);
    }

    public function test_enrollments_unique_constraint_prevents_duplicate_active_enrollments()
    {
        $cls = SchoolClass::first();
        $sec = Section::where('class_id', $cls->id)->first();

        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM_UNIQ_ENR_01',
            'roll_no' => '99',
            'first_name' => 'Aryan',
            'gender' => 'Male',
            'dob' => '2016-10-10',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'session_id' => 1,
            'class_id' => $cls->id,
            'section_id' => $sec->id,
        ]);

        // Attempting to insert a duplicate enrollment for the same student and same session must throw QueryException
        $this->expectException(\Illuminate\Database\QueryException::class);
        StudentEnrollment::create([
            'student_id' => $student->id,
            'session_id' => 1,
            'class_id' => $cls->id,
            'section_id' => $sec->id,
        ]);
    }
}
