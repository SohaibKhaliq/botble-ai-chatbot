<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Botble\TrevoraChatbot\Services\Ai\Concerns\ReadsSseStream;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiCompatibleDriver
{
    use ReadsSseStream;

    public function chat(array $slot, string $system, array $history, string $message): ?array
    {
        if ($slot['base_url'] === '' || $slot['model'] === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $slot['api_key'],
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(20)
                ->post($slot['base_url'] . '/chat/completions', [
                    'model' => $slot['model'],
                    'messages' => $this->messages($system, $history, $message),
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

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        return [
            'text' => $text,
            'usage' => [
                'input' => (int) ($response->json('usage.prompt_tokens') ?? 0),
                'output' => (int) ($response->json('usage.completion_tokens') ?? 0),
            ],
        ];
    }

    public function stream(array $slot, string $system, array $history, string $message, callable $onDelta): ?array
    {
        if ($slot['base_url'] === '' || $slot['model'] === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $slot['api_key'],
                'Content-Type' => 'application/json',
                'Accept' => 'text/event-stream',
            ])
                ->withOptions(['stream' => true])
                ->connectTimeout(5)
                ->timeout(30)
                ->post($slot['base_url'] . '/chat/completions', [
                    'model' => $slot['model'],
                    'messages' => $this->messages($system, $history, $message),
                    'max_tokens' => 700,
                    'stream' => true,
                    'stream_options' => ['include_usage' => true],
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot AI stream failed', [
                'provider' => $slot['provider'],
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot AI stream HTTP error', [
                'provider' => $slot['provider'],
                'status' => $response->status(),
                'model' => $slot['model'],
            ]);

            return null;
        }

        $text = '';
        $usage = ['input' => 0, 'output' => 0];

        try {
            $this->readSse($response, function (string $data) use (&$text, &$usage, $onDelta): void {
                if ($data === '[DONE]') {
                    return;
                }

                $decoded = json_decode($data, true);

                if (! is_array($decoded)) {
                    return;
                }

                $delta = $decoded['choices'][0]['delta']['content'] ?? null;

                if (is_string($delta) && $delta !== '') {
                    $text .= $delta;
                    $onDelta($delta);
                }

                if (isset($decoded['usage']) && is_array($decoded['usage'])) {
                    $usage = [
                        'input' => (int) ($decoded['usage']['prompt_tokens'] ?? $usage['input']),
                        'output' => (int) ($decoded['usage']['completion_tokens'] ?? $usage['output']),
                    ];
                }
            });
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot AI stream read failed', [
                'provider' => $slot['provider'],
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if (trim($text) === '') {
            return null;
        }

        return ['text' => $text, 'usage' => $usage];
    }

    protected function messages(string $system, array $history, string $message): array
    {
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

        return $messages;
    }
}
