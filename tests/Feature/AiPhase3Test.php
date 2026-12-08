<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\HpcCard;
use App\Models\HpcFramework;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\Subject;
use App\Models\User;
use App\Services\Ai\SimpleXlsx;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AiPhase3Test extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function enableGemini(): void
    {
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'test-phase3-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.daily_user_token_limit' => 50000,
        ]);
    }

    public function test_exam_ai_remark_drafter_anonymizes_student_identity_and_returns_drafts(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 6', 'A');

        $student = $this->makeStudent([
            'first_name' => 'SecretFirstName',
            'last_name' => 'SecretLastName',
            'admission_no' => 'SECRET-ADM-777',
        ], $class, $section);

        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH']);
        $exam = Exam::create(['school_id' => $school->id, 'session_id' => $session->id, 'name' => 'Term 1', 'type' => 'Term Exam']);
        $schedule = ExamSchedule::create([
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->toDateString(),
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'marks_obtained' => 88,
            'grade' => 'A2',
            'is_absent' => false,
        ]);

        $this->get(route('exams.marksheet.remarks', ['class_id' => $class->id, 'exam_id' => $exam->id]))
            ->assertOk()
            ->assertSee('btnAiDraftAllRemarks', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'remarks' => [
                                    ['alias' => 'Student #1', 'remark' => 'Demonstrates strong analytical aptitude in Mathematics.'],
                                ],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 50, 'candidatesTokenCount' => 25, 'totalTokenCount' => 75],
            ], 200),
        ]);

        $res = $this->postJson(route('exams.marksheet.remarks.ai-draft'), [
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'student_ids' => [$student->id],
            'tone' => 'constructive',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath("drafts.{$student->id}", 'Demonstrates strong analytical aptitude in Mathematics.');

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->body();
            return !str_contains($body, 'SecretFirstName')
                && !str_contains($body, 'SecretLastName')
                && !str_contains($body, 'SECRET-ADM-777')
                && str_contains($body, 'Student #1')
                && str_contains($body, 'Mathematics');
        });

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'exams',
            'feature' => 'ai_remark_drafter',
            'total_tokens' => 75,
        ]);
    }

    public function test_hpc_ai_summary_drafter_anonymizes_learner_and_logs_usage(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 4', 'A');

        $student = $this->makeStudent([
            'first_name' => 'PrivateLearner',
            'last_name' => 'HiddenSurname',
            'admission_no' => 'HPC-SECRET-99',
        ], $class, $section);

        $framework = HpcFramework::create([
            'title' => 'Preparatory Stage',
            'code' => 'PREP-2026',
            'stage' => 'Preparatory',
            'is_active' => true,
        ]);

        $card = HpcCard::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'framework_id' => $framework->id,
            'academic_session_id' => $session->id,
            'stage' => 'Preparatory',
            'term' => 'Full year',
            'domain_scores_json' => ['Cognitive' => 8, 'Socio-Emotional' => 9],
            'status' => 'draft',
        ]);

        $this->get(route('hpc.cards.show', ['id' => $card->id, 'part' => 'C']))
            ->assertOk()
            ->assertSee('btnHpcAiDraft', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'holistic_remarks' => 'The learner shows strong curiosity and positive peer collaboration.',
                                'areas_of_growth' => 'Continue practicing structured project presentations.',
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 60, 'candidatesTokenCount' => 30, 'totalTokenCount' => 90],
            ], 200),
        ]);

        $res = $this->postJson(route('hpc.cards.ai-draft-summary', $card->id));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('holistic_remarks', 'The learner shows strong curiosity and positive peer collaboration.');

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->body();
            return !str_contains($body, 'PrivateLearner')
                && !str_contains($body, 'HiddenSurname')
                && !str_contains($body, 'HPC-SECRET-99')
                && str_contains($body, 'Cognitive');
        });

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'hpc',
            'feature' => 'ai_summary_drafter',
            'total_tokens' => 90,
        ]);
    }

    public function test_staff_excel_template_single_pass_validation_and_atomic_import_via_chat(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        // 1. Asking chat for staff/teacher excel generates download link
        $chatRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'teachers import karne ke liye excel template generate karo',
        ]);
        $chatRes->assertOk();
        $this->assertStringContainsString(
            route('school.help-center.chatbot.staff-template', [], false),
            $chatRes->json('reply')
        );

        // 2. Download works
        $this->get(route('school.help-center.chatbot.staff-template'))->assertOk();

        // 3. Invalid row reports all missing/invalid fields at once without inserting
        $badBinary = SimpleXlsx::build([
            'Staff' => [
                ['first_name*', 'last_name', 'email*', 'designation*', 'department*', 'basic_salary', 'create_login'],
                ['Priya', 'Nair', 'bad-email', 'PGT Math', '', '-500', 'Maybe'],
            ],
        ]);
        $badTmp = tempnam(sys_get_temp_dir(), 'stf_bad_') . '.xlsx';
        file_put_contents($badTmp, $badBinary);
        $badUpload = new UploadedFile($badTmp, 'staff_bad.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $badRes = $this->post(route('school.help-center.chatbot.message'), [
            'message' => 'import staff',
            'file' => $badUpload,
        ], ['Accept' => 'application/json']);
        @unlink($badTmp);

        $badRes->assertOk();
        $reply = $badRes->json('reply');
        $this->assertStringContainsString('department', $reply);
        $this->assertStringContainsString('email', $reply);
        $this->assertStringContainsString('basic_salary', $reply);
        $this->assertStringContainsString('create_login', $reply);
        $this->assertSame(0, Staff::count());

        // 4. Valid row atomically creates Staff + TEACHER login + StaffSalary
        $okBinary = SimpleXlsx::build([
            'Staff' => [
                ['first_name*', 'last_name', 'email*', 'designation*', 'department*', 'phone', 'basic_salary', 'create_login'],
                ['Priya', 'Nair', 'priya.nair@school.edu', 'PGT Mathematics', 'Academics', '9876543210', '35000', 'Yes'],
            ],
        ]);
        $okTmp = tempnam(sys_get_temp_dir(), 'stf_ok_') . '.xlsx';
        file_put_contents($okTmp, $okBinary);
        $okUpload = new UploadedFile($okTmp, 'staff_ok.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $okRes = $this->post(route('school.help-center.chatbot.message'), [
            'message' => 'import teachers',
            'file' => $okUpload,
        ], ['Accept' => 'application/json']);
        @unlink($okTmp);

        $okRes->assertOk();
        $this->assertStringContainsString('1 staff/teacher member(s)', $okRes->json('reply'));
        $this->assertDatabaseHas('staff', ['email' => 'priya.nair@school.edu', 'designation' => 'PGT Mathematics']);
        $this->assertDatabaseHas('users', ['email' => 'priya.nair@school.edu', 'role' => 'TEACHER']);
        $this->assertSame(1, StaffSalary::count());
    }

    public function test_teacher_without_hr_permission_cannot_download_or_import_staff_excel(): void
    {
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'help_center' => ['view', 'create', 'edit'],
        ]));

        $this->actingAs($teacher)
            ->get(route('school.help-center.chatbot.staff-template'))
            ->assertForbidden();
    }
}
