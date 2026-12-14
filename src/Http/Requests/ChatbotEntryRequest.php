<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Base\Rules\OnOffRule;
use Botble\Support\Http\Requests\Request;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class ChatbotEntryRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => [new OnOffRule()],
        ];

        $defaultLocale = ChatbotLanguages::defaultLocale();

        foreach (ChatbotLanguages::configured() as $locale) {
            $rules['keywords_' . $locale] = ['nullable', 'string', 'max:5000'];
            $rules['answer_' . $locale] = $locale === $defaultLocale
                ? ['required', 'string']
                : ['nullable', 'string'];
        }

        return $rules;
    }

    /**
     * Pack the per-language form fields into the answers / keywords_map
     * columns and keep the legacy EN/AR columns in sync.
     */
    public function entryData(): array
    {
        $validated = $this->validated();
        $answers = [];
        $keywordsMap = [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $answer = trim((string) ($validated['answer_' . $locale] ?? ''));
            $keywords = trim((string) ($validated['keywords_' . $locale] ?? ''));

            if ($answer !== '') {
                $answers[$locale] = $answer;
            }

            if ($keywords !== '') {
                $keywordsMap[$locale] = $keywords;
            }

            unset($validated['answer_' . $locale], $validated['keywords_' . $locale]);
        }

        $defaultLocale = ChatbotLanguages::defaultLocale();

        $validated['answers'] = $answers;
        $validated['keywords_map'] = $keywordsMap;
        $validated['answer_en'] = $answers['en'] ?? $answers[$defaultLocale] ?? '';
        $validated['answer_ar'] = $answers['ar'] ?? null;
        $validated['keywords'] = $keywordsMap['en'] ?? $keywordsMap[$defaultLocale] ?? '';

        return $validated;
    }
}
