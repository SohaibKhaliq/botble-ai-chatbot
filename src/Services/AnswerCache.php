<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Caches confident AI answers so repeated questions cost nothing.
 * The cache key includes a knowledge version fingerprint, so editing
 * any entry, package or price invalidates old answers automatically.
 * Only first-turn questions (no conversation history) are cached.
 */
class AnswerCache
{
    public function enabled(): bool
    {
        return (bool) ChatbotHelper::getSetting('trevora_chatbot_cache_enabled', true);
    }

    public function get(string $normalizedQuestion, string $language): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $cached = Cache::get($this->key($normalizedQuestion, $language));

            return is_array($cached) ? $cached : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function put(string $normalizedQuestion, string $language, array $answer): void
    {
        if (! $this->enabled()) {
            return;
        }

        $ttlHours = max(1, (int) ChatbotHelper::getSetting('trevora_chatbot_cache_ttl_hours', 24));

        try {
            Cache::put($this->key($normalizedQuestion, $language), $answer, now()->addHours($ttlHours));
        } catch (\Throwable) {
            // Caching is best-effort.
        }
    }

    protected function key(string $normalizedQuestion, string $language): string
    {
        return 'trevora_chatbot_answer_' . hash('sha256', $this->version() . '|' . $language . '|' . $normalizedQuestion);
    }

    protected function version(): string
    {
        $parts = [
            (string) ChatbotHelper::getSetting('trevora_chatbot_show_prices', true),
        ];

        foreach (ChatbotHelper::packages() as $package) {
            $parts[] = $package['name'] . ':' . $package['price'] . ':' . implode(',', $package['features']);
        }

        if (Schema::hasTable('trevora_chatbot_entries')) {
            $entries = \Botble\TrevoraChatbot\Models\ChatbotEntry::query()
                ->orderBy('id')
                ->get(['id', 'updated_at', 'is_active', 'priority', 'order', 'keywords', 'keywords_map', 'answer_en', 'answer_ar', 'answers']);

            foreach ($entries as $entry) {
                $parts[] = implode(':', [
                    (string) $entry->id,
                    (string) $entry->updated_at,
                    $entry->is_active ? '1' : '0',
                    (string) $entry->priority,
                    (string) $entry->order,
                    md5((string) $entry->keywords . '|' . (string) $entry->answer_en . '|' . (string) $entry->answer_ar . '|' . json_encode($entry->answers) . '|' . json_encode($entry->keywords_map)),
                ]);
            }
        }

        return md5(implode('|', $parts));
    }
}
