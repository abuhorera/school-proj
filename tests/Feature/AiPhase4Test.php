<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AiPhase4Test extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function enableGemini(): void
    {
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'test-phase4-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.daily_user_token_limit' => 50000,
        ]);
    }

    public function test_survey_ai_sentiment_summarizer_scrubs_pii_and_logs_usage(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();

        $survey = Survey::create([
            'school_id' => 1,
            'academic_session_id' => 1,
            'created_by' => $admin->id,
            'title' => 'Parent Feedback Survey 2026',
            'access_token' => 'tok-phase4-survey-1',
            'kind' => 'survey',
            'status' => 'published',
            'invited_count' => 10,
            'responses_count' => 1,
        ]);

        $q1 = SurveyQuestion::create([
            'survey_id' => $survey->id,
            'order_num' => 1,
            'question_text' => 'Rate campus cleanliness',
            'question_type' => 'rating_scale',
            'scale_min' => 1,
            'scale_max' => 5,
        ]);

        $q2 = SurveyQuestion::create([
            'survey_id' => $survey->id,
            'order_num' => 2,
            'question_text' => 'Any suggestions for improvement?',
            'question_type' => 'paragraph',
        ]);

        $response = SurveyResponse::create([
            'survey_id' => $survey->id,
            'user_id' => $admin->id,
            'respondent_name' => 'SecretRespondentName',
            'respondent_role' => 'Parent',
            'device_ip' => '192.168.1.99',
            'submitted_at' => now(),
        ]);

        SurveyAnswer::create([
            'response_id' => $response->id,
            'question_id' => $q1->id,
            'numeric_value' => 4,
        ]);

        SurveyAnswer::create([
            'response_id' => $response->id,
            'question_id' => $q2->id,
            'answer_text' => 'Bus route is punctual! Reach me at +91 9876543210 or parent.secret@example.com for timing ideas.',
        ]);

        $this->get(route('survey.report', $survey->id))
            ->assertOk()
            ->assertSee('aiSummarizeSurveyBtn', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'overall_sentiment' => 'positive',
                                'sentiment_score' => 84,
                                'executive_summary' => 'Parents appreciate bus punctuality and campus standards.',
                                'key_themes' => [
                                    ['theme' => 'Transport Timing', 'sentiment' => 'positive', 'note' => 'Bus service praised with minor timing ideas.'],
                                ],
                                'praise_highlights' => ['Punctual school bus route'],
                                'concern_areas' => ['Share minor timing suggestions clearly'],
                                'action_items' => ['Review transport route timing schedule with coordinators'],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 60, 'candidatesTokenCount' => 30, 'totalTokenCount' => 90],
            ], 200),
        ]);

        $res = $this->postJson(route('survey.report.ai-summarize', $survey->id));

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.overall_sentiment', 'positive')
            ->assertJsonPath('summary.sentiment_score', 84);

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->body();
            return !str_contains($body, '9876543210')
                && !str_contains($body, 'parent.secret@example.com')
                && !str_contains($body, 'SecretRespondentName')
                && !str_contains($body, '192.168.1.99');
        });

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'surveys',
            'feature' => 'survey_sentiment_summary',
            'status' => 'success',
        ]);
    }

    public function test_survey_ai_summarizer_blocks_unauthorized_teacher(): void
    {
        $this->enableGemini();
        $school = $this->makeSchool();
        $survey = Survey::create([
            'school_id' => $school->id,
            'academic_session_id' => 1,
            'title' => 'Internal Survey',
            'access_token' => 'tok-phase4-survey-2',
            'kind' => 'survey',
            'status' => 'published',
        ]);

        ModuleAccess::flush();
        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'TEACHER',
        ]);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'academics' => ['view'],
        ]));

        $this->actingAs($teacher)
            ->postJson(route('survey.report.ai-summarize', $survey->id))
            ->assertStatus(403);
    }

    public function test_principal_morning_briefing_uses_live_metrics_and_scopes_financials(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 5', 'A');
        $this->makeStudent(['first_name' => 'Rohan'], $class, $section);

        Notice::create([
            'school_id' => $school->id,
            'title' => 'PTM This Saturday',
            'description' => 'Parent teacher meeting at 9 AM.',
            'target_role' => 'all',
            'published_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aiMorningBriefingBtn', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "## Campus Pulse\n- 1 active student enrolled.\n- Attendance not marked yet.\n- Upcoming notice: PTM This Saturday.",
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 70, 'candidatesTokenCount' => 35, 'totalTokenCount' => 105],
            ], 200),
        ]);

        $res = $this->postJson(route('dashboard.ai-morning-briefing'));
        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('snapshot.total_students', 1)
            ->assertJsonStructure(['briefing', 'snapshot' => ['financials']]);

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'dashboard',
            'feature' => 'morning_briefing',
            'status' => 'success',
        ]);

        // Non-fee teacher receives snapshot without financial metrics
        ModuleAccess::flush();
        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'TEACHER',
        ]);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([
            'academics' => ['view'],
        ]));

        $teacherRes = $this->actingAs($teacher)->postJson(route('dashboard.ai-morning-briefing'));
        $teacherRes->assertOk()
            ->assertJsonMissingPath('snapshot.financials');

        // Portal user is blocked
        $studentUser = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'STUDENT',
        ]);
        $this->actingAs($studentUser)
            ->postJson(route('dashboard.ai-morning-briefing'))
            ->assertStatus(403);
    }

    public function test_portal_ai_helper_is_strictly_scoped_to_linked_student_and_published_exams(): void
    {
        $this->enableGemini();
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        [$class, $section] = $this->makeClassWithSection('Class 8', 'B');

        $studentUser = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'STUDENT',
        ]);

        $ownStudent = $this->makeStudent([
            'user_id' => $studentUser->id,
            'first_name' => 'Aarav',
        ], $class, $section);

        $otherStudent = $this->makeStudent([
            'first_name' => 'OtherChildName',
        ], $class, $section);

        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Science', 'code' => 'SCI']);

        $publishedExam = Exam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'name' => 'Mid-Term Published 2026',
            'type' => 'Term Exam',
            'is_published' => true,
        ]);
        $pubSchedule = ExamSchedule::create([
            'exam_id' => $publishedExam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->toDateString(),
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $pubSchedule->id,
            'student_id' => $ownStudent->id,
            'marks_obtained' => 91,
            'grade' => 'A1',
        ]);

        $unpublishedExam = Exam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'name' => 'Secret Unpublished Draft Exam',
            'type' => 'Final Exam',
            'is_published' => false,
        ]);
        $unpubSchedule = ExamSchedule::create([
            'exam_id' => $unpublishedExam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->toDateString(),
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
        ExamMark::create([
            'exam_schedule_id' => $unpubSchedule->id,
            'student_id' => $ownStudent->id,
            'marks_obtained' => 45,
            'grade' => 'C2',
        ]);

        Attendance::create([
            'school_id' => $school->id,
            'student_id' => $ownStudent->id,
            'type' => 'student',
            'date' => now()->toDateString(),
            'status' => 'present',
        ]);

        $this->actingAs($studentUser)
            ->get(route('portal.progress-reports.index'))
            ->assertOk()
            ->assertSee('portalAiForm', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Great job Aarav! You scored 91/100 (A1) in Science in Mid-Term Published 2026 and your attendance is 100%.',
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 80, 'candidatesTokenCount' => 28, 'totalTokenCount' => 108],
            ], 200),
        ]);

        $res = $this->actingAs($studentUser)->postJson(route('portal.ai-helper'), [
            'message' => 'How did I perform in my exams?',
            'student_id' => $ownStudent->id,
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('student_id', $ownStudent->id);

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->body();
            return str_contains($body, 'Mid-Term Published 2026')
                && !str_contains($body, 'Secret Unpublished Draft Exam')
                && !str_contains($body, 'OtherChildName');
        });

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $studentUser->id,
            'module' => 'portal',
            'feature' => 'portal_ai_helper',
            'status' => 'success',
        ]);

        // Cross-student access blocked
        $this->actingAs($studentUser)->postJson(route('portal.ai-helper'), [
            'message' => 'Show me another student marks',
            'student_id' => $otherStudent->id,
        ])->assertStatus(403);

        // Unpublished exam access blocked
        $this->actingAs($studentUser)->postJson(route('portal.ai-helper'), [
            'message' => 'Show unpublished exam',
            'student_id' => $ownStudent->id,
            'exam_id' => $unpublishedExam->id,
        ])->assertStatus(403);
    }
}
