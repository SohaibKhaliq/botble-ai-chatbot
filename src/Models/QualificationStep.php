<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class QualificationStep extends BaseModel
{
    protected $table = 'trevora_chatbot_qualification_steps';

    protected $fillable = [
        'questions',
        'options',
        'is_active',
        'order',
    ];

    protected $casts = [
        'questions' => 'array',
        'options' => 'array',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function questionFor(string $locale, string $defaultLocale = 'en'): string
    {
        $questions = is_array($this->questions) ? $this->questions : [];

        return trim((string) ($questions[$locale] ?? $questions[$defaultLocale] ?? $questions['en'] ?? ''));
    }

    public function optionsFor(string $locale, string $defaultLocale = 'en'): array
    {
        $options = is_array($this->options) ? $this->options : [];
        $list = $options[$locale] ?? $options[$defaultLocale] ?? $options['en'] ?? [];

        if (is_string($list)) {
            $list = preg_split('/\r\n|\r|\n/', $list) ?: [];
        }

        return array_values(array_filter(array_map(fn ($item) => trim((string) $item), (array) $list)));
    }
}
