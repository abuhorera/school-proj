<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Ai\SimpleXlsx;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class StudentExcelAiImportTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    public function test_chat_returns_downloadable_excel_template_link_and_generates_valid_xlsx(): void
    {
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 5', 'A');
        $this->makeSession();

        // Asking AI for student import Excel file returns download link
        $chatRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'excel me students data import karne ke liye file generate karo',
        ]);

        $chatRes->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString(
            route('school.help-center.chatbot.student-template', [], false),
            $chatRes->json('reply')
        );

        // Downloading the template produces a valid .xlsx workbook containing headers & classes
        $dlRes = $this->get(route('school.help-center.chatbot.student-template'));
        $dlRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $dlRes->headers->get('Content-Type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
        file_put_contents($tmp, $dlRes->getContent());
        $rows = SimpleXlsx::readRows($tmp, 'xlsx');
        @unlink($tmp);

        $this->assertNotEmpty($rows);
        $this->assertContains('first_name*', $rows[0]);
        $this->assertContains('class_name*', $rows[0]);
        $this->assertContains('father_phone*', $rows[0]);
        $this->assertNotNull($class);
        $this->assertNotNull($section);
    }

    public function test_uploading_xlsx_with_missing_required_fields_reports_exact_missing_columns_and_inserts_nothing(): void
    {
        $this->actingAsAdmin();
        $this->makeClassWithSection('Class 5', 'A');
        $this->makeSession();

        $binary = SimpleXlsx::build([
            'Students' => [
                ['first_name*', 'last_name', 'class_name*', 'section_name*', 'roll_no*', 'gender*', 'date_of_birth*', 'father_name*', 'father_phone*'],
                ['Aarav', 'Sharma', '', 'A', '1', 'Male', '2015-08-14', 'Rajesh Sharma', ''],
            ],
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'imp_') . '.xlsx';
        file_put_contents($tmp, $binary);
        $uploaded = new UploadedFile($tmp, 'students_missing.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->post(route('school.help-center.chatbot.message'), [
            'message' => 'import these students',
            'file' => $uploaded,
        ], ['Accept' => 'application/json']);

        @unlink($tmp);

        $res->assertOk()->assertJsonPath('success', true);
        $reply = $res->json('reply');
        $this->assertStringContainsString('Row 2', $reply);
        $this->assertStringContainsString('class_name', $reply);
        $this->assertStringContainsString('father_phone', $reply);
        $this->assertSame(0, Student::count(), 'No students may be imported when required fields are missing');
    }

    public function test_uploading_xlsx_reports_all_invalid_and_missing_fields_across_same_row_in_one_pass(): void
    {
        $this->actingAsAdmin();
        $this->makeClassWithSection('Class 5', 'A');
        $this->makeSession();

        $binary = SimpleXlsx::build([
            'Students' => [
                ['first_name*', 'last_name', 'class_name*', 'section_name*', 'roll_no*', 'gender*', 'date_of_birth*', 'father_name*', 'father_phone*', 'parent_email'],
                ['Aarav', 'Sharma', 'Class 5', 'Z', '1', 'Boy', 'bad-date', 'Rajesh', '', 'not-an-email'],
            ],
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'imp_multi_') . '.xlsx';
        file_put_contents($tmp, $binary);
        $uploaded = new UploadedFile($tmp, 'students_multi_err.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->post(route('school.help-center.chatbot.message'), [
            'message' => 'import these students',
            'file' => $uploaded,
        ], ['Accept' => 'application/json']);

        @unlink($tmp);

        $res->assertOk()->assertJsonPath('success', true);
        $reply = $res->json('reply');
        $this->assertStringContainsString('father_phone', $reply);
        $this->assertStringContainsString('section_name', $reply);
        $this->assertStringContainsString('gender', $reply);
        $this->assertStringContainsString('date_of_birth', $reply);
        $this->assertStringContainsString('parent_email', $reply);
        $this->assertStringContainsString('Sahi Data Format Guide', $reply);
        $this->assertSame(0, Student::count());
    }

    public function test_uploading_valid_xlsx_imports_students_guardians_and_enrollments_into_database(): void
    {
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 5', 'A');
        $session = $this->makeSession();

        $binary = SimpleXlsx::build([
            'Students' => [
                ['first_name*', 'last_name', 'class_name*', 'section_name*', 'roll_no*', 'gender*', 'date_of_birth*', 'father_name*', 'father_phone*', 'admission_no', 'mother_name', 'parent_email', 'address'],
                ['Aarav', 'Sharma', 'Class 5', 'A', '1', 'Male', '2015-08-14', 'Rajesh Sharma', '9876543210', '', 'Meena Sharma', '', 'Jaipur'],
                ['Ananya', 'Verma', 'Class 5', 'A', '2', 'Female', '2015-11-02', 'Suresh Verma', '9876501234', 'ADM-CUSTOM-99', '', '', 'Delhi'],
            ],
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'imp_ok_') . '.xlsx';
        file_put_contents($tmp, $binary);
        $uploaded = new UploadedFile($tmp, 'students_valid.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->post(route('school.help-center.chatbot.message'), [
            'message' => 'import these students into database',
            'file' => $uploaded,
        ], ['Accept' => 'application/json']);

        @unlink($tmp);

        $res->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('2 student(s)', $res->json('reply'));

        $this->assertSame(2, Student::count());
        $this->assertSame(2, Guardian::count());
        $this->assertSame(2, StudentEnrollment::where('class_id', $class->id)->where('section_id', $section->id)->where('session_id', $session->id)->count());

        $this->assertDatabaseHas('students', [
            'first_name' => 'Ananya',
            'admission_no' => 'ADM-CUSTOM-99',
            'roll_no' => '2',
        ]);
        $this->assertDatabaseHas('guardians', [
            'father_name' => 'Rajesh Sharma',
            'father_phone' => '9876543210',
        ]);
    }

    public function test_teacher_without_student_create_permission_cannot_import_or_download_template(): void
    {
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'help_center' => ['view', 'create', 'edit'],
            'students' => ['view'],
        ]));

        $this->actingAs($teacher)
            ->get(route('school.help-center.chatbot.student-template'))
            ->assertForbidden();

        $binary = SimpleXlsx::build([
            'Students' => [
                ['first_name*', 'class_name*', 'section_name*', 'roll_no*', 'gender*', 'date_of_birth*', 'father_name*', 'father_phone*'],
                ['Test', 'Class 5', 'A', '1', 'Male', '2015-01-01', 'Parent', '9000000000'],
            ],
        ]);
        $tmp = tempnam(sys_get_temp_dir(), 'imp_deny_') . '.xlsx';
        file_put_contents($tmp, $binary);
        $uploaded = new UploadedFile($tmp, 'deny.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->actingAs($teacher)->post(route('school.help-center.chatbot.message'), [
            'message' => 'import',
            'file' => $uploaded,
        ], ['Accept' => 'application/json']);
        @unlink($tmp);

        $res->assertOk();
        $this->assertStringContainsString('permission nahi hai', $res->json('reply'));
        $this->assertSame(0, Student::count());
    }

    public function test_chat_ui_renders_file_upload_input(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('erp-floating-ai-file', false)
            ->assertSee('erp-floating-attach-btn', false);

        $this->get(route('school.help-center.chatbot'))
            ->assertOk()
            ->assertSee('chat-file-input', false);
    }
}
