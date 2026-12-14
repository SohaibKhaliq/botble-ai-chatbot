<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ChatbotHandoverRequest extends Request
{
    public function rules(): array
    {
        return [
            'admin_reply' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['open', 'replied', 'closed'])],
        ];
    }
}
