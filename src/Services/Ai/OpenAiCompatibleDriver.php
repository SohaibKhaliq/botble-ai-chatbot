<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiCompatibleDriver
{
    public function chat(array $slot, string $system, array $history, string $message): ?string
    {
        if ($slot['base_url'] === '' || $slot['model'] === '') {
            return null;
        }

        $messages = [
            ['role' => 'system', 'content' => $system],
        ];

        foreach (array_slice($history, -6) as $turn) {
            $text = trim((string) ($turn['text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $messages[] = [
                'role' => ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user',
                'content' => mb_substr($text, 0, 1000),
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $slot['api_key'],
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(20)
                ->post($slot['base_url'] . '/chat/completions', [
                    'model' => $slot['model'],
                    'messages' => $messages,
                    'max_tokens' => 700,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot AI request failed', [
                'provider' => $slot['provider'],
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot AI HTTP error', [
                'provider' => $slot['provider'],
                'status' => $response->status(),
                'model' => $slot['model'],
            ]);

            return null;
        }

        $text = $response->json('choices.0.message.content');

        return is_string($text) && trim($text) !== '' ? $text : null;
    }
}
