<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Models\AiUsage;
use Botble\TrevoraChatbot\Supports\AiProviders;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks AI usage and cost per provider per day, and enforces the
 * admin cost/request caps. When a cap is reached the AI service stops
 * calling providers and the rule engine answers instead.
 */
class AiUsageService
{
    public function record(string $provider, string $model, int $tokensIn, int $tokensOut): void
    {
        if (! Schema::hasTable('trevora_chatbot_ai_usage')) {
            return;
        }

        try {
            $cost = AiProviders::costFor($provider, $tokensIn, $tokensOut);

            $row = $this->rowFor($provider, $model);

            $row->increment('requests');
            $row->increment('tokens_in', max(0, $tokensIn));
            $row->increment('tokens_out', max(0, $tokensOut));
            $row->increment('cost_usd', $cost);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot usage record failed', ['error' => $exception->getMessage()]);
        }
    }

    public function recordCacheHit(): void
    {
        if (! Schema::hasTable('trevora_chatbot_ai_usage')) {
            return;
        }

        try {
            $row = $this->rowFor('cache', '');

            $row->increment('cached_hits');
        } catch (\Throwable) {
            // Cache-hit counting is best-effort.
        }
    }

    public function costToday(): float
    {
        return $this->costBetween(now()->startOfDay(), now()->endOfDay());
    }

    public function costThisMonth(): float
    {
        return $this->costBetween(now()->startOfMonth(), now()->endOfMonth());
    }

    public function requestsToday(): int
    {
        if (! Schema::hasTable('trevora_chatbot_ai_usage')) {
            return 0;
        }

        return (int) AiUsage::query()
            ->whereDate('usage_date', now()->toDateString())
            ->where('provider', '!=', 'cache')
            ->sum('requests');
    }

    public function capExceeded(): bool
    {
        $dailyCap = (float) ChatbotHelper::getSetting('trevora_chatbot_ai_daily_cost_cap', 0);
        $monthlyCap = (float) ChatbotHelper::getSetting('trevora_chatbot_ai_monthly_cost_cap', 0);
        $requestCap = (int) ChatbotHelper::getSetting('trevora_chatbot_ai_daily_request_cap', 0);

        if ($dailyCap > 0 && $this->costToday() >= $dailyCap) {
            return true;
        }

        if ($monthlyCap > 0 && $this->costThisMonth() >= $monthlyCap) {
            return true;
        }

        return $requestCap > 0 && $this->requestsToday() >= $requestCap;
    }

    protected function costBetween($from, $to): float
    {
        if (! Schema::hasTable('trevora_chatbot_ai_usage')) {
            return 0.0;
        }

        return (float) AiUsage::query()
            ->whereDate('usage_date', '>=', $from->toDateString())
            ->whereDate('usage_date', '<=', $to->toDateString())
            ->sum('cost_usd');
    }

    protected function rowFor(string $provider, string $model): AiUsage
    {
        $row = AiUsage::query()
            ->whereDate('usage_date', now()->toDateString())
            ->where('provider', $provider)
            ->where('model', $model)
            ->first();

        if ($row !== null) {
            return $row;
        }

        return AiUsage::query()->create([
            'usage_date' => now()->toDateString(),
            'provider' => $provider,
            'model' => $model,
            'requests' => 0,
            'tokens_in' => 0,
            'tokens_out' => 0,
            'cost_usd' => 0,
            'cached_hits' => 0,
        ]);
    }

    /** Rough token estimate when a provider does not report usage. */
    public static function estimateTokens(string $text): int
    {
        return max(1, (int) ceil(mb_strlen($text) / 4));
    }
}
