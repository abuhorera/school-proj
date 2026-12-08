<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Lightweight REST client for Google Gemini models (default: gemini-2.5-flash-lite).
 *
 * Uses Laravel's built-in Http client (Guzzle) with header-based API key auth,
 * configurable thinkingConfig, structured JSON output, and function calling.
 */
class GeminiClient
{
    private const DEFAULT_MAX_TOOL_ROUNDS = 3;

    public function __construct(private ?AiSettingsStore $settings = null)
    {
        $this->settings ??= app(AiSettingsStore::class);
    }

    public function isAvailable(): bool
    {
        $cfg = $this->settings->effectiveConfig();

        return $cfg['enabled'] && $cfg['api_key'] !== '';
    }

    public function model(): string
    {
        return $this->settings->effectiveConfig()['model'];
    }

    /**
     * Generate a single plain-text or Markdown response from a prompt.
     *
     * @return array{text: string, usage: array{prompt_tokens: int, output_tokens: int, total_tokens: int}, model: string}
     */
    public function generateText(string $prompt, array $options = []): array
    {
        $contents = [[
            'role' => 'user',
            'parts' => [['text' => $prompt]],
        ]];

        return $this->chatWithTools(
            $contents,
            (string) ($options['system_instruction'] ?? ''),
            [],
            null,
            $options
        );
    }

    /**
     * Generate a structured JSON response matching an optional OpenAPI-like schema.
     *
     * @return array{data: array<string, mixed>, text: string, usage: array{prompt_tokens: int, output_tokens: int, total_tokens: int}, model: string}
     */
    public function generateJson(string $prompt, array $schema = [], array $options = []): array
    {
        return $this->generateJsonWithParts([['text' => $prompt]], $schema, $options);
    }

    /**
     * Generate a structured JSON response from multimodal parts (text, inlineData PDF/images).
     *
     * @param  array<int, array<string, mixed>>  $parts
     * @return array{data: array<string, mixed>, text: string, usage: array{prompt_tokens: int, output_tokens: int, total_tokens: int}, model: string}
     */
    public function generateJsonWithParts(array $parts, array $schema = [], array $options = []): array
    {
        $options['response_mime_type'] = 'application/json';
        if (!empty($schema)) {
            $options['response_schema'] = $schema;
        }

        $contents = [[
            'role' => 'user',
            'parts' => $parts,
        ]];

        $result = $this->chatWithTools(
            $contents,
            (string) ($options['system_instruction'] ?? ''),
            [],
            null,
            $options
        );

        $decoded = json_decode($this->stripCodeFences($result['text']), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Gemini returned invalid JSON payload.');
        }

        return [
            'data' => $decoded,
            'text' => $result['text'],
            'usage' => $result['usage'],
            'model' => $result['model'],
        ];
    }

    /**
     * Execute a multi-turn conversation with optional function calling loop.
     *
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<int, array<string, mixed>>  $toolDeclarations
     * @param  callable|null  $toolExecutor  fn(string $name, array $args): array
     * @return array{text: string, usage: array{prompt_tokens: int, output_tokens: int, total_tokens: int}, model: string}
     */
    public function chatWithTools(
        array $contents,
        string $systemInstruction = '',
        array $toolDeclarations = [],
        ?callable $toolExecutor = null,
        array $options = []
    ): array {
        $model = (string) ($options['model'] ?? $this->model());
        $maxRounds = max(1, (int) ($options['max_tool_rounds'] ?? self::DEFAULT_MAX_TOOL_ROUNDS));

        $usageTotal = [
            'prompt_tokens' => 0,
            'output_tokens' => 0,
            'total_tokens' => 0,
        ];

        $conversation = $contents;

        for ($round = 0; $round <= $maxRounds; $round++) {
            $payload = $this->buildPayload($model, $conversation, $systemInstruction, $toolDeclarations, $options);
            $response = $this->postGenerateContent($model, $payload);

            $usageTotal = $this->mergeUsage($usageTotal, $response['usageMetadata'] ?? []);
            $candidate = $response['candidates'][0] ?? null;

            if (!$candidate || empty($candidate['content']['parts'])) {
                throw new RuntimeException('Gemini returned an empty response candidate.');
            }

            $parts = $candidate['content']['parts'];
            $functionCalls = $this->extractFunctionCalls($parts);

            if (empty($functionCalls) || $toolExecutor === null || $round === $maxRounds) {
                return [
                    'text' => $this->extractTextFromParts($parts),
                    'usage' => $usageTotal,
                    'model' => $model,
                ];
            }

            // Append model's tool-call turn and execute each requested tool.
            // Ensure functionCall.args serializes as a JSON object ({}), never an empty list ([]).
            $normalizedModelParts = array_map(function ($part) {
                if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                    $part['functionCall']['args'] = !empty($part['functionCall']['args'])
                        ? (object) $part['functionCall']['args']
                        : (object) [];
                }
                return $part;
            }, $parts);

            $conversation[] = [
                'role' => 'model',
                'parts' => $normalizedModelParts,
            ];

            $toolResponseParts = [];
            foreach ($functionCalls as $call) {
                $name = (string) ($call['name'] ?? '');
                $args = is_array($call['args'] ?? null) ? $call['args'] : [];
                $output = $toolExecutor($name, $args);

                $toolResponseParts[] = [
                    'functionResponse' => [
                        'name' => $name,
                        'response' => ['result' => $output],
                    ],
                ];
            }

            $conversation[] = [
                'role' => 'user',
                'parts' => $toolResponseParts,
            ];
        }

        throw new RuntimeException('Gemini tool-calling loop exceeded maximum rounds.');
    }

    private function buildPayload(
        string $model,
        array $contents,
        string $systemInstruction,
        array $toolDeclarations,
        array $options
    ): array {
        $cfg = $this->settings->effectiveConfig();
        $isGemini3 = str_starts_with(strtolower($model), 'gemini-3');

        $generationConfig = [
            'maxOutputTokens' => (int) ($options['max_output_tokens'] ?? 1024),
            'thinkingConfig' => $isGemini3
                ? ['thinkingLevel' => (string) ($options['thinking_level'] ?? 'MINIMAL')]
                : ['thinkingBudget' => (int) ($options['thinking_budget'] ?? $cfg['thinking_budget'])],
        ];

        if (!$isGemini3) {
            $generationConfig['temperature'] = (float) ($options['temperature'] ?? 0.3);
        }

        if (!empty($options['response_mime_type'])) {
            $generationConfig['responseMimeType'] = $options['response_mime_type'];
        }
        if (!empty($options['response_schema'])) {
            $generationConfig['responseSchema'] = $options['response_schema'];
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];

        if (trim($systemInstruction) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $systemInstruction]],
            ];
        }

        if (!empty($toolDeclarations)) {
            $payload['tools'] = [[
                'functionDeclarations' => $toolDeclarations,
            ]];
        }

        return $payload;
    }

    private function postGenerateContent(string $model, array $payload): array
    {
        $cfg = $this->settings->effectiveConfig();
        $apiKey = $cfg['api_key'];
        if ($apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $baseUrl = AiSettingsStore::normalizeBaseUrl($cfg['base_url']);
        $timeout = $cfg['timeout'];
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $http = Http::timeout($timeout)
            ->retry(1, 250, fn ($exception) => $exception instanceof RequestException && optional($exception->response)->status() >= 500, throw: false)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ]);

        if ($caBundle = AiSettingsStore::caBundlePath()) {
            $http = $http->withOptions(['verify' => $caBundle]);
        }

        $response = $http->post($endpoint, $payload);

        if (!$response->successful()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Gemini API request failed ({$response->status()}): {$errorMsg}");
        }

        return $response->json() ?? [];
    }

    private function extractFunctionCalls(array $parts): array
    {
        $calls = [];
        foreach ($parts as $part) {
            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $calls[] = $part['functionCall'];
            }
        }

        return $calls;
    }

    private function extractTextFromParts(array $parts): string
    {
        $chunks = [];
        foreach ($parts as $part) {
            if (!empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    private function mergeUsage(array $acc, array $meta): array
    {
        $acc['prompt_tokens'] += (int) ($meta['promptTokenCount'] ?? 0);
        $acc['output_tokens'] += (int) ($meta['candidatesTokenCount'] ?? 0);
        $acc['total_tokens'] += (int) ($meta['totalTokenCount'] ?? 0);

        return $acc;
    }

    private function stripCodeFences(string $text): string
    {
        $trimmed = trim($text);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $trimmed, $m)) {
            return trim($m[1]);
        }

        return $trimmed;
    }
}
