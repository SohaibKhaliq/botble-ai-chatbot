<?php

namespace Botble\TrevoraChatbot\Forms\Settings;

use Botble\Setting\Forms\SettingForm;
use Botble\TrevoraChatbot\Http\Requests\Settings\ChatbotSettingRequest;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;

class ChatbotSettingForm extends SettingForm
{
    public function buildForm(): void
    {
        parent::buildForm();

        $this
            ->setSectionTitle(trans('plugins/trevora-chatbot::chatbot.settings.name'))
            ->setSectionDescription(trans('plugins/trevora-chatbot::chatbot.settings.description'))
            ->setValidatorClass(ChatbotSettingRequest::class)
            ->add('trevora_chatbot_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.enabled'),
                'value' => old('trevora_chatbot_enabled', ChatbotHelper::getSetting('trevora_chatbot_enabled', true)),
            ])
            ->add('trevora_chatbot_bot_name', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.bot_name'),
                'value' => old('trevora_chatbot_bot_name', ChatbotHelper::getSetting('trevora_chatbot_bot_name')),
            ])
            ->add('trevora_chatbot_primary_color', 'customColor', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.primary_color'),
                'value' => old('trevora_chatbot_primary_color', ChatbotHelper::getSetting('trevora_chatbot_primary_color', '#FFB91D')),
            ])
            ->add('trevora_chatbot_languages', 'multiCheckList', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.languages'),
                'choices' => \Botble\TrevoraChatbot\Supports\ChatbotLanguages::all(),
                'value' => old('trevora_chatbot_languages', \Botble\TrevoraChatbot\Supports\ChatbotLanguages::configured()),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.languages_help')],
            ])
            ->add('trevora_chatbot_default_language', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.default_language'),
                'choices' => \Botble\TrevoraChatbot\Supports\ChatbotLanguages::all(),
                'selected' => old('trevora_chatbot_default_language', \Botble\TrevoraChatbot\Supports\ChatbotLanguages::defaultLocale()),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.default_language_help')],
            ])
            ->add('trevora_chatbot_show_prices', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.show_prices'),
                'value' => old('trevora_chatbot_show_prices', ChatbotHelper::getSetting('trevora_chatbot_show_prices', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.show_prices_help')],
            ])
            ->add('trevora_chatbot_ai_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_enabled'),
                'value' => old('trevora_chatbot_ai_enabled', \Botble\TrevoraChatbot\Supports\AiProviders::aiEnabled()),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_enabled_help')],
            ])
            ->add('trevora_chatbot_ai_strategy', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_strategy'),
                'choices' => [
                    'round_robin' => trans('plugins/trevora-chatbot::chatbot.settings.ai_strategy_round_robin'),
                    'priority' => trans('plugins/trevora-chatbot::chatbot.settings.ai_strategy_priority'),
                ],
                'selected' => old('trevora_chatbot_ai_strategy', \Botble\TrevoraChatbot\Supports\AiProviders::strategy()),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_strategy_help')],
            ]);

        $providerOptions = ['' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_unused')] + \Botble\TrevoraChatbot\Supports\AiProviders::options();

        for ($slot = 1; $slot <= \Botble\TrevoraChatbot\Supports\AiProviders::SLOT_COUNT; $slot++) {
            $prefix = 'trevora_chatbot_ai_slot_' . $slot . '_';
            $provider = (string) ChatbotHelper::getSetting($prefix . 'provider', '');
            $provider = $provider !== '' ? $provider : ($slot === 1 ? 'gemini' : '');
            $preset = \Botble\TrevoraChatbot\Supports\AiProviders::preset($provider !== '' ? $provider : 'gemini');
            $modelDefault = $slot === 1
                ? (string) ChatbotHelper::getSetting('trevora_chatbot_gemini_model', $preset['default_model'])
                : ($provider !== '' ? $preset['default_model'] : '');

            $this
                ->add($prefix . 'enabled', 'onOffCheckbox', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_enabled', ['slot' => $slot]),
                    'value' => old($prefix . 'enabled', ChatbotHelper::getSetting($prefix . 'enabled', $slot === 1)),
                ])
                ->add($prefix . 'provider', 'select', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_provider', ['slot' => $slot]),
                    'choices' => $providerOptions,
                    'selected' => old($prefix . 'provider', $provider),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_provider_help')],
                ])
                ->add($prefix . 'model', 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_model', ['slot' => $slot]),
                    'value' => old($prefix . 'model', ChatbotHelper::getSetting($prefix . 'model', $modelDefault)),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_model_help')],
                ])
                ->add($prefix . 'api_key', 'password', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_api_key', ['slot' => $slot]),
                    'value' => '',
                    'attr' => [
                        'placeholder' => \Botble\TrevoraChatbot\Supports\AiProviders::hasSavedSlotKey($slot) || ($slot === 1 && ChatbotHelper::hasSavedGeminiApiKey())
                            ? trans('plugins/trevora-chatbot::chatbot.settings.gemini_api_key_saved')
                            : trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_api_key_placeholder'),
                        'autocomplete' => 'new-password',
                    ],
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_api_key_help')],
                ])
                ->add($prefix . 'base_url', 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_base_url', ['slot' => $slot]),
                    'value' => old($prefix . 'base_url', ChatbotHelper::getSetting($prefix . 'base_url', '')),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.ai_slot_base_url_help')],
                ]);
        }

        $this
            ->add('trevora_chatbot_cache_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.cache_enabled'),
                'value' => old('trevora_chatbot_cache_enabled', ChatbotHelper::getSetting('trevora_chatbot_cache_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.cache_enabled_help')],
            ])
            ->add('trevora_chatbot_cache_ttl_hours', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.cache_ttl'),
                'value' => old('trevora_chatbot_cache_ttl_hours', ChatbotHelper::getSetting('trevora_chatbot_cache_ttl_hours', 24)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.cache_ttl_help')],
            ])
            ->add('trevora_chatbot_ai_daily_cost_cap', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.daily_cost_cap'),
                'value' => old('trevora_chatbot_ai_daily_cost_cap', ChatbotHelper::getSetting('trevora_chatbot_ai_daily_cost_cap', 0)),
                'attr' => ['step' => '0.01', 'min' => '0'],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.cost_cap_help')],
            ])
            ->add('trevora_chatbot_ai_monthly_cost_cap', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.monthly_cost_cap'),
                'value' => old('trevora_chatbot_ai_monthly_cost_cap', ChatbotHelper::getSetting('trevora_chatbot_ai_monthly_cost_cap', 0)),
                'attr' => ['step' => '0.01', 'min' => '0'],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.cost_cap_help')],
            ])
            ->add('trevora_chatbot_ai_daily_request_cap', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.daily_request_cap'),
                'value' => old('trevora_chatbot_ai_daily_request_cap', ChatbotHelper::getSetting('trevora_chatbot_ai_daily_request_cap', 0)),
                'attr' => ['min' => '0'],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.request_cap_help')],
            ])
            ->add('trevora_chatbot_auto_add_mode', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.auto_add_mode'),
                'choices' => [
                    'off' => trans('plugins/trevora-chatbot::chatbot.settings.auto_add_off'),
                    'review' => trans('plugins/trevora-chatbot::chatbot.settings.auto_add_review'),
                    'live' => trans('plugins/trevora-chatbot::chatbot.settings.auto_add_live'),
                ],
                'selected' => old('trevora_chatbot_auto_add_mode', ChatbotHelper::getSetting('trevora_chatbot_auto_add_mode', 'review')),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.auto_add_help')],
            ]);

        $this
            ->add('trevora_chatbot_streaming_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.streaming_enabled'),
                'value' => old('trevora_chatbot_streaming_enabled', ChatbotHelper::getSetting('trevora_chatbot_streaming_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.streaming_enabled_help')],
            ])
            ->add('trevora_chatbot_escalation_email_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.escalation_email_enabled'),
                'value' => old('trevora_chatbot_escalation_email_enabled', ChatbotHelper::getSetting('trevora_chatbot_escalation_email_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.escalation_email_help')],
            ])
            ->add('trevora_chatbot_personality_tone', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.personality_tone'),
                'choices' => [
                    'professional' => trans('plugins/trevora-chatbot::chatbot.settings.tone_professional'),
                    'friendly' => trans('plugins/trevora-chatbot::chatbot.settings.tone_friendly'),
                    'concise' => trans('plugins/trevora-chatbot::chatbot.settings.tone_concise'),
                    'sales' => trans('plugins/trevora-chatbot::chatbot.settings.tone_sales'),
                ],
                'selected' => old('trevora_chatbot_personality_tone', ChatbotHelper::getSetting('trevora_chatbot_personality_tone', 'professional')),
            ])
            ->add('trevora_chatbot_personality_length', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.personality_length'),
                'choices' => [
                    'short' => trans('plugins/trevora-chatbot::chatbot.settings.length_short'),
                    'medium' => trans('plugins/trevora-chatbot::chatbot.settings.length_medium'),
                    'detailed' => trans('plugins/trevora-chatbot::chatbot.settings.length_detailed'),
                ],
                'selected' => old('trevora_chatbot_personality_length', ChatbotHelper::getSetting('trevora_chatbot_personality_length', 'medium')),
            ])
            ->add('trevora_chatbot_personality_emoji', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.personality_emoji'),
                'value' => old('trevora_chatbot_personality_emoji', ChatbotHelper::getSetting('trevora_chatbot_personality_emoji', false)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.personality_emoji_help')],
            ])
            ->add('trevora_chatbot_personality_custom', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.personality_custom'),
                'value' => old('trevora_chatbot_personality_custom', ChatbotHelper::getSetting('trevora_chatbot_personality_custom', '')),
                'attr' => ['rows' => 3, 'maxlength' => 1000],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.personality_custom_help')],
            ]);

        $bookingDays = ChatbotHelper::getSetting('trevora_chatbot_booking_days', '[1,2,3,4,6,7]');
        $bookingDays = is_array($bookingDays) ? $bookingDays : (json_decode((string) $bookingDays, true) ?: [1, 2, 3, 4, 6, 7]);
        $serviceAccountSaved = trim((string) ChatbotHelper::getSetting('trevora_chatbot_google_service_account_json', '')) !== '';

        $this
            ->add('trevora_chatbot_booking_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_enabled'),
                'value' => old('trevora_chatbot_booking_enabled', ChatbotHelper::getSetting('trevora_chatbot_booking_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.booking_enabled_help')],
            ])
            ->add('trevora_chatbot_booking_duration', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_duration'),
                'value' => old('trevora_chatbot_booking_duration', ChatbotHelper::getSetting('trevora_chatbot_booking_duration', 30)),
                'attr' => ['min' => 10, 'max' => 240],
            ])
            ->add('trevora_chatbot_booking_timezone', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_timezone'),
                'value' => old('trevora_chatbot_booking_timezone', ChatbotHelper::getSetting('trevora_chatbot_booking_timezone', 'Asia/Qatar')),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.booking_timezone_help')],
            ])
            ->add('trevora_chatbot_booking_start_hour', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_start_hour'),
                'value' => old('trevora_chatbot_booking_start_hour', ChatbotHelper::getSetting('trevora_chatbot_booking_start_hour', 9)),
                'attr' => ['min' => 0, 'max' => 23],
            ])
            ->add('trevora_chatbot_booking_end_hour', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_end_hour'),
                'value' => old('trevora_chatbot_booking_end_hour', ChatbotHelper::getSetting('trevora_chatbot_booking_end_hour', 18)),
                'attr' => ['min' => 1, 'max' => 24],
            ])
            ->add('trevora_chatbot_booking_days', 'multiCheckList', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_days'),
                'choices' => [
                    1 => trans('plugins/trevora-chatbot::chatbot.settings.day_monday'),
                    2 => trans('plugins/trevora-chatbot::chatbot.settings.day_tuesday'),
                    3 => trans('plugins/trevora-chatbot::chatbot.settings.day_wednesday'),
                    4 => trans('plugins/trevora-chatbot::chatbot.settings.day_thursday'),
                    5 => trans('plugins/trevora-chatbot::chatbot.settings.day_friday'),
                    6 => trans('plugins/trevora-chatbot::chatbot.settings.day_saturday'),
                    7 => trans('plugins/trevora-chatbot::chatbot.settings.day_sunday'),
                ],
                'value' => old('trevora_chatbot_booking_days', array_map('intval', (array) $bookingDays)),
            ])
            ->add('trevora_chatbot_booking_lead_hours', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_lead_hours'),
                'value' => old('trevora_chatbot_booking_lead_hours', ChatbotHelper::getSetting('trevora_chatbot_booking_lead_hours', 2)),
                'attr' => ['min' => 0, 'max' => 720],
            ])
            ->add('trevora_chatbot_booking_reminder_hours', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.booking_reminder_hours'),
                'value' => old('trevora_chatbot_booking_reminder_hours', ChatbotHelper::getSetting('trevora_chatbot_booking_reminder_hours', 24)),
                'attr' => ['min' => 1, 'max' => 720],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.booking_reminder_help')],
            ])
            ->add('trevora_chatbot_google_calendar_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.google_calendar_enabled'),
                'value' => old('trevora_chatbot_google_calendar_enabled', ChatbotHelper::getSetting('trevora_chatbot_google_calendar_enabled', false)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.google_calendar_help')],
            ])
            ->add('trevora_chatbot_google_calendar_id', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.google_calendar_id'),
                'value' => old('trevora_chatbot_google_calendar_id', ChatbotHelper::getSetting('trevora_chatbot_google_calendar_id', '')),
            ])
            ->add('trevora_chatbot_google_service_account_json', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.google_service_account_json'),
                'value' => '',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => $serviceAccountSaved ? trans('plugins/trevora-chatbot::chatbot.settings.google_service_account_saved') : '',
                ],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.google_service_account_help')],
            ])
            ->add('trevora_chatbot_qualification_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.qualification_enabled'),
                'value' => old('trevora_chatbot_qualification_enabled', ChatbotHelper::getSetting('trevora_chatbot_qualification_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.qualification_enabled_help')],
            ])
            ->add('trevora_chatbot_handover_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.handover_enabled'),
                'value' => old('trevora_chatbot_handover_enabled', ChatbotHelper::getSetting('trevora_chatbot_handover_enabled', true)),
            ])
            ->add('trevora_chatbot_whatsapp_summary_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.whatsapp_summary_enabled'),
                'value' => old('trevora_chatbot_whatsapp_summary_enabled', ChatbotHelper::getSetting('trevora_chatbot_whatsapp_summary_enabled', true)),
            ])
            ->add('trevora_chatbot_greetings_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.greetings_enabled'),
                'value' => old('trevora_chatbot_greetings_enabled', ChatbotHelper::getSetting('trevora_chatbot_greetings_enabled', true)),
            ])
            ->add('trevora_chatbot_quote_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.quote_enabled'),
                'value' => old('trevora_chatbot_quote_enabled', ChatbotHelper::getSetting('trevora_chatbot_quote_enabled', false)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.quote_enabled_help')],
            ])
            ->add('trevora_chatbot_quote_currency', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.quote_currency'),
                'value' => old('trevora_chatbot_quote_currency', ChatbotHelper::getSetting('trevora_chatbot_quote_currency', 'QAR')),
            ])
            ->add('trevora_chatbot_quote_note', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.quote_note'),
                'value' => old('trevora_chatbot_quote_note', ChatbotHelper::getSetting('trevora_chatbot_quote_note', '')),
                'attr' => ['rows' => 2],
            ])
            ->add('trevora_chatbot_voice_input_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.voice_input_enabled'),
                'value' => old('trevora_chatbot_voice_input_enabled', ChatbotHelper::getSetting('trevora_chatbot_voice_input_enabled', true)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.voice_input_help')],
            ])
            ->add('trevora_chatbot_voice_output_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.voice_output_enabled'),
                'value' => old('trevora_chatbot_voice_output_enabled', ChatbotHelper::getSetting('trevora_chatbot_voice_output_enabled', false)),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.voice_output_help')],
            ])
            ->add('trevora_chatbot_history_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.history_enabled'),
                'value' => old('trevora_chatbot_history_enabled', ChatbotHelper::getSetting('trevora_chatbot_history_enabled', true)),
            ])
            ->add('trevora_chatbot_lead_alert_instant', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.lead_alert_instant'),
                'value' => old('trevora_chatbot_lead_alert_instant', ChatbotHelper::getSetting('trevora_chatbot_lead_alert_instant', true)),
            ])
            ->add('trevora_chatbot_lead_digest_enabled', 'onOffCheckbox', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.lead_digest_enabled'),
                'value' => old('trevora_chatbot_lead_digest_enabled', ChatbotHelper::getSetting('trevora_chatbot_lead_digest_enabled', false)),
            ])
            ->add('trevora_chatbot_lead_digest_hour', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.lead_digest_hour'),
                'value' => old('trevora_chatbot_lead_digest_hour', ChatbotHelper::getSetting('trevora_chatbot_lead_digest_hour', 9)),
                'attr' => ['min' => 0, 'max' => 23],
            ]);

        foreach (\Botble\TrevoraChatbot\Supports\ChatbotLanguages::configured() as $locale) {
            $languageName = \Botble\TrevoraChatbot\Supports\ChatbotLanguages::name($locale);
            $dir = \Botble\TrevoraChatbot\Supports\ChatbotLanguages::isRtl($locale) ? 'rtl' : 'ltr';

            $this
                ->add('trevora_chatbot_welcome_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.welcome_locale', ['language' => $languageName]),
                    'attr' => ['rows' => 3, 'dir' => $dir],
                    'value' => old('trevora_chatbot_welcome_' . $locale, \Botble\TrevoraChatbot\Supports\ChatbotLanguages::text($locale, 'welcome')),
                ])
                ->add('trevora_chatbot_fallback_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.fallback_locale', ['language' => $languageName]),
                    'attr' => ['rows' => 3, 'dir' => $dir],
                    'value' => old('trevora_chatbot_fallback_' . $locale, \Botble\TrevoraChatbot\Supports\ChatbotLanguages::text($locale, 'fallback')),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.fallback_help')],
                ])
                ->add('trevora_chatbot_placeholder_' . $locale, 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.placeholder_locale', ['language' => $languageName]),
                    'attr' => ['dir' => $dir],
                    'value' => old('trevora_chatbot_placeholder_' . $locale, \Botble\TrevoraChatbot\Supports\ChatbotLanguages::text($locale, 'placeholder')),
                ])
                ->add('trevora_chatbot_quick_replies_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies_locale', ['language' => $languageName]),
                    'attr' => ['rows' => 5, 'dir' => $dir],
                    'value' => old('trevora_chatbot_quick_replies_' . $locale, ChatbotHelper::quickRepliesText($locale)),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies_help')],
                ]);
        }

        foreach (['basic', 'standard', 'premium'] as $index => $slug) {
            $package = ChatbotHelper::packages()[$index];

            $this
                ->add('trevora_chatbot_package_' . $slug . '_name', 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.package_name', ['package' => ucfirst($slug)]),
                    'value' => old('trevora_chatbot_package_' . $slug . '_name', $package['name']),
                ])
                ->add('trevora_chatbot_package_' . $slug . '_price', 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.package_price', ['package' => ucfirst($slug)]),
                    'value' => old('trevora_chatbot_package_' . $slug . '_price', $package['price']),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.package_price_help')],
                ])
                ->add('trevora_chatbot_package_' . $slug . '_features', 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.settings.package_features', ['package' => ucfirst($slug)]),
                    'attr' => ['rows' => 6],
                    'value' => old('trevora_chatbot_package_' . $slug . '_features', implode("\n", $package['features'])),
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.package_features_help')],
                ]);
        }

        $this
            ->add('trevora_chatbot_phone', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.phone'),
                'value' => old('trevora_chatbot_phone', ChatbotHelper::getSetting('trevora_chatbot_phone')),
            ])
            ->add('trevora_chatbot_whatsapp', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.whatsapp'),
                'value' => old('trevora_chatbot_whatsapp', ChatbotHelper::getSetting('trevora_chatbot_whatsapp')),
            ])
            ->add('trevora_chatbot_email', 'text', [
                'label' => trans('core/base::forms.email'),
                'value' => old('trevora_chatbot_email', ChatbotHelper::getSetting('trevora_chatbot_email')),
            ])
            ->add('trevora_chatbot_careers_email', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.careers_email'),
                'value' => old('trevora_chatbot_careers_email', ChatbotHelper::getSetting('trevora_chatbot_careers_email')),
            ])
            ->add('trevora_chatbot_lead_email', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.lead_email'),
                'value' => old('trevora_chatbot_lead_email', ChatbotHelper::getSetting('trevora_chatbot_lead_email')),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.lead_email_help')],
            ])
            ->add('trevora_chatbot_address', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.address'),
                'attr' => ['rows' => 3],
                'value' => old('trevora_chatbot_address', ChatbotHelper::getSetting('trevora_chatbot_address')),
            ])
            ->add('trevora_chatbot_hours', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.hours'),
                'attr' => ['rows' => 3],
                'value' => old('trevora_chatbot_hours', ChatbotHelper::getSetting('trevora_chatbot_hours')),
            ])
            ->add('trevora_chatbot_instagram', 'text', [
                'label' => 'Instagram',
                'value' => old('trevora_chatbot_instagram', ChatbotHelper::getSetting('trevora_chatbot_instagram')),
            ])
            ->add('trevora_chatbot_facebook', 'text', [
                'label' => 'Facebook',
                'value' => old('trevora_chatbot_facebook', ChatbotHelper::getSetting('trevora_chatbot_facebook')),
            ])
            ->add('trevora_chatbot_linkedin', 'text', [
                'label' => 'LinkedIn',
                'value' => old('trevora_chatbot_linkedin', ChatbotHelper::getSetting('trevora_chatbot_linkedin')),
            ])
            ;
    }
}
