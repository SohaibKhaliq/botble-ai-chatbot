<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicDriver
{
    public function chat(array $slot, string $system, array $history, string $message): ?string
    {
        if ($slot['model'] === '') {
            return null;
        }

        $messages = [];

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

        $baseUrl = $slot['base_url'] !== '' ? $slot['base_url'] : 'https://api.anthropic.com/v1';

        try {
            $response = Http::withHeaders([
                'x-api-key' => $slot['api_key'],
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(20)
                ->post($baseUrl . '/messages', [
                    'model' => $slot['model'],
                    'system' => $system,
                    'messages' => $messages,
                    'max_tokens' => 700,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Anthropic request failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Anthropic HTTP error', [
                'status' => $response->status(),
                'model' => $slot['model'],
            ]);

            return null;
        }

        $text = $response->json('content.0.text');

        return is_string($text) && trim($text) !== '' ? $text : null;
    }
}
