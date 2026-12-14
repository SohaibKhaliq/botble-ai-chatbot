<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class QualificationStepRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];

        foreach (ChatbotLanguages::configured() as $locale) {
            $rules['question_' . $locale] = $locale === ChatbotLanguages::defaultLocale()
                ? ['required', 'string', 'max:500']
                : ['nullable', 'string', 'max:500'];
            $rules['options_' . $locale] = ['nullable', 'string', 'max:3000'];
        }

        return $rules;
    }

    public function stepData(): array
    {
        $questions = [];
        $options = [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $question = trim((string) $this->input('question_' . $locale, ''));

            if ($question !== '') {
                $questions[$locale] = $question;
            }

            $lines = preg_split('/\r\n|\r|\n/', (string) $this->input('options_' . $locale, '')) ?: [];
            $list = array_values(array_filter(array_map(fn ($line) => trim((string) $line), $lines)));

            if ($list !== []) {
                $options[$locale] = $list;
            }
        }

        return [
            'questions' => $questions,
            'options' => $options,
            'order' => (int) $this->input('order', 0),
            'is_active' => (bool) $this->input('is_active', true),
        ];
    }
}
