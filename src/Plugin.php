<?php

namespace Botble\TrevoraChatbot;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Botble\Setting\Facades\Setting;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Support\Facades\Schema;

class Plugin extends PluginOperationAbstract
{
    public static function activated(): void
    {
        ChatbotHelper::seedDefaults();
        ChatbotHelper::seedD4Defaults();
    }

    public static function remove(): void
    {
        Schema::dropIfExists('trevora_chatbot_messages');
        Schema::dropIfExists('trevora_chatbot_leads');
        Schema::dropIfExists('trevora_chatbot_entries');
        Schema::dropIfExists('trevora_chatbot_unanswered');
        Schema::dropIfExists('trevora_chatbot_ai_usage');
        Schema::dropIfExists('trevora_chatbot_bookings');
        Schema::dropIfExists('trevora_chatbot_handovers');
        Schema::dropIfExists('trevora_chatbot_greetings');
        Schema::dropIfExists('trevora_chatbot_qualification_steps');
        Schema::dropIfExists('trevora_chatbot_quote_items');

        $perLocale = [];

        foreach (array_keys(\Botble\TrevoraChatbot\Supports\ChatbotLanguages::all()) as $locale) {
            $perLocale[] = 'trevora_chatbot_welcome_' . $locale;
            $perLocale[] = 'trevora_chatbot_fallback_' . $locale;
            $perLocale[] = 'trevora_chatbot_placeholder_' . $locale;
            $perLocale[] = 'trevora_chatbot_quick_replies_' . $locale;
        }

        Setting::delete(array_merge($perLocale, [
            'trevora_chatbot_enabled',
            'trevora_chatbot_bot_name',
            'trevora_chatbot_welcome',
            'trevora_chatbot_welcome_ar',
            'trevora_chatbot_show_prices',
            'trevora_chatbot_phone',
            'trevora_chatbot_whatsapp',
            'trevora_chatbot_email',
            'trevora_chatbot_careers_email',
            'trevora_chatbot_address',
            'trevora_chatbot_hours',
            'trevora_chatbot_facebook',
            'trevora_chatbot_instagram',
            'trevora_chatbot_linkedin',
            'trevora_chatbot_lead_email',
            'trevora_chatbot_primary_color',
            'trevora_chatbot_fallback',
            'trevora_chatbot_fallback_ar',
            'trevora_chatbot_gemini_enabled',
            'trevora_chatbot_gemini_model',
            'trevora_chatbot_gemini_api_key',
            'trevora_chatbot_ai_enabled',
            'trevora_chatbot_ai_strategy',
            'trevora_chatbot_ai_slot_1_enabled',
            'trevora_chatbot_ai_slot_1_provider',
            'trevora_chatbot_ai_slot_1_model',
            'trevora_chatbot_ai_slot_1_api_key',
            'trevora_chatbot_ai_slot_1_base_url',
            'trevora_chatbot_ai_slot_2_enabled',
            'trevora_chatbot_ai_slot_2_provider',
            'trevora_chatbot_ai_slot_2_model',
            'trevora_chatbot_ai_slot_2_api_key',
            'trevora_chatbot_ai_slot_2_base_url',
            'trevora_chatbot_ai_slot_3_enabled',
            'trevora_chatbot_ai_slot_3_provider',
            'trevora_chatbot_ai_slot_3_model',
            'trevora_chatbot_ai_slot_3_api_key',
            'trevora_chatbot_ai_slot_3_base_url',
            'trevora_chatbot_ai_slot_4_enabled',
            'trevora_chatbot_ai_slot_4_provider',
            'trevora_chatbot_ai_slot_4_model',
            'trevora_chatbot_ai_slot_4_api_key',
            'trevora_chatbot_ai_slot_4_base_url',
            'trevora_chatbot_quick_replies',
            'trevora_chatbot_quick_replies_ar',
            'trevora_chatbot_cache_enabled',
            'trevora_chatbot_cache_ttl_hours',
            'trevora_chatbot_ai_daily_cost_cap',
            'trevora_chatbot_ai_monthly_cost_cap',
            'trevora_chatbot_ai_daily_request_cap',
            'trevora_chatbot_auto_add_mode',
            'trevora_chatbot_streaming_enabled',
            'trevora_chatbot_escalation_email_enabled',
            'trevora_chatbot_personality_tone',
            'trevora_chatbot_personality_length',
            'trevora_chatbot_personality_emoji',
            'trevora_chatbot_personality_custom',
            'trevora_chatbot_booking_enabled',
            'trevora_chatbot_booking_duration',
            'trevora_chatbot_booking_timezone',
            'trevora_chatbot_booking_start_hour',
            'trevora_chatbot_booking_end_hour',
            'trevora_chatbot_booking_days',
            'trevora_chatbot_booking_lead_hours',
            'trevora_chatbot_booking_reminder_hours',
            'trevora_chatbot_google_calendar_enabled',
            'trevora_chatbot_google_calendar_id',
            'trevora_chatbot_google_service_account_json',
            'trevora_chatbot_qualification_enabled',
            'trevora_chatbot_handover_enabled',
            'trevora_chatbot_whatsapp_summary_enabled',
            'trevora_chatbot_greetings_enabled',
            'trevora_chatbot_quote_enabled',
            'trevora_chatbot_quote_currency',
            'trevora_chatbot_quote_note',
            'trevora_chatbot_voice_input_enabled',
            'trevora_chatbot_voice_output_enabled',
            'trevora_chatbot_history_enabled',
            'trevora_chatbot_lead_alert_instant',
            'trevora_chatbot_lead_digest_enabled',
            'trevora_chatbot_lead_digest_hour',
            'trevora_chatbot_qualification_seeded',
            'trevora_chatbot_greetings_seeded',
            'trevora_chatbot_languages',
            'trevora_chatbot_default_language',
            'trevora_chatbot_seeded',
        ]));
    }
}
