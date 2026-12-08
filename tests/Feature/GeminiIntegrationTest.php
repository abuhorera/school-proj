<?php

namespace Tests\Feature;

use App\Models\AiChatConversation;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\Ai\ErpAiToolbox;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PiiSanitizer;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class GeminiIntegrationTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function enableGemini(int $dailyLimit = 50000): void
    {
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.thinking_budget' => 0,
            'services.gemini.daily_user_token_limit' => $dailyLimit,
        ]);
    }

    public function test_pii_sanitizer_masks_emails_phones_and_ids(): void
    {
        $raw = 'Contact parent@example.com or +91 9876543210, ID 1234 5678 9012.';
        $scrubbed = PiiSanitizer::scrub($raw);

        $this->assertStringNotContainsString('parent@example.com', $scrubbed);
        $this->assertStringNotContainsString('9876543210', $scrubbed);
        $this->assertStringNotContainsString('1234 5678 9012', $scrubbed);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $scrubbed);
        $this->assertStringContainsString('[REDACTED_PHONE]', $scrubbed);
        $this->assertStringContainsString('[REDACTED_ID]', $scrubbed);
    }

    public function test_gemini_client_sends_model_header_and_thinking_config(): void
    {
        $this->enableGemini();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Hello from Flash-Lite']],
                    ],
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 10,
                    'candidatesTokenCount' => 5,
                    'totalTokenCount' => 15,
                ],
            ], 200),
        ]);

        $result = app(GeminiClient::class)->generateText('Say hello');

        $this->assertSame('Hello from Flash-Lite', $result['text']);
        $this->assertSame(15, $result['usage']['total_tokens']);

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->data();
            return $req->hasHeader('x-goog-api-key', 'test-gemini-key')
                && ($body['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null) === 'MINIMAL';
        });
    }

    public function test_chatbot_executes_function_calling_loop_and_records_real_usage(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $this->makeStudent();

        Http::fakeSequence('https://generativelanguage.googleapis.com/*')
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'functionCall' => [
                                'name' => 'get_student_strength',
                                'args' => (object) [],
                            ],
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 12, 'totalTokenCount' => 52],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'There is **1** active student enrolled right now.']],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 65, 'candidatesTokenCount' => 18, 'totalTokenCount' => 83],
            ], 200);

        $response = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'How many active students are enrolled? Call +91 9988776655',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reply', 'There is **1** active student enrolled right now.')
            ->assertJsonPath('usage.total_tokens_today', 135);

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->body();
            if (!str_contains($body, '"functionCall"')) {
                return true;
            }
            // Empty functionCall args must serialize as JSON object {}, never []
            return str_contains($body, '"args":{}') && !str_contains($body, '"args":[]');
        });

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'help_center',
            'feature' => 'chatbot',
            'model' => 'gemini-3.5-flash-lite',
            'total_tokens' => 135,
            'status' => 'success',
        ]);

        $this->assertSame(1, AiChatConversation::count());

        $this->getJson(route('school.help-center.chatbot.usage'))
            ->assertOk()
            ->assertJsonPath('data.total_tokens_today', 135)
            ->assertJsonPath('data.ai_enabled', true)
            ->assertJsonPath('data.model', 'gemini-3.5-flash-lite');
    }

    public function test_teacher_without_fee_access_cannot_access_fee_ai_tool(): void
    {
        ModuleAccess::flush();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        $toolbox = app(ErpAiToolbox::class);

        $toolNames = array_column($toolbox->declarationsFor($teacher), 'name');
        $this->assertNotContains('get_fee_summary', $toolNames);

        $result = $toolbox->execute($teacher, 'get_fee_summary');
        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('Unauthorized', $result['error']);
    }

    public function test_chatbot_enforces_daily_token_quota_and_falls_back_on_api_failure(): void
    {
        $this->enableGemini(dailyLimit: 100);
        $admin = $this->actingAsAdmin();
        $this->makeSchool();

        // API failure should gracefully fall back to DB rule-based response
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Upstream down']], 500),
        ]);

        $fallbackRes = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'attendance today',
        ]);

        $fallbackRes->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('No student attendance has been marked', $fallbackRes->json('reply'));

        // Exceed quota manually
        AiUsageLog::create([
            'user_id' => $admin->id,
            'module' => 'help_center',
            'feature' => 'chatbot',
            'model' => 'gemini-2.5-flash-lite',
            'prompt_tokens' => 60,
            'output_tokens' => 40,
            'total_tokens' => 100,
            'latency_ms' => 120,
            'status' => 'success',
        ]);

        $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'attendance today',
        ])->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_communicate_broadcast_ai_draft_preserves_placeholders_and_logs_usage(): void
    {
        $this->enableGemini();
        $admin = $this->actingAsAdmin();
        $this->makeSchool();

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'subject' => 'Rainy Day Holiday Notice',
                                'body' => 'Dear {{parent_name}}, school will remain closed tomorrow for {{student_name}} due to heavy rain.',
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 30, 'candidatesTokenCount' => 25, 'totalTokenCount' => 55],
            ], 200),
        ]);

        $res = $this->postJson(route('school.communicate.broadcast.ai-draft'), [
            'mode' => 'draft',
            'prompt' => 'School closed tomorrow due to rain',
            'channels' => ['sms', 'whatsapp'],
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('subject', 'Rainy Day Holiday Notice');
        $this->assertStringContainsString('{{parent_name}}', $res->json('body'));

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $admin->id,
            'module' => 'communicate',
            'feature' => 'broadcast_draft',
            'total_tokens' => 55,
            'status' => 'success',
        ]);
    }

    public function test_floating_ai_button_and_popup_render_in_admin_panel_but_not_on_chatbot_or_portal(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('erp-floating-ai-btn', false)
            ->assertSee('erp-floating-ai-popup', false)
            ->assertSee('erp-floating-ai-input', false);

        // Do not duplicate floating popup on full-screen chatbot view
        $this->get(route('school.help-center.chatbot'))
            ->assertOk()
            ->assertDontSee('erp-floating-ai-btn', false);

        // Portal student user must not see the admin floating AI popup
        $studentUser = User::factory()->create(['role' => 'STUDENT']);
        $this->actingAs($studentUser)
            ->get(route('portal.progress-reports.index'))
            ->assertOk()
            ->assertDontSee('erp-floating-ai-btn', false);
    }

    public function test_expanded_toolbox_queries_live_database_for_staff_front_office_and_class_strength(): void
    {
        $admin = $this->actingAsAdmin();
        $student = $this->makeStudent();
        $toolbox = app(ErpAiToolbox::class);

        $strength = $toolbox->execute($admin, 'get_student_strength');
        $this->assertSame(1, $strength['total_active_students']);
        $this->assertNotEmpty($strength['class_wise_counts']);
        $this->assertSame(1, $strength['class_wise_counts'][0]['students']);

        $hr = $toolbox->execute($admin, 'get_staff_and_leave_summary');
        $this->assertArrayHasKey('active_staff', $hr);
        $this->assertArrayHasKey('leaves_today', $hr);

        $frontOffice = $toolbox->execute($admin, 'get_front_office_summary');
        $this->assertArrayHasKey('visitors_inside', $frontOffice);
        $this->assertArrayHasKey('admission_enquiries', $frontOffice);

        $guide = $toolbox->execute($admin, 'get_erp_how_to_guide', ['topic' => 'how i can admission new students']);
        $this->assertSame('How to Admit a New Student', $guide['title']);
        $this->assertNotEmpty($guide['steps']);

        $this->assertNotNull($student);
    }

    public function test_how_to_admit_student_question_returns_admission_steps_in_fallback(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        $res = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'how i can admission new students ?',
        ]);

        $res->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('Student Admission', $res->json('reply'));
        $this->assertStringContainsString('Academic Tab', $res->json('reply'));
    }

    public function test_teacher_capacity_question_returns_direct_unlimited_answer(): void
    {
        $admin = $this->actingAsAdmin();
        $this->makeSchool();

        $res = $this->postJson(route('school.help-center.chatbot.message'), [
            'message' => 'iss software me kitne teachers ku add kar sakte hai ?',
        ]);

        $res->assertOk()->assertJsonPath('success', true);
        $reply = $res->json('reply');
        $this->assertStringContainsString('Iss software me unlimited teachers aur staff members add kar sakte hain', $reply);
        $this->assertStringNotContainsString('Current Active Staff', $reply);
        $this->assertStringNotContainsString('Add Karne Ka Path', $reply);

        $guide = app(ErpAiToolbox::class)->execute($admin, 'get_erp_how_to_guide', [
            'topic' => 'how many teachers can be added',
        ]);
        $this->assertSame('Teachers / Staff Capacity', $guide['title']);
        $this->assertStringContainsString('unlimited', strtolower($guide['answer']));
    }
}
