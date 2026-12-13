<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Base\Rules\OnOffRule;
use Botble\Support\Http\Requests\Request;

class ChatbotEntryRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'keywords' => ['nullable', 'string', 'max:5000'],
            'answer_en' => ['required', 'string'],
            'answer_ar' => ['nullable', 'string'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => [new OnOffRule()],
        ];
    }
}
