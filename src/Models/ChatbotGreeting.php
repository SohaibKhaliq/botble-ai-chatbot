<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class ChatbotGreeting extends BaseModel
{
    protected $table = 'trevora_chatbot_greetings';

    protected $fillable = [
        'name',
        'url_pattern',
        'delay_seconds',
        'messages',
        'is_active',
        'order',
    ];

    protected $casts = [
        'messages' => 'array',
        'delay_seconds' => 'integer',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function messageFor(string $locale, string $defaultLocale = 'en'): string
    {
        $messages = is_array($this->messages) ? $this->messages : [];

        return trim((string) ($messages[$locale] ?? $messages[$defaultLocale] ?? $messages['en'] ?? ''));
    }

    public function matchesUrl(string $url): bool
    {
        $pattern = trim((string) $this->url_pattern);

        if ($pattern === '' || $pattern === '*') {
            return true;
        }

        if (str_contains($pattern, '*')) {
            return fnmatch($pattern, $url) || fnmatch($pattern, (string) parse_url($url, PHP_URL_PATH));
        }

        return str_contains($url, $pattern);
    }
}
