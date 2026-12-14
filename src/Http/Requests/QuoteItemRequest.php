<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class QuoteItemRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'unit_price' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:60'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];

        foreach (ChatbotLanguages::configured() as $locale) {
            $rules['name_' . $locale] = $locale === ChatbotLanguages::defaultLocale()
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'];
            $rules['description_' . $locale] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    public function itemData(): array
    {
        $names = [];
        $descriptions = [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $name = trim((string) $this->input('name_' . $locale, ''));

            if ($name !== '') {
                $names[$locale] = $name;
            }

            $description = trim((string) $this->input('description_' . $locale, ''));

            if ($description !== '') {
                $descriptions[$locale] = $description;
            }
        }

        return [
            'names' => $names,
            'descriptions' => $descriptions,
            'unit_price' => (float) $this->input('unit_price', 0),
            'unit' => trim((string) $this->input('unit', 'item')) ?: 'item',
            'order' => (int) $this->input('order', 0),
            'is_active' => (bool) $this->input('is_active', true),
        ];
    }
}
