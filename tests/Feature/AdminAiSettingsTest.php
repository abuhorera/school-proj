<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Ai\AiSettingsStore;
use App\Services\Ai\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class AdminAiSettingsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    public function test_admin_can_open_settings_page_and_see_links_in_header_and_management_hub(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        $settingsHtml = $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('System &amp; AI Settings', false)
            ->assertSee('AI Settings (Google Gemini)')
            ->getContent();

        $settingsPos = strpos($settingsHtml, route('settings.index'));
        $logoutPos = strpos($settingsHtml, route('logout'));
        $this->assertNotFalse($settingsPos);
        $this->assertNotFalse($logoutPos);
        $this->assertLessThan($logoutPos, $settingsPos, 'Settings option must appear above Logout in header dropdown');

        $this->get(route('management.index'))
            ->assertOk()
            ->assertSee(route('settings.index'))
            ->assertSee('System &amp; AI Settings', false);
    }

    public function test_non_admin_cannot_access_settings_or_see_settings_link(): void
    {
        $this->makeSchool();
        $teacher = User::factory()->create(['role' => 'TEACHER']);
        $accountant = User::factory()->create(['role' => 'ACCOUNTANT']);

        $this->actingAs($teacher)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($teacher)->post(route('settings.ai.update'), [])->assertForbidden();
        $this->actingAs($accountant)->get(route('settings.index'))->assertForbidden();

        // Teacher management hub does not expose admin settings link
        $this->actingAs($teacher)
            ->get(route('management.index'))
            ->assertOk()
            ->assertDontSee(route('settings.index'));
    }

    public function test_saving_ai_settings_encrypts_api_key_never_logs_secret_and_overrides_env(): void
    {
        $this->actingAsAdmin();
        $this->makeSchool();

        $secretKey = 'AIzaSyTestSecretKey987654';

        $this->post(route('settings.ai.update'), [
            'gemini_enabled' => '1',
            'gemini_model' => 'gemini-3.5-flash-lite',
            'gemini_api_key' => $secretKey,
            'gemini_base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'gemini_timeout' => 25,
            'gemini_thinking_budget' => 0,
            'gemini_daily_user_token_limit' => 25000,
        ])->assertRedirect(route('settings.index'));

        $row = SystemSetting::where('key', 'gemini_api_key')->firstOrFail();
        $this->assertTrue($row->is_encrypted);
        $this->assertNotSame($secretKey, $row->value);

        // Secrets must never appear in audit logs or rendered HTML
        $this->assertStringNotContainsString($secretKey, json_encode(AuditLog::all()));
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee($secretKey)
            ->assertSee('AIza••••••••••••7654');

        $cfg = app(AiSettingsStore::class)->effectiveConfig();
        $this->assertTrue($cfg['enabled']);
        $this->assertSame($secretKey, $cfg['api_key']);
        $this->assertSame('gemini-3.5-flash-lite', $cfg['model']);
        $this->assertSame(25000, $cfg['daily_user_token_limit']);
        $this->assertTrue(app(GeminiClient::class)->isAvailable());

        // Blank API key on subsequent save preserves existing encrypted key
        $this->post(route('settings.ai.update'), [
            'gemini_enabled' => '1',
            'gemini_model' => 'gemini-3.5-flash-lite',
            'gemini_api_key' => '',
            'gemini_base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'gemini_timeout' => 30,
            'gemini_thinking_budget' => 0,
            'gemini_daily_user_token_limit' => 30000,
        ])->assertRedirect(route('settings.index'));

        $this->assertSame($secretKey, app(AiSettingsStore::class)->effectiveConfig()['api_key']);
    }

    public function test_admin_can_test_gemini_connection_from_settings_page(): void
    {
        $this->actingAsAdmin();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'OK']]],
                ]],
            ], 200),
        ]);

        $this->postJson(route('settings.ai.test'), [
            'gemini_api_key' => 'AIzaSyFakeTestKey1234',
            'gemini_model' => 'gemini-3.5-flash-lite',
            'gemini_base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'gemini_timeout' => 15,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('model', 'gemini-3.5-flash-lite');
    }

    public function test_full_endpoint_url_pasted_into_base_url_is_automatically_normalized(): void
    {
        $this->actingAsAdmin();

        $this->post(route('settings.ai.update'), [
            'gemini_enabled' => '1',
            'gemini_model' => 'gemini-2.5-flash-lite',
            'gemini_api_key' => 'AIzaSyTestKey123456',
            'gemini_base_url' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent',
            'gemini_timeout' => 20,
            'gemini_thinking_budget' => 0,
            'gemini_daily_user_token_limit' => 50000,
        ])->assertRedirect(route('settings.index'));

        $this->assertSame(
            'https://generativelanguage.googleapis.com/v1beta',
            app(AiSettingsStore::class)->effectiveConfig()['base_url']
        );
    }
}
