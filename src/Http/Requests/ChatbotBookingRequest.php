<?php

namespace Botble\TrevoraChatbot\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ChatbotBookingRequest extends Request
{
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['booked', 'cancelled', 'completed'])],
        ];
    }
}
