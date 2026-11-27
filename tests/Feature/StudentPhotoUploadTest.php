<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\School;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\AcademicSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class StudentPhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolClass $class;
    private Section $section;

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

        $this->class = SchoolClass::create([
            'school_id' => 1,
            'name' => 'Class X',
            'numeric_level' => 10,
        ]);

        $this->section = Section::create([
            'class_id' => $this->class->id,
            'name' => 'Section A',
            'capacity' => 40,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'SCHOOL_ADMIN',
            'school_id' => 1,
        ]);
    }

    public function test_student_admission_with_student_photo_upload()
    {
        $fakePhoto = UploadedFile::fake()->image('student_avatar.jpg', 300, 300);

        $payload = [
            'admission_no' => 'ADM-IMG-001',
            'roll_no' => '101',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Vivaan',
            'last_name' => 'Kapoor',
            'gender' => 'Male',
            'date_of_birth' => '2015-06-15',
            'father_name' => 'Raj Kapoor',
            'father_phone' => '9876543210',
            'photo' => $fakePhoto,
        ];

        $response = $this->actingAs($this->admin)->post('/school/students', $payload);
        $response->assertSessionHasNoErrors();

        $student = Student::where('admission_no', 'ADM-IMG-001')->first();
        $this->assertNotNull($student);
        $this->assertNotNull($student->photo);
        $this->assertStringStartsWith('uploads/students/student_', $student->photo);
        $this->assertFileExists(public_path($student->photo));

        // Clean up created file
        @unlink(public_path($student->photo));
    }

    public function test_student_admission_with_father_and_mother_photos()
    {
        $fatherPhoto = UploadedFile::fake()->image('father.jpg', 300, 300);
        $motherPhoto = UploadedFile::fake()->image('mother.png', 300, 300);

        $payload = [
            'admission_no' => 'ADM-IMG-002',
            'roll_no' => '102',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Aanya',
            'last_name' => 'Sharma',
            'gender' => 'Female',
            'date_of_birth' => '2016-04-10',
            'father_name' => 'Ramesh Sharma',
            'father_phone' => '9876543211',
            'mother_name' => 'Sunita Sharma',
            'mother_phone' => '9876543212',
            'father_photo' => $fatherPhoto,
            'mother_photo' => $motherPhoto,
        ];

        $response = $this->actingAs($this->admin)->post('/school/students', $payload);
        $response->assertSessionHasNoErrors();

        $student = Student::with('guardian')->where('admission_no', 'ADM-IMG-002')->first();
        $this->assertNotNull($student);
        $this->assertNotNull($student->guardian);
        $this->assertNotNull($student->guardian->father_photo);
        $this->assertNotNull($student->guardian->mother_photo);

        $this->assertStringStartsWith('uploads/guardians/father_', $student->guardian->father_photo);
        $this->assertStringStartsWith('uploads/guardians/mother_', $student->guardian->mother_photo);

        $this->assertFileExists(public_path($student->guardian->father_photo));
        $this->assertFileExists(public_path($student->guardian->mother_photo));

        // Clean up
        @unlink(public_path($student->guardian->father_photo));
        @unlink(public_path($student->guardian->mother_photo));
    }

    public function test_student_admission_with_base64_webcam_photo()
    {
        // 1x1 transparent PNG as base64 data URI
        $base64Image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $payload = [
            'admission_no' => 'ADM-IMG-003',
            'roll_no' => '103',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Ishaan',
            'last_name' => 'Verma',
            'gender' => 'Male',
            'date_of_birth' => '2015-08-20',
            'father_name' => 'Sunil Verma',
            'father_phone' => '9876543213',
            'photo_base64' => $base64Image,
        ];

        $response = $this->actingAs($this->admin)->post('/school/students', $payload);
        $response->assertSessionHasNoErrors();

        $student = Student::where('admission_no', 'ADM-IMG-003')->first();
        $this->assertNotNull($student);
        $this->assertNotNull($student->photo);
        $this->assertFileExists(public_path($student->photo));

        // Clean up
        @unlink(public_path($student->photo));
    }

    public function test_student_update_photo_replaces_old_photo_and_unlinks_previous_file()
    {
        $initialPhoto = UploadedFile::fake()->image('initial.jpg', 200, 200);

        $payload = [
            'admission_no' => 'ADM-IMG-004',
            'roll_no' => '104',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Diya',
            'last_name' => 'Mehta',
            'gender' => 'Female',
            'date_of_birth' => '2015-11-12',
            'father_name' => 'Anil Mehta',
            'father_phone' => '9876543214',
            'photo' => $initialPhoto,
        ];

        $this->actingAs($this->admin)->post('/school/students', $payload);
        $student = Student::where('admission_no', 'ADM-IMG-004')->first();
        $oldPhotoPath = $student->photo;
        $this->assertFileExists(public_path($oldPhotoPath));

        // Now update with a new replacement photo
        $newPhoto = UploadedFile::fake()->image('updated.png', 250, 250);
        $updatePayload = [
            'admission_no' => 'ADM-IMG-004',
            'roll_no' => '104',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Diya',
            'last_name' => 'Mehta',
            'gender' => 'Female',
            'date_of_birth' => '2015-11-12',
            'father_name' => 'Anil Mehta',
            'father_phone' => '9876543214',
            'photo' => $newPhoto,
        ];

        $response = $this->actingAs($this->admin)->put("/school/students/{$student->id}", $updatePayload);
        $response->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertNotEquals($oldPhotoPath, $student->photo);
        $this->assertFileExists(public_path($student->photo));
        // Verify that old photo was unlinked from disk!
        $this->assertFileDoesNotExist(public_path($oldPhotoPath));

        // Clean up
        @unlink(public_path($student->photo));
    }

    public function test_student_update_remove_photo_unlinks_file_and_nulls_column()
    {
        $initialPhoto = UploadedFile::fake()->image('to_remove.jpg', 200, 200);

        $payload = [
            'admission_no' => 'ADM-IMG-005',
            'roll_no' => '105',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Rohan',
            'last_name' => 'Gupta',
            'gender' => 'Male',
            'date_of_birth' => '2015-03-25',
            'father_name' => 'Sanjay Gupta',
            'father_phone' => '9876543215',
            'photo' => $initialPhoto,
        ];

        $this->actingAs($this->admin)->post('/school/students', $payload);
        $student = Student::where('admission_no', 'ADM-IMG-005')->first();
        $oldPhotoPath = $student->photo;
        $this->assertFileExists(public_path($oldPhotoPath));

        // Request removal of photo
        $updatePayload = [
            'admission_no' => 'ADM-IMG-005',
            'roll_no' => '105',
            'school_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'first_name' => 'Rohan',
            'last_name' => 'Gupta',
            'gender' => 'Male',
            'date_of_birth' => '2015-03-25',
            'father_name' => 'Sanjay Gupta',
            'father_phone' => '9876543215',
            'remove_photo' => 1,
        ];

        $response = $this->actingAs($this->admin)->put("/school/students/{$student->id}", $updatePayload);
        $response->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertNull($student->photo);
        $this->assertFileDoesNotExist(public_path($oldPhotoPath));
    }

    public function test_quick_photo_update_and_remove_endpoints()
    {
        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'ADM-IMG-006',
            'roll_no' => '106',
            'first_name' => 'Kavya',
            'gender' => 'Female',
            'dob' => '2015-07-07',
            'status' => 'active',
        ]);

        $newImage = UploadedFile::fake()->image('quick_pic.jpg', 200, 200);

        // 1. Quick photo upload
        $response = $this->actingAs($this->admin)
            ->postJson("/school/students/{$student->id}/quick-photo", [
                'photo_type' => 'student',
                'photo' => $newImage,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $student->refresh();
        $this->assertNotNull($student->photo);
        $this->assertFileExists(public_path($student->photo));

        // 2. Quick photo remove
        $removeResponse = $this->actingAs($this->admin)
            ->postJson("/school/students/{$student->id}/quick-photo", [
                'photo_type' => 'student',
                'remove' => 1,
            ]);

        $removeResponse->assertStatus(200);
        $removeResponse->assertJson(['success' => true]);

        $student->refresh();
        $this->assertNull($student->photo);
    }
}
