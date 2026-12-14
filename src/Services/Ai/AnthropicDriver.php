<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Botble\TrevoraChatbot\Services\Ai\Concerns\ReadsSseStream;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicDriver
{
    use ReadsSseStream;

    public function chat(array $slot, string $system, array $history, string $message): ?array
    {
        if ($slot['model'] === '') {
            return null;
        }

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
                    'messages' => $this->messages($history, $message),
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

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        return [
            'text' => $text,
            'usage' => [
                'input' => (int) ($response->json('usage.input_tokens') ?? 0),
                'output' => (int) ($response->json('usage.output_tokens') ?? 0),
            ],
        ];
    }

    public function stream(array $slot, string $system, array $history, string $message, callable $onDelta): ?array
    {
        if ($slot['model'] === '') {
            return null;
        }

        $baseUrl = $slot['base_url'] !== '' ? $slot['base_url'] : 'https://api.anthropic.com/v1';

        try {
            $response = Http::withHeaders([
                'x-api-key' => $slot['api_key'],
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
                'Accept' => 'text/event-stream',
            ])
                ->withOptions(['stream' => true])
                ->connectTimeout(5)
                ->timeout(30)
                ->post($baseUrl . '/messages', [
                    'model' => $slot['model'],
                    'system' => $system,
                    'messages' => $this->messages($history, $message),
                    'max_tokens' => 700,
                    'stream' => true,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Anthropic stream failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Anthropic stream HTTP error', [
                'status' => $response->status(),
                'model' => $slot['model'],
            ]);

            return null;
        }

        $text = '';
        $usage = ['input' => 0, 'output' => 0];

        try {
            $this->readSse($response, function (string $data) use (&$text, &$usage, $onDelta): void {
                $decoded = json_decode($data, true);

                if (! is_array($decoded)) {
                    return;
                }

                $type = $decoded['type'] ?? '';

                if ($type === 'content_block_delta') {
                    $delta = $decoded['delta']['text'] ?? null;

                    if (is_string($delta) && $delta !== '') {
                        $text .= $delta;
                        $onDelta($delta);
                    }
                }

                if ($type === 'message_start' && isset($decoded['message']['usage'])) {
                    $usage['input'] = (int) ($decoded['message']['usage']['input_tokens'] ?? $usage['input']);
                    $usage['output'] = (int) ($decoded['message']['usage']['output_tokens'] ?? $usage['output']);
                }

                if ($type === 'message_delta' && isset($decoded['usage'])) {
                    $usage['output'] = (int) ($decoded['usage']['output_tokens'] ?? $usage['output']);
                }
            });
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Anthropic stream read failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (trim($text) === '') {
            return null;
        }

        return ['text' => $text, 'usage' => $usage];
    }

    protected function messages(array $history, string $message): array
    {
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

        return $messages;
    }
}
