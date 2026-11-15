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
}
