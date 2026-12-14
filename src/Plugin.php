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
    }

    public static function remove(): void
    {
        Schema::dropIfExists('trevora_chatbot_messages');
        Schema::dropIfExists('trevora_chatbot_leads');
        Schema::dropIfExists('trevora_chatbot_entries');

        Setting::delete([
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
            'trevora_chatbot_seeded',
        ]);
    }
}
