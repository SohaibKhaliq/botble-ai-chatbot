<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;
use Botble\TrevoraChatbot\Supports\SentimentDetector;

class ChatbotEngine
{
    public function answer(string $message, array $history = [], ?string $requestedLanguage = null): array
    {
        return $this->answerInternal($message, $history, $requestedLanguage, null);
    }

    /**
     * Streaming answer: $onEvent('delta', text) fires as answer text
     * arrives, $onEvent('reset', '') clears a failed provider attempt.
     * The returned array is the final, complete result.
     */
    public function answerStreaming(string $message, array $history, ?string $requestedLanguage, callable $onEvent): array
    {
        return $this->answerInternal($message, $history, $requestedLanguage, $onEvent);
    }

    protected function answerInternal(string $message, array $history, ?string $requestedLanguage, ?callable $onEvent): array
    {
        $language = ChatbotLanguages::resolve($message, $requestedLanguage);
        $normalized = $this->normalize($message);
        $tokens = $this->tokens($normalized);
        $localSentiment = SentimentDetector::detect($message, $normalized);
        $streaming = $onEvent !== null && (bool) ChatbotHelper::getSetting('trevora_chatbot_streaming_enabled', true);

        $ranked = $this->ranked($normalized, $tokens);
        $best = $ranked[0]['entry'] ?? null;
        $bestScore = $ranked[0]['score'] ?? 0;

        // The configured AI providers answer from the ranked knowledge
        // (round-robin with failover); the rule engine below remains the
        // fallback when every provider fails.
        $aiService = app(AiChatService::class);
        $cache = app(AnswerCache::class);
        $cacheable = $history === [];

        if ($cacheable && ($cached = $cache->get($normalized, $language)) !== null) {
            app(AiUsageService::class)->recordCacheHit();

            $result = $this->applyEscalation(array_merge($cached, [
                'language' => $language,
                'score' => $bestScore,
                'cached' => true,
            ]), $localSentiment['sentiment'], $localSentiment['frustrated']);

            $this->emitFinalDelta($onEvent, $streaming, $result);

            return $result;
        }

        if ($aiService->isConfigured()) {
            $ai = $streaming
                ? $aiService->answerStreaming($message, $history, $language, $ranked, $onEvent)
                : $aiService->answer($message, $history, $language, $ranked);

            if ($ai !== null) {
                $confident = $ai['confident'] && $bestScore >= 12;
                $suggestLead = ! $ai['confident']
                    || in_array($best['category'] ?? '', ['sales', 'pricing'], true)
                    || in_array($best['name'] ?? '', ['Talk to a human', 'WhatsApp', 'Contact details'], true);

                $result = [
                    'answer' => $ai['answer'],
                    'language' => $language,
                    'entry_id' => $bestScore >= 12 ? ($best['id'] ?? null) : null,
                    'entry_name' => $bestScore >= 12 ? ($best['name'] ?? null) : null,
                    'score' => $bestScore,
                    'matched' => $confident,
                    'confident' => (bool) $ai['confident'],
                    'actions' => $this->actions($language, $suggestLead),
                    'suggest_lead' => $suggestLead,
                    'engine' => $ai['provider'] ?? 'ai',
                    'cached' => false,
                    'sentiment' => $ai['sentiment'] ?? 'neutral',
                    'escalated' => false,
                ];

                if ($ai['confident'] && $bestScore < 12) {
                    $this->autoAddToKnowledge($message, $language, $ai['answer'], $tokens);
                }

                if ($cacheable && $ai['confident']) {
                    $cache->put($normalized, $language, $result);
                }

                $escalated = $localSentiment['frustrated'] || (($ai['sentiment'] ?? 'neutral') === 'frustrated');
                $result = $this->applyEscalation($result, $escalated ? 'frustrated' : ($ai['sentiment'] ?? $localSentiment['sentiment']), $escalated);

                if (! $streaming) {
                    $this->emitFinalDelta($onEvent, false, $result);
                }

                return $result;
            }
        }

        // A single strong keyword phrase is enough; weak token overlap is not.
        if (! $best || $bestScore < 12) {
            $fallback = ChatbotLanguages::text($language, 'fallback');

            $result = $this->applyEscalation([
                'answer' => $fallback,
                'language' => $language,
                'entry_id' => null,
                'score' => $bestScore,
                'matched' => false,
                'confident' => false,
                'actions' => $this->actions($language, true),
                'suggest_lead' => true,
                'engine' => 'rules',
                'cached' => false,
                'sentiment' => $localSentiment['sentiment'],
                'escalated' => false,
            ], $localSentiment['sentiment'], $localSentiment['frustrated']);

            $this->emitFinalDelta($onEvent, $streaming, $result);

            return $result;
        }

        $answer = ChatbotHelper::entryAnswer($best, $language);

        $suggestLead = in_array($best['category'] ?? '', ['sales', 'pricing'], true)
            || in_array($best['name'] ?? '', ['Talk to a human', 'WhatsApp', 'Contact details'], true);

        $result = $this->applyEscalation([
            'answer' => $answer,
            'language' => $language,
            'entry_id' => $best['id'] ?? null,
            'entry_name' => $best['name'] ?? null,
            'score' => $bestScore,
            'matched' => true,
            'confident' => true,
            'actions' => $this->actions($language, $suggestLead),
            'suggest_lead' => $suggestLead,
            'engine' => 'rules',
            'cached' => false,
            'sentiment' => $localSentiment['sentiment'],
            'escalated' => false,
        ], $localSentiment['sentiment'], $localSentiment['frustrated']);

        $this->emitFinalDelta($onEvent, $streaming, $result);

        return $result;
    }

    /**
     * All entries with a positive score, best first.
     *
     * @return array<int, array{entry: array, score: int}>
     */
    public function ranked(string $normalized, array $tokens): array
    {
        $ranked = [];

        foreach (ChatbotHelper::entries() as $entry) {
            $score = $this->score($normalized, $tokens, $entry);

            if ($score > 0) {
                $ranked[] = ['entry' => $entry, 'score' => $score];
            }
        }

        usort($ranked, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return $ranked;
    }

    public function detectLanguage(string $message): string
    {
        return ChatbotLanguages::resolve($message);
    }

    public function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        // Arabic normalization: strip diacritics, unify alef / ya / ta marbuta.
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $text);
        $text = str_replace(
            ['إ', 'أ', 'آ', 'ٱ', 'ى', 'ة', 'ؤ', 'ئ'],
            ['ا', 'ا', 'ا', 'ا', 'ي', 'ه', 'و', 'ي'],
            $text
        );

        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim((string) $text);
    }

    protected function tokens(string $normalized): array
    {
        $stop = [
            'the', 'a', 'an', 'is', 'are', 'do', 'does', 'you', 'your', 'i', 'me', 'my',
            'can', 'could', 'please', 'what', 'how', 'to', 'for', 'of', 'in', 'on', 'and',
            'or', 'with', 'about', 'tell', 'want', 'need', 'get', 'give', 'show', 'it', 'this', 'that',
        ];

        $tokens = array_filter(explode(' ', $normalized), fn ($token) => $token !== '' && ! in_array($token, $stop, true));

        return array_values(array_unique($tokens));
    }

    protected function stripArabicArticle(string $token): string
    {
        // Arabic definite article: "الباقات" should match the keyword "باقات".
        if (mb_strlen($token, 'UTF-8') > 4 && str_starts_with($token, 'ال')) {
            return mb_substr($token, 2, null, 'UTF-8');
        }

        return $token;
    }

    protected function score(string $normalized, array $tokens, array $entry): int
    {
        $score = 0;
        $keywords = array_filter(array_map('trim', explode(',', ChatbotHelper::entryKeywords($entry))));
        $strippedTokens = array_map(fn ($token) => $this->stripArabicArticle($token), $tokens);

        foreach ($keywords as $keyword) {
            $keywordNormalized = $this->normalize($keyword);

            if ($keywordNormalized === '') {
                continue;
            }

            if (str_contains(' ' . $normalized . ' ', ' ' . $keywordNormalized . ' ')) {
                $words = substr_count($keywordNormalized, ' ') + 1;
                $score += $words >= 2 ? 30 : 18;
                continue;
            }

            // Token match: every keyword word present (Arabic article ignored).
            $keywordTokens = array_map(
                fn ($token) => $this->stripArabicArticle($token),
                explode(' ', $keywordNormalized)
            );

            if ($keywordTokens && array_diff($keywordTokens, $strippedTokens) === []) {
                $score += count($keywordTokens) >= 2 ? 24 : 16;
            }
        }

        // Token overlap with the entry name and keywords (small weight).
        $haystack = $this->normalize(($entry['name'] ?? '') . ' ' . ChatbotHelper::entryKeywords($entry));
        $haystackTokens = array_unique(array_map(
            fn ($token) => $this->stripArabicArticle($token),
            explode(' ', $haystack)
        ));

        foreach ($strippedTokens as $token) {
            if (mb_strlen($token, 'UTF-8') >= 3 && in_array($token, $haystackTokens, true)) {
                $score += 3;
            }
        }

        if ($score > 0) {
            $score += (int) ($entry['priority'] ?? 0) / 10;
        }

        return (int) round($score);
    }

    /**
     * Self-improvement loop: when the AI confidently answers a question
     * the knowledge base does not cover yet, optionally save the Q&A as a
     * new entry. "review" saves it inactive for an admin to approve,
     * "live" activates it immediately, "off" disables the loop.
     */
    protected function autoAddToKnowledge(string $message, string $language, string $answer, array $tokens): void
    {
        $mode = (string) ChatbotHelper::getSetting('trevora_chatbot_auto_add_mode', 'review');

        if ($mode === 'off' || ! \Illuminate\Support\Facades\Schema::hasTable('trevora_chatbot_entries')) {
            return;
        }

        try {
            $hash = hash('sha256', $this->normalize($message));

            $existing = \Botble\TrevoraChatbot\Models\UnansweredQuestion::query()
                ->where('question_hash', $hash)
                ->whereIn('status', ['auto_added', 'added', 'dismissed'])
                ->exists();

            if ($existing) {
                return;
            }

            $keywords = implode(', ', array_slice($tokens, 0, 8));

            $entry = \Botble\TrevoraChatbot\Models\ChatbotEntry::query()->create([
                'name' => mb_substr(trim($message), 0, 120),
                'category' => 'auto',
                'keywords' => $keywords,
                'keywords_map' => [$language => $keywords],
                'answer_en' => $language === 'en' ? $answer : '',
                'answer_ar' => $language === 'ar' ? $answer : null,
                'answers' => [$language => $answer],
                'priority' => 0,
                'order' => 999,
                'is_active' => $mode === 'live',
            ]);

            \Botble\TrevoraChatbot\Models\UnansweredQuestion::query()->updateOrCreate(
                ['question_hash' => $hash],
                [
                    'question' => $message,
                    'language' => $language,
                    'sample_answer' => $answer,
                    'status' => 'auto_added',
                    'entry_id' => $entry->id,
                    'last_asked_at' => now(),
                ]
            );
        } catch (\Throwable) {
            // Auto-add must never break the chat.
        }
    }

    protected function emitFinalDelta(?callable $onEvent, bool $streaming, array $result): void
    {
        // Non-AI paths (cache, rules, streaming disabled) deliver the
        // complete answer as one delta; AI streaming emits its own deltas.
        if ($onEvent !== null) {
            $onEvent('delta', (string) ($result['answer'] ?? ''));
        }
    }

    /**
     * Sentiment escalation: a frustrated visitor gets an empathetic
     * opening, a prominent human-handover action and the lead form.
     * The public controller also emails the team (throttled).
     */
    protected function applyEscalation(array $result, string $sentiment, bool $escalated): array
    {
        $result['sentiment'] = $sentiment;
        $result['escalated'] = $escalated;

        if (! $escalated) {
            return $result;
        }

        $language = (string) ($result['language'] ?? 'en');
        $ui = ChatbotLanguages::ui($language);
        $intro = $ui['escalation_intro'] ?? '';

        if ($intro !== '' && ! str_starts_with((string) ($result['answer'] ?? ''), $intro)) {
            $result['answer'] = $intro . "\n\n" . (string) ($result['answer'] ?? '');
        }

        $result['suggest_lead'] = true;

        $humanAction = [
            'label' => $ui['human'] ?? 'Talk to a human',
            'url' => '#handover',
            'type' => 'human',
        ];

        $actions = array_values(array_filter($result['actions'] ?? [], fn ($action) => ($action['type'] ?? '') !== 'human'));
        array_unshift($actions, $humanAction);
        $result['actions'] = $actions;

        return $result;
    }

    protected function actions(string $language, bool $suggestLead): array
    {
        $whatsapp = ChatbotHelper::getSetting('trevora_chatbot_whatsapp');
        $phone = ChatbotHelper::getSetting('trevora_chatbot_phone');
        $phoneHref = 'tel:' . preg_replace('/[^0-9+]/', '', (string) $phone);

        $ui = ChatbotLanguages::ui($language);

        $actions = [
            [
                'label' => $ui['whatsapp'],
                'url' => $whatsapp,
                'type' => 'whatsapp',
            ],
            [
                'label' => $language === 'ar' ? $ui['call'] : $ui['call'] . ' ' . $phone,
                'url' => $phoneHref,
                'type' => 'call',
            ],
            [
                'label' => $ui['consultation'],
                'url' => url('/#contact'),
                'type' => 'link',
            ],
        ];

        if ((bool) ChatbotHelper::getSetting('trevora_chatbot_booking_enabled', true)) {
            $actions[] = [
                'label' => $ui['book_call'],
                'url' => '#booking',
                'type' => 'booking',
            ];
        }

        if ((bool) ChatbotHelper::getSetting('trevora_chatbot_quote_enabled', false)) {
            $actions[] = [
                'label' => $ui['quote'],
                'url' => '#quote',
                'type' => 'quote',
            ];
        }

        if ($suggestLead) {
            $actions[] = [
                'label' => $ui['leave_details'],
                'url' => '#lead',
                'type' => 'lead',
            ];
        }

        if ((bool) ChatbotHelper::getSetting('trevora_chatbot_whatsapp_summary_enabled', true)) {
            $actions[] = [
                'label' => $ui['whatsapp_summary'],
                'url' => '#whatsapp-summary',
                'type' => 'whatsapp_summary',
            ];
        }

        if ((bool) ChatbotHelper::getSetting('trevora_chatbot_handover_enabled', true)) {
            $actions[] = [
                'label' => $ui['human'],
                'url' => '#handover',
                'type' => 'human',
            ];
        }

        return $actions;
    }
}
