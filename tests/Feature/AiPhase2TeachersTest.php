<?php

namespace Tests\Feature;

use App\Models\OnlineQuestion;
use App\Models\Subject;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AiPhase2TeachersTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function enableGemini(): void
    {
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'test-phase2-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.daily_user_token_limit' => 50000,
        ]);
    }

    public function test_lesson_planner_ai_generates_structured_draft_and_logs_usage(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $this->makeSchool();

        $this->get(route('lesson-plans.plans.create'))
            ->assertOk()
            ->assertSee('lpAiGenerateBtn', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Linear Equations Weekly Plan',
                                'chapter_names' => 'Chapter 3: Linear Equations',
                                'learning_objectives' => 'Students solve two-variable equations graphically and algebraically.',
                                'teaching_methods' => ['Lecture', 'Problem Solving', 'UnknownMethod'],
                                'teaching_aids' => ['Whiteboard', 'Worksheets'],
                                'adhoc_topics' => ['Graphical representation', 'Substitution method', 'Elimination method'],
                                'homework_planned' => 'Exercise 3.1 Q1-Q5',
                                'resources_required' => 'Graph paper, NCERT textbook',
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 45, 'candidatesTokenCount' => 70, 'totalTokenCount' => 115],
            ], 200),
        ]);

        $res = $this->postJson(route('lesson-plans.plans.ai-generate'), [
            'topic' => 'Linear Equations in Two Variables',
            'class_name' => 'Class 10',
            'subject_name' => 'Mathematics',
            'planned_periods' => 3,
            'language' => 'English',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('plan.title', 'Linear Equations Weekly Plan')
            ->assertJsonPath('plan.teaching_methods', ['Lecture', 'Problem Solving']);

        $this->assertStringContainsString("Graphical representation\nSubstitution method", $res->json('plan.adhoc_topics'));

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'lesson_planner',
            'feature' => 'ai_generate',
            'total_tokens' => 115,
            'status' => 'success',
        ]);
    }

    public function test_online_exam_ai_generates_multimodal_questions_preview_and_saves_batch(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $school = $this->makeSchool();
        [$class] = $this->makeClassWithSection('Class 8', 'A');
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Science', 'code' => 'SCI']);

        $this->get(route('online-exams.question-bank'))
            ->assertOk()
            ->assertSee('aiQuestionGeneratorPanel', false);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'questions' => [
                                    [
                                        'question' => 'Which pigment absorbs light during photosynthesis?',
                                        'option_a' => 'Chlorophyll',
                                        'option_b' => 'Hemoglobin',
                                        'option_c' => 'Melanin',
                                        'option_d' => 'Keratin',
                                        'correct_answer' => 'A',
                                        'explanation' => 'Chlorophyll captures light energy in chloroplasts.',
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 60, 'totalTokenCount' => 180],
            ], 200),
        ]);

        $pdf = UploadedFile::fake()->createWithContent('chapter.pdf', '%PDF-1.4 fake chapter content');

        $genRes = $this->post(route('online-exams.question-bank.ai-generate'), [
            'topic' => 'Photosynthesis',
            'class_name' => 'Class 8',
            'subject_name' => 'Science',
            'question_type' => 'single_choice',
            'difficulty' => 'Medium',
            'count' => 1,
            'source_file' => $pdf,
        ], ['Accept' => 'application/json']);

        $genRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('questions.0.correct_answer', 'A');

        // Confirm multimodal inlineData was sent to Gemini and preview did not auto-save to DB
        Http::assertSent(function (HttpClientRequest $req) {
            return data_get($req->data(), 'contents.0.parts.1.inlineData.mimeType') === 'application/pdf';
        });
        $this->assertSame(0, OnlineQuestion::count());

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'online_exams',
            'feature' => 'ai_question_generator',
            'total_tokens' => 180,
        ]);

        // Teacher reviews & saves selected questions
        $saveRes = $this->postJson(route('online-exams.question-bank.ai-store-batch'), [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'question_type' => 'single_choice',
            'difficulty' => 'Medium',
            'marks' => 2,
            'questions' => $genRes->json('questions'),
        ]);

        $saveRes->assertOk()->assertJsonPath('saved_count', 1);
        $this->assertDatabaseHas('online_questions', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'question' => 'Which pigment absorbs light during photosynthesis?',
            'tags' => 'ai-generated',
        ]);
    }

    public function test_teacher_without_module_grant_cannot_use_lesson_or_exam_ai(): void
    {
        $this->enableGemini();
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([]));

        $this->actingAs($teacher)
            ->postJson(route('lesson-plans.plans.ai-generate'), ['topic' => 'Algebra'])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->postJson(route('online-exams.question-bank.ai-generate'), [
                'topic' => 'Algebra',
                'question_type' => 'single_choice',
                'difficulty' => 'Easy',
                'count' => 2,
            ])
            ->assertForbidden();
    }
}
