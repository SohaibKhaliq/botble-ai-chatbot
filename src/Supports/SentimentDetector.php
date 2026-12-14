<?php

namespace Botble\TrevoraChatbot\Supports;

/**
 * Lightweight frustration detection for visitor messages.
 * Works without AI so escalation also happens on the rule engine,
 * and combines with the AI sentiment flag when available.
 */
class SentimentDetector
{
    public static function detect(string $message, string $normalized = ''): array
    {
        $text = $normalized !== '' ? $normalized : mb_strtolower($message, 'UTF-8');
        $raw = mb_strtolower($message, 'UTF-8');
        $score = 0;
        $signals = [];

        $strong = [
            'angry', 'furious', 'frustrated', 'useless', 'terrible', 'worst', 'scam',
            'complaint', 'complain', 'refund', 'cancel my', 'not working', 'broken',
            'talk to a human', 'speak to a human', 'real person', 'human agent',
            'manager', 'supervisor', 'escalate', 'escalation', 'disappointed',
            'unacceptable', 'ridiculous', 'waste of time', 'no response', 'nobody replied',
            'غاضب', 'محبط', 'سيئ', 'شكوى', 'استرداد', 'الغاء', 'إلغاء', 'لا يعمل',
            'مدير', 'موظف', 'انسان', 'إنسان', 'تصعيد', 'خيبة', 'غير مقبول',
            'naraz', 'gussa', 'shikayat', 'insaan se baat', 'banda bhejo',
        ];

        $mild = [
            'urgent', 'asap', 'immediately', 'still waiting', 'waiting since',
            'problem', 'issue', 'error', 'failed', 'failing', 'slow', 'delayed',
            'عاجل', 'مشكلة', 'خطأ', 'بطيء', 'تأخير', 'انتظار',
        ];

        foreach ($strong as $phrase) {
            if (str_contains($text, $phrase) || str_contains($raw, $phrase)) {
                $score += 2;
                $signals[] = $phrase;
            }
        }

        foreach ($mild as $phrase) {
            if (str_contains($text, $phrase) || str_contains($raw, $phrase)) {
                $score += 1;
                $signals[] = $phrase;
            }
        }

        // Shouting signals: many exclamation marks or long all-caps text.
        if (substr_count($message, '!') >= 3) {
            $score += 1;
            $signals[] = 'exclamation';
        }

        $letters = preg_replace('/[^\p{L}]/u', '', $message) ?? '';

        if (mb_strlen($letters) >= 20 && $letters === mb_strtoupper($letters, 'UTF-8') && preg_match('/\p{Lu}/u', $letters)) {
            $score += 1;
            $signals[] = 'caps';
        }

        $frustrated = $score >= 2;

        return [
            'sentiment' => $frustrated ? 'frustrated' : 'neutral',
            'frustrated' => $frustrated,
            'score' => $score,
            'signals' => array_values(array_unique($signals)),
        ];
    }
}
