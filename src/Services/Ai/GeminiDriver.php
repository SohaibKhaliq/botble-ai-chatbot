<?php

namespace Botble\TrevoraChatbot\Services\Ai;

use Botble\TrevoraChatbot\Services\Ai\Concerns\ReadsSseStream;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiDriver
{
    use ReadsSseStream;

    protected const FALLBACK_MODEL = 'gemini-3.8-flash';

    public function chat(array $slot, string $system, array $history, string $message): ?array
    {
        $payload = $this->payload($system, $history, $message);

        $result = $this->callModel($slot, $slot['model'], $payload);

        // A retired or mistyped model id answers 404; retry once on the current Flash model.
        if ($result === 'model_not_found' && $slot['model'] !== self::FALLBACK_MODEL) {
            $result = $this->callModel($slot, self::FALLBACK_MODEL, $payload);
        }

        return is_array($result) ? $result : null;
    }

    public function stream(array $slot, string $system, array $history, string $message, callable $onDelta): ?array
    {
        $payload = $this->payload($system, $history, $message);

        $result = $this->streamModel($slot, $slot['model'], $payload, $onDelta);

        if ($result === 'model_not_found' && $slot['model'] !== self::FALLBACK_MODEL) {
            $result = $this->streamModel($slot, self::FALLBACK_MODEL, $payload, $onDelta);
        }

        return is_array($result) ? $result : null;
    }

    protected function payload(string $system, array $history, string $message): array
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

        return [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'maxOutputTokens' => 700,
            ],
        ];
    }

    protected function callModel(array $slot, string $model, array $payload): array|string|null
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

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        return [
            'text' => $text,
            'usage' => [
                'input' => (int) ($response->json('usageMetadata.promptTokenCount') ?? 0),
                'output' => (int) ($response->json('usageMetadata.candidatesTokenCount') ?? 0),
            ],
        ];
    }

    protected function streamModel(array $slot, string $model, array $payload, callable $onDelta): array|string|null
    {
        $baseUrl = $slot['base_url'] !== '' ? $slot['base_url'] : 'https://generativelanguage.googleapis.com/v1beta';

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $slot['api_key'],
                'Content-Type' => 'application/json',
                'Accept' => 'text/event-stream',
            ])
                ->withOptions(['stream' => true])
                ->connectTimeout(5)
                ->timeout(30)
                ->post($baseUrl . '/models/' . $model . ':streamGenerateContent?alt=sse', $payload);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Gemini stream failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if ($response->status() === 404) {
            return 'model_not_found';
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Gemini stream HTTP error', [
                'status' => $response->status(),
                'model' => $model,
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

                $delta = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if (is_string($delta) && $delta !== '') {
                    $text .= $delta;
                    $onDelta($delta);
                }

                if (isset($decoded['usageMetadata'])) {
                    $usage = [
                        'input' => (int) ($decoded['usageMetadata']['promptTokenCount'] ?? $usage['input']),
                        'output' => (int) ($decoded['usageMetadata']['candidatesTokenCount'] ?? $usage['output']),
                    ];
                }
            });
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Gemini stream read failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (trim($text) === '') {
            return null;
        }

        return ['text' => $text, 'usage' => $usage];
    }
}
