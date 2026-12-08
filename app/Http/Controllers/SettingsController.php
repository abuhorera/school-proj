<?php

namespace App\Http\Controllers;

use App\Models\AiUsageLog;
use App\Models\SystemSetting;
use App\Services\Ai\AiSettingsStore;
use App\Services\Ai\GeminiClient;
use App\Services\Portal\StudentPortalContext;
use App\Support\ModuleAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Institutional Settings & AI Credentials (admin panel only).
 *
 * Guarded by the 'settings.manage' ability in config/permissions.php and an
 * unrestricted-role check in the constructor, so only SUPERADMIN / SCHOOL_ADMIN
 * can view or update AI credentials.
 */
class SettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(
                ModuleAccess::isUnrestricted($request->user()),
                403,
                'Only a school administrator can access system settings.'
            );

            return $next($request);
        });
    }

    public function index(AiSettingsStore $store, StudentPortalContext $portalContext)
    {
        $ai = $store->effectiveConfig();
        $portalModules = $portalContext->portalModules();

        $todayStats = [
            'requests_today' => 0,
            'tokens_today' => 0,
            'errors_today' => 0,
        ];

        if (Schema::hasTable('ai_usage_logs')) {
            $todayQuery = AiUsageLog::whereDate('created_at', Carbon::today());
            $todayStats = [
                'requests_today' => (clone $todayQuery)->count(),
                'tokens_today' => (int) (clone $todayQuery)->where('status', 'success')->sum('total_tokens'),
                'errors_today' => (clone $todayQuery)->where('status', '!=', 'success')->count(),
            ];
        }

        return view('settings.index', [
            'ai' => $ai,
            'portalModules' => $portalModules,
            'todayStats' => $todayStats,
            'modelOptions' => [
                'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite (Fastest & Latest — Recommended)',
                'gemini-flash-latest' => 'Gemini Flash Latest (Auto-updated Flash Alias)',
                'gemini-2.5-flash' => 'Gemini 2.5 Flash (Balanced Speed & Reasoning)',
                'gemini-2.5-pro' => 'Gemini 2.5 Pro (Complex Reasoning)',
            ],
        ]);
    }

    public function updateAi(Request $request, AiSettingsStore $store)
    {
        $validated = $request->validate([
            'gemini_enabled' => 'nullable|boolean',
            'gemini_model' => 'required|string|max:100',
            'gemini_custom_model' => 'nullable|string|max:100',
            'gemini_api_key' => 'nullable|string|max:500',
            'clear_api_key' => 'nullable|boolean',
            'gemini_base_url' => 'required|url|max:255',
            'gemini_timeout' => 'required|integer|min:3|max:120',
            'gemini_thinking_budget' => 'required|integer|min:0|max:24576',
            'gemini_daily_user_token_limit' => 'required|integer|min:0|max:5000000',
        ]);

        $model = $validated['gemini_model'] === '__custom__'
            ? trim((string) ($validated['gemini_custom_model'] ?? ''))
            : trim((string) $validated['gemini_model']);

        if ($model === '') {
            return redirect()->back()->withInput()->withErrors([
                'gemini_custom_model' => 'Please enter a valid Gemini model ID.',
            ]);
        }

        try {
            $store->saveAiConfig([
                'gemini_enabled' => $request->boolean('gemini_enabled'),
                'gemini_model' => $model,
                'gemini_api_key' => $validated['gemini_api_key'] ?? null,
                'clear_api_key' => $request->boolean('clear_api_key'),
                'gemini_base_url' => $validated['gemini_base_url'],
                'gemini_timeout' => $validated['gemini_timeout'],
                'gemini_thinking_budget' => $validated['gemini_thinking_budget'],
                'gemini_daily_user_token_limit' => $validated['gemini_daily_user_token_limit'],
            ], auth()->id());
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['settings' => 'Could not save AI settings: ' . $e->getMessage()]);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'AI settings saved securely.');
    }

    public function updatePortalModules(Request $request, StudentPortalContext $portalContext)
    {
        $defaults = array_keys($portalContext->portalModules());
        $submitted = $request->input('modules', []);
        $payload = [];

        foreach ($defaults as $key) {
            $payload[$key] = !empty($submitted[$key]);
        }

        SystemSetting::updateOrCreate(
            ['group' => 'portal_modules', 'key' => 'enabled_modules'],
            [
                'value' => json_encode($payload),
                'is_encrypted' => false,
                'updated_by' => auth()->id(),
            ]
        );

        return redirect()
            ->route('settings.index')
            ->with('success', 'Student & Parent Portal module settings updated.');
    }

    public function testAiConnection(Request $request, AiSettingsStore $store, GeminiClient $client)
    {
        $cfg = $store->effectiveConfig();
        $apiKey = trim((string) $request->input('gemini_api_key', '')) ?: $cfg['api_key'];
        $model = trim((string) $request->input('gemini_model', '')) ?: $cfg['model'];
        if ($model === '__custom__') {
            $model = trim((string) $request->input('gemini_custom_model', '')) ?: $cfg['model'];
        }
        $baseUrl = AiSettingsStore::normalizeBaseUrl(trim((string) $request->input('gemini_base_url', '')) ?: $cfg['base_url']);
        $timeout = max(3, min(120, (int) ($request->input('gemini_timeout') ?: $cfg['timeout'])));

        if ($apiKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter or save a Gemini API Key before testing.',
            ], 422);
        }

        $startedAt = microtime(true);
        try {
            $http = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ]);

            if ($caBundle = AiSettingsStore::caBundlePath()) {
                $http = $http->withOptions(['verify' => $caBundle]);
            }

            $isGemini3 = str_starts_with(strtolower($model), 'gemini-3');
            $genConfig = [
                'maxOutputTokens' => 16,
                'thinkingConfig' => $isGemini3
                    ? ['thinkingLevel' => 'MINIMAL']
                    : ['thinkingBudget' => 0],
            ];
            if (!$isGemini3) {
                $genConfig['temperature'] = 0;
            }

            $res = $http->post("{$baseUrl}/models/{$model}:generateContent", [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => 'Reply with: OK']],
                ]],
                'generationConfig' => $genConfig,
            ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            if (!$res->successful()) {
                $msg = $res->json('error.message') ?? "HTTP {$res->status()}";
                return response()->json([
                    'success' => false,
                    'message' => "Connection failed ({$res->status()}): {$msg}",
                ], 422);
            }

            $reply = trim((string) data_get($res->json(), 'candidates.0.content.parts.0.text', 'OK'));

            return response()->json([
                'success' => true,
                'message' => "Connected to {$model} in {$latencyMs} ms (Reply: {$reply}).",
                'latency_ms' => $latencyMs,
                'model' => $model,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ], 502);
        }
    }
}
