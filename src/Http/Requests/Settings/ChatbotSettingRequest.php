<?php

namespace Botble\TrevoraChatbot\Http\Requests\Settings;

use Botble\Base\Rules\OnOffRule;
use Botble\Support\Http\Requests\Request;

class ChatbotSettingRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'trevora_chatbot_enabled' => [new OnOffRule()],
            'trevora_chatbot_bot_name' => ['nullable', 'string', 'max:100'],
            'trevora_chatbot_welcome' => ['nullable', 'string'],
            'trevora_chatbot_welcome_ar' => ['nullable', 'string'],
            'trevora_chatbot_show_prices' => [new OnOffRule()],
            'trevora_chatbot_ai_enabled' => [new OnOffRule()],
            'trevora_chatbot_ai_strategy' => ['nullable', 'string', 'in:round_robin,priority'],
            'trevora_chatbot_quick_replies' => ['nullable', 'string'],
            'trevora_chatbot_quick_replies_ar' => ['nullable', 'string'],
            'trevora_chatbot_phone' => ['nullable', 'string', 'max:60'],
            'trevora_chatbot_whatsapp' => ['nullable', 'string', 'max:255'],
            'trevora_chatbot_email' => ['nullable', 'email', 'max:255'],
            'trevora_chatbot_careers_email' => ['nullable', 'email', 'max:255'],
            'trevora_chatbot_address' => ['nullable', 'string'],
            'trevora_chatbot_hours' => ['nullable', 'string'],
            'trevora_chatbot_facebook' => ['nullable', 'string', 'max:255'],
            'trevora_chatbot_instagram' => ['nullable', 'string', 'max:255'],
            'trevora_chatbot_linkedin' => ['nullable', 'string', 'max:255'],
            'trevora_chatbot_lead_email' => ['nullable', 'email', 'max:255'],
            'trevora_chatbot_primary_color' => ['nullable', 'string', 'max:20'],
            'trevora_chatbot_fallback' => ['nullable', 'string'],
            'trevora_chatbot_fallback_ar' => ['nullable', 'string'],
            'trevora_chatbot_package_basic_name' => ['nullable', 'string', 'max:100'],
            'trevora_chatbot_package_basic_price' => ['nullable', 'string', 'max:50'],
            'trevora_chatbot_package_basic_features' => ['nullable', 'string'],
            'trevora_chatbot_package_standard_name' => ['nullable', 'string', 'max:100'],
            'trevora_chatbot_package_standard_price' => ['nullable', 'string', 'max:50'],
            'trevora_chatbot_package_standard_features' => ['nullable', 'string'],
            'trevora_chatbot_package_premium_name' => ['nullable', 'string', 'max:100'],
            'trevora_chatbot_package_premium_price' => ['nullable', 'string', 'max:50'],
            'trevora_chatbot_package_premium_features' => ['nullable', 'string'],
        ];

        $providers = implode(',', array_keys(\Botble\TrevoraChatbot\Supports\AiProviders::presets()));

        for ($slot = 1; $slot <= \Botble\TrevoraChatbot\Supports\AiProviders::SLOT_COUNT; $slot++) {
            $prefix = 'trevora_chatbot_ai_slot_' . $slot . '_';
            $rules[$prefix . 'enabled'] = [new OnOffRule()];
            $rules[$prefix . 'provider'] = ['nullable', 'string', 'in:' . $providers];
            $rules[$prefix . 'model'] = ['nullable', 'string', 'max:150'];
            $rules[$prefix . 'api_key'] = ['nullable', 'string', 'max:255'];
            $rules[$prefix . 'base_url'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
