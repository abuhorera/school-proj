<?php

namespace App\Services\Ai;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Reads and persists AI / Gemini credentials and runtime settings in the database
 * (with transparent encryption for API keys and clean fallback to config/services.php).
 */
class AiSettingsStore
{
    public const GROUP = 'ai';

    private const SECRET_KEYS = ['gemini_api_key'];

    /**
     * Effective AI configuration: DB row overrides config/services.php when present.
     *
     * @return array{
     *     enabled: bool,
     *     api_key: string,
     *     has_api_key: bool,
     *     masked_api_key: string,
     *     model: string,
     *     base_url: string,
     *     timeout: int,
     *     thinking_budget: int,
     *     daily_user_token_limit: int,
     *     source: string
     * }
     */
    public function effectiveConfig(): array
    {
        $rows = $this->loadAiRows();

        $enabled = array_key_exists('gemini_enabled', $rows)
            ? filter_var($rows['gemini_enabled'], FILTER_VALIDATE_BOOLEAN)
            : (bool) config('services.gemini.enabled', false);

        $apiKey = array_key_exists('gemini_api_key', $rows)
            ? trim((string) $rows['gemini_api_key'])
            : trim((string) config('services.gemini.api_key', ''));

        $model = trim((string) ($rows['gemini_model'] ?? config('services.gemini.model', 'gemini-3.5-flash-lite')));
        if ($model === '') {
            $model = 'gemini-3.5-flash-lite';
        }

        $baseUrl = self::normalizeBaseUrl((string) ($rows['gemini_base_url'] ?? config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta')));

        $timeout = array_key_exists('gemini_timeout', $rows)
            ? max(3, (int) $rows['gemini_timeout'])
            : max(3, (int) config('services.gemini.timeout', 20));

        $thinkingBudget = array_key_exists('gemini_thinking_budget', $rows)
            ? max(0, (int) $rows['gemini_thinking_budget'])
            : max(0, (int) config('services.gemini.thinking_budget', 0));

        $dailyLimit = array_key_exists('gemini_daily_user_token_limit', $rows)
            ? max(0, (int) $rows['gemini_daily_user_token_limit'])
            : max(0, (int) config('services.gemini.daily_user_token_limit', 50000));

        return [
            'enabled' => $enabled,
            'api_key' => $apiKey,
            'has_api_key' => $apiKey !== '',
            'masked_api_key' => $this->maskSecret($apiKey),
            'model' => $model,
            'base_url' => $baseUrl,
            'timeout' => $timeout,
            'thinking_budget' => $thinkingBudget,
            'daily_user_token_limit' => $dailyLimit,
            'source' => empty($rows) ? 'env' : 'database',
        ];
    }

    /**
     * Save AI settings submitted from the admin Settings form.
     */
    public function saveAiConfig(array $input, ?int $userId = null): void
    {
        if (!Schema::hasTable('system_settings')) {
            throw new \RuntimeException('Database table system_settings does not exist. Please run php artisan migrate.');
        }

        $entries = [
            'gemini_enabled' => !empty($input['gemini_enabled']) ? '1' : '0',
            'gemini_model' => trim((string) ($input['gemini_model'] ?? 'gemini-3.5-flash-lite')),
            'gemini_base_url' => self::normalizeBaseUrl((string) ($input['gemini_base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta')),
            'gemini_timeout' => (string) max(3, min(120, (int) ($input['gemini_timeout'] ?? 20))),
            'gemini_thinking_budget' => (string) max(0, min(24576, (int) ($input['gemini_thinking_budget'] ?? 0))),
            'gemini_daily_user_token_limit' => (string) max(0, (int) ($input['gemini_daily_user_token_limit'] ?? 50000)),
        ];

        foreach ($entries as $key => $val) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => self::GROUP,
                    'value' => $val,
                    'is_encrypted' => false,
                    'updated_by' => $userId,
                ]
            );
        }

        if (!empty($input['clear_api_key'])) {
            SystemSetting::where('key', 'gemini_api_key')->delete();
        } elseif (isset($input['gemini_api_key']) && trim((string) $input['gemini_api_key']) !== '') {
            $plainKey = trim((string) $input['gemini_api_key']);
            SystemSetting::updateOrCreate(
                ['key' => 'gemini_api_key'],
                [
                    'group' => self::GROUP,
                    'value' => Crypt::encryptString($plainKey),
                    'is_encrypted' => true,
                    'updated_by' => $userId,
                ]
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadAiRows(): array
    {
        if (!Schema::hasTable('system_settings')) {
            return [];
        }

        $rows = SystemSetting::where('group', self::GROUP)->get();
        $out = [];

        foreach ($rows as $row) {
            if ($row->is_encrypted || in_array($row->key, self::SECRET_KEYS, true)) {
                $out[$row->key] = $this->decryptSafe($row->value);
            } else {
                $out[$row->key] = $row->value;
            }
        }

        return $out;
    }

    private function decryptSafe(?string $payload): string
    {
        if ($payload === null || $payload === '') {
            return '';
        }

        try {
            return Crypt::decryptString($payload);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function normalizeBaseUrl(string $url): string
    {
        $clean = rtrim(trim($url), '/');
        if ($clean === '') {
            return 'https://generativelanguage.googleapis.com/v1beta';
        }

        // If a full endpoint like .../v1beta/models/gemini-flash-latest:generateContent was pasted,
        // strip everything from /models onward so the client does not double-append /models/...
        $clean = preg_replace('#/models(?:/.*)?$#i', '', $clean) ?? $clean;
        $clean = rtrim($clean, '/');

        return $clean !== '' ? $clean : 'https://generativelanguage.googleapis.com/v1beta';
    }

    /**
     * Locate a valid CA bundle on Windows when php.ini leaves curl.cainfo/openssl.cafile blank.
     * Returns null when PHP already has a valid CA file configured in php.ini.
     */
    public static function caBundlePath(): ?string
    {
        foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile')] as $iniPath) {
            $iniPath = trim((string) $iniPath);
            if ($iniPath !== '' && is_file($iniPath)) {
                return null;
            }
        }

        $candidates = array_filter([
            config('services.gemini.ca_bundle'),
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
            'C:/laragon/etc/ssl/cacert.pem',
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            'C:/php/extras/ssl/cacert.pem',
        ]);

        foreach ($candidates as $path) {
            $path = trim((string) $path);
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function maskSecret(string $secret): string
    {
        if ($secret === '') {
            return '';
        }

        $len = strlen($secret);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($secret, 0, 4) . str_repeat('•', min(12, $len - 8)) . substr($secret, -4);
    }
}
