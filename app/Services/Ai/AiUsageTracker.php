<?php

namespace App\Services\Ai;

use App\Models\AiUsageLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks real Gemini API token usage per user and enforces daily token limits.
 */
class AiUsageTracker
{
    public function __construct(private ?AiSettingsStore $settings = null)
    {
        $this->settings ??= app(AiSettingsStore::class);
    }

    public function dailyLimit(): int
    {
        return max(0, (int) $this->settings->effectiveConfig()['daily_user_token_limit']);
    }

    public function tokensUsedToday(?User $user): int
    {
        if (!Schema::hasTable('ai_usage_logs')) {
            return 0;
        }

        $query = AiUsageLog::whereDate('created_at', Carbon::today())
            ->where('status', 'success');

        if ($user) {
            $query->where('user_id', $user->id);
        }

        return (int) $query->sum('total_tokens');
    }

    public function hasRemainingQuota(?User $user): bool
    {
        $limit = $this->dailyLimit();
        if ($limit === 0) {
            return true; // 0 disables cap
        }

        return $this->tokensUsedToday($user) < $limit;
    }

    /**
     * @return array{is_unlimited: bool, daily_limit: int, total_tokens_today: int, remaining_tokens: int, percent_used: int}
     */
    public function summaryFor(?User $user): array
    {
        $limit = $this->dailyLimit();
        $used = $this->tokensUsedToday($user);

        if ($limit === 0) {
            return [
                'is_unlimited' => true,
                'daily_limit' => 0,
                'total_tokens_today' => $used,
                'remaining_tokens' => 0,
                'percent_used' => 0,
            ];
        }

        $remaining = max(0, $limit - $used);
        $percent = (int) min(100, round(($used / $limit) * 100));

        return [
            'is_unlimited' => false,
            'daily_limit' => $limit,
            'total_tokens_today' => $used,
            'remaining_tokens' => $remaining,
            'percent_used' => $percent,
        ];
    }

    public function record(
        ?User $user,
        string $module,
        string $feature,
        string $model,
        array $usage,
        int $latencyMs,
        string $status = 'success',
        ?string $errorMessage = null
    ): void {
        if (!Schema::hasTable('ai_usage_logs')) {
            return;
        }

        AiUsageLog::create([
            'user_id' => $user?->id,
            'module' => $module,
            'feature' => $feature,
            'model' => $model,
            'prompt_tokens' => (int) ($usage['prompt_tokens'] ?? 0),
            'output_tokens' => (int) ($usage['output_tokens'] ?? 0),
            'total_tokens' => (int) ($usage['total_tokens'] ?? 0),
            'latency_ms' => max(0, $latencyMs),
            'status' => $status,
            'error_message' => $errorMessage ? mb_substr($errorMessage, 0, 500) : null,
        ]);
    }
}
