<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Supports\ChatbotHelper;

class ChatbotEngine
{
    public function answer(string $message, array $history = []): array
    {
        $language = $this->detectLanguage($message);
        $normalized = $this->normalize($message);
        $tokens = $this->tokens($normalized);

        $ranked = $this->ranked($normalized, $tokens);
        $best = $ranked[0]['entry'] ?? null;
        $bestScore = $ranked[0]['score'] ?? 0;

        // The configured AI providers answer from the ranked knowledge
        // (round-robin with failover); the rule engine below remains the
        // fallback when every provider fails.
        $aiService = app(AiChatService::class);

        if ($aiService->isConfigured()) {
            $ai = $aiService->answer($message, $history, $language, $ranked);

            if ($ai !== null) {
                $confident = $ai['confident'] && $bestScore >= 12;
                $suggestLead = ! $ai['confident']
                    || in_array($best['category'] ?? '', ['sales', 'pricing'], true)
                    || in_array($best['name'] ?? '', ['Talk to a human', 'WhatsApp', 'Contact details'], true);

                return [
                    'answer' => $ai['answer'],
                    'language' => $language,
                    'entry_id' => $bestScore >= 12 ? ($best['id'] ?? null) : null,
                    'entry_name' => $bestScore >= 12 ? ($best['name'] ?? null) : null,
                    'score' => $bestScore,
                    'matched' => $confident,
                    'actions' => $this->actions($language, $suggestLead),
                    'suggest_lead' => $suggestLead,
                    'engine' => $ai['provider'] ?? 'ai',
                ];
            }
        }

        // A single strong keyword phrase is enough; weak token overlap is not.
        if (! $best || $bestScore < 12) {
            $fallback = $language === 'ar'
                ? ChatbotHelper::getSetting('trevora_chatbot_fallback_ar')
                : ChatbotHelper::getSetting('trevora_chatbot_fallback');

            return [
                'answer' => $fallback,
                'language' => $language,
                'entry_id' => null,
                'score' => $bestScore,
                'matched' => false,
                'actions' => $this->actions($language, true),
                'suggest_lead' => true,
                'engine' => 'rules',
            ];
        }

        $raw = $language === 'ar' && ! empty($best['answer_ar'])
            ? $best['answer_ar']
            : $best['answer_en'];

        $answer = ChatbotHelper::resolvePlaceholders((string) $raw, $language);

        $suggestLead = in_array($best['category'] ?? '', ['sales', 'pricing'], true)
            || in_array($best['name'] ?? '', ['Talk to a human', 'WhatsApp', 'Contact details'], true);

        return [
            'answer' => $answer,
            'language' => $language,
            'entry_id' => $best['id'] ?? null,
            'entry_name' => $best['name'] ?? null,
            'score' => $bestScore,
            'matched' => true,
            'actions' => $this->actions($language, $suggestLead),
            'suggest_lead' => $suggestLead,
            'engine' => 'rules',
        ];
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
        return preg_match('/\p{Arabic}/u', $message) ? 'ar' : 'en';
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
        $keywords = array_filter(array_map('trim', explode(',', (string) ($entry['keywords'] ?? ''))));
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
        $haystack = $this->normalize(($entry['name'] ?? '') . ' ' . ($entry['keywords'] ?? ''));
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

    protected function actions(string $language, bool $suggestLead): array
    {
        $whatsapp = ChatbotHelper::getSetting('trevora_chatbot_whatsapp');
        $phone = ChatbotHelper::getSetting('trevora_chatbot_phone');
        $phoneHref = 'tel:' . preg_replace('/[^0-9+]/', '', (string) $phone);

        $actions = [
            [
                'label' => $language === 'ar' ? 'واتساب' : 'WhatsApp us',
                'url' => $whatsapp,
                'type' => 'whatsapp',
            ],
            [
                'label' => $language === 'ar' ? 'اتصل بنا' : 'Call ' . $phone,
                'url' => $phoneHref,
                'type' => 'call',
            ],
            [
                'label' => $language === 'ar' ? 'استشارة مجانية' : 'Free consultation',
                'url' => url('/#contact'),
                'type' => 'link',
            ],
        ];

        if ($suggestLead) {
            $actions[] = [
                'label' => $language === 'ar' ? 'اترك بياناتي' : 'Leave my details',
                'url' => '#lead',
                'type' => 'lead',
            ];
        }

        return $actions;
    }
}
