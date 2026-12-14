<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class ChatbotGreetingRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'url_pattern' => ['required', 'string', 'max:500'],
            'delay_seconds' => ['required', 'integer', 'min:0', 'max:600'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];

        foreach (ChatbotLanguages::configured() as $locale) {
            $rules['message_' . $locale] = $locale === ChatbotLanguages::defaultLocale()
                ? ['required', 'string', 'max:1000']
                : ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    public function greetingData(): array
    {
        $messages = [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $message = trim((string) $this->input('message_' . $locale, ''));

            if ($message !== '') {
                $messages[$locale] = $message;
            }
        }

        return [
            'name' => $this->input('name'),
            'url_pattern' => $this->input('url_pattern'),
            'delay_seconds' => (int) $this->input('delay_seconds', 8),
            'messages' => $messages,
            'order' => (int) $this->input('order', 0),
            'is_active' => (bool) $this->input('is_active', true),
        ];
    }
}
