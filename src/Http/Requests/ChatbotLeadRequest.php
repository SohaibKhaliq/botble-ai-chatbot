<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ChatbotLeadRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['new', 'contacted', 'closed'])],
        ];
    }
}
