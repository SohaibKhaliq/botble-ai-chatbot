<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class QuoteItem extends BaseModel
{
    protected $table = 'trevora_chatbot_quote_items';

    protected $fillable = [
        'names',
        'descriptions',
        'unit',
        'unit_price',
        'is_active',
        'order',
    ];

    protected $casts = [
        'names' => 'array',
        'descriptions' => 'array',
        'unit_price' => 'float',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function nameFor(string $locale, string $defaultLocale = 'en'): string
    {
        $names = is_array($this->names) ? $this->names : [];

        return trim((string) ($names[$locale] ?? $names[$defaultLocale] ?? $names['en'] ?? ''));
    }

    public function descriptionFor(string $locale, string $defaultLocale = 'en'): string
    {
        $descriptions = is_array($this->descriptions) ? $this->descriptions : [];

        return trim((string) ($descriptions[$locale] ?? $descriptions[$defaultLocale] ?? $descriptions['en'] ?? ''));
    }
}
