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
            'trevora_chatbot_languages' => ['nullable', 'array'],
            'trevora_chatbot_languages.*' => ['string', 'max:20'],
            'trevora_chatbot_default_language' => ['nullable', 'string', 'max:20'],
            'trevora_chatbot_show_prices' => [new OnOffRule()],
            'trevora_chatbot_ai_enabled' => [new OnOffRule()],
            'trevora_chatbot_ai_strategy' => ['nullable', 'string', 'in:round_robin,priority'],
            'trevora_chatbot_cache_enabled' => [new OnOffRule()],
            'trevora_chatbot_cache_ttl_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'trevora_chatbot_ai_daily_cost_cap' => ['nullable', 'numeric', 'min:0'],
            'trevora_chatbot_ai_monthly_cost_cap' => ['nullable', 'numeric', 'min:0'],
            'trevora_chatbot_ai_daily_request_cap' => ['nullable', 'integer', 'min:0'],
            'trevora_chatbot_auto_add_mode' => ['nullable', 'string', 'in:off,review,live'],
            'trevora_chatbot_streaming_enabled' => [new OnOffRule()],
            'trevora_chatbot_escalation_email_enabled' => [new OnOffRule()],
            'trevora_chatbot_personality_tone' => ['nullable', 'string', 'in:professional,friendly,concise,sales'],
            'trevora_chatbot_personality_length' => ['nullable', 'string', 'in:short,medium,detailed'],
            'trevora_chatbot_personality_emoji' => [new OnOffRule()],
            'trevora_chatbot_personality_custom' => ['nullable', 'string', 'max:1000'],
            'trevora_chatbot_booking_enabled' => [new OnOffRule()],
            'trevora_chatbot_booking_duration' => ['nullable', 'integer', 'min:10', 'max:240'],
            'trevora_chatbot_booking_timezone' => ['nullable', 'string', 'max:60'],
            'trevora_chatbot_booking_start_hour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'trevora_chatbot_booking_end_hour' => ['nullable', 'integer', 'min:1', 'max:24'],
            'trevora_chatbot_booking_days' => ['nullable', 'array'],
            'trevora_chatbot_booking_days.*' => ['integer', 'min:1', 'max:7'],
            'trevora_chatbot_booking_lead_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'trevora_chatbot_booking_reminder_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'trevora_chatbot_google_calendar_enabled' => [new OnOffRule()],
            'trevora_chatbot_google_calendar_id' => ['nullable', 'string', 'max:255'],
            'trevora_chatbot_google_service_account_json' => ['nullable', 'string', 'max:10000'],
            'trevora_chatbot_qualification_enabled' => [new OnOffRule()],
            'trevora_chatbot_handover_enabled' => [new OnOffRule()],
            'trevora_chatbot_whatsapp_summary_enabled' => [new OnOffRule()],
            'trevora_chatbot_greetings_enabled' => [new OnOffRule()],
            'trevora_chatbot_quote_enabled' => [new OnOffRule()],
            'trevora_chatbot_quote_currency' => ['nullable', 'string', 'max:10'],
            'trevora_chatbot_quote_note' => ['nullable', 'string', 'max:500'],
            'trevora_chatbot_voice_input_enabled' => [new OnOffRule()],
            'trevora_chatbot_voice_output_enabled' => [new OnOffRule()],
            'trevora_chatbot_history_enabled' => [new OnOffRule()],
            'trevora_chatbot_lead_alert_instant' => [new OnOffRule()],
            'trevora_chatbot_lead_digest_enabled' => [new OnOffRule()],
            'trevora_chatbot_lead_digest_hour' => ['nullable', 'integer', 'min:0', 'max:23'],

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

        foreach (\Botble\TrevoraChatbot\Supports\ChatbotLanguages::configured() as $locale) {
            $rules['trevora_chatbot_welcome_' . $locale] = ['nullable', 'string'];
            $rules['trevora_chatbot_fallback_' . $locale] = ['nullable', 'string'];
            $rules['trevora_chatbot_placeholder_' . $locale] = ['nullable', 'string', 'max:255'];
            $rules['trevora_chatbot_quick_replies_' . $locale] = ['nullable', 'string'];
        }

        return $rules;
    }
}
