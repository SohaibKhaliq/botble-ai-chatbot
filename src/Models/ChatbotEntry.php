<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class ChatbotEntry extends BaseModel
{
    protected $table = 'trevora_chatbot_entries';

    protected $fillable = [
        'name',
        'category',
        'keywords',
        'keywords_map',
        'answer_en',
        'answer_ar',
        'answers',
        'priority',
        'order',
        'is_active',
    ];

    protected $casts = [
        'priority' => 'integer',
        'order' => 'integer',
        'is_active' => 'boolean',
        'answers' => 'array',
        'keywords_map' => 'array',
    ];

    /** Answer in a locale, falling back to the default locale then English. */
    public function answerFor(string $locale): string
    {
        $answers = is_array($this->answers) ? $this->answers : [];

        return (string) ($answers[$locale]
            ?? $answers[\Botble\TrevoraChatbot\Supports\ChatbotLanguages::defaultLocale()]
            ?? $answers['en']
            ?? $this->answer_en);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderByDesc('priority')
            ->orderBy('order')
            ->orderBy('id');
    }
}
