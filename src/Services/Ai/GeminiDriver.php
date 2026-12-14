<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiDriver
{
    protected const FALLBACK_MODEL = 'gemini-3.8-flash';

    public function chat(array $slot, string $system, array $history, string $message): ?string
    {
        $contents = [];

        foreach (array_slice($history, -6) as $turn) {
            $text = trim((string) ($turn['text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $contents[] = [
                'role' => ($turn['role'] ?? '') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => mb_substr($text, 0, 1000)]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'maxOutputTokens' => 700,
            ],
        ];

        $result = $this->callModel($slot, $slot['model'], $payload);

        // A retired or mistyped model id answers 404; retry once on the current Flash model.
        if ($result === 'model_not_found' && $slot['model'] !== self::FALLBACK_MODEL) {
            $result = $this->callModel($slot, self::FALLBACK_MODEL, $payload);
        }

        return is_string($result) && $result !== 'model_not_found' ? $result : null;
    }

    protected function callModel(array $slot, string $model, array $payload): ?string
    {
        $baseUrl = $slot['base_url'] !== '' ? $slot['base_url'] : 'https://generativelanguage.googleapis.com/v1beta';

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $slot['api_key'],
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl . '/models/' . $model . ':generateContent', $payload);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Gemini request failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if ($response->status() === 404) {
            return 'model_not_found';
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Gemini HTTP error', [
                'status' => $response->status(),
                'model' => $model,
            ]);

            return null;
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        return is_string($text) && trim($text) !== '' ? $text : null;
    }
}
