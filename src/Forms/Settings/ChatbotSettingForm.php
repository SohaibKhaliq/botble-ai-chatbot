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
            ->add('trevora_chatbot_welcome', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.welcome'),
                'attr' => ['rows' => 4],
                'value' => old('trevora_chatbot_welcome', ChatbotHelper::getSetting('trevora_chatbot_welcome')),
            ])
            ->add('trevora_chatbot_welcome_ar', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.welcome_ar'),
                'attr' => ['rows' => 4, 'dir' => 'rtl'],
                'value' => old('trevora_chatbot_welcome_ar', ChatbotHelper::getSetting('trevora_chatbot_welcome_ar')),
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
            ->add('trevora_chatbot_quick_replies', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies'),
                'attr' => ['rows' => 6],
                'value' => old('trevora_chatbot_quick_replies', ChatbotHelper::quickRepliesText('en')),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies_help')],
            ])
            ->add('trevora_chatbot_quick_replies_ar', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies_ar'),
                'attr' => ['rows' => 6, 'dir' => 'rtl'],
                'value' => old('trevora_chatbot_quick_replies_ar', ChatbotHelper::quickRepliesText('ar')),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.settings.quick_replies_help')],
            ]);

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
            ->add('trevora_chatbot_fallback', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.fallback'),
                'attr' => ['rows' => 3],
                'value' => old('trevora_chatbot_fallback', ChatbotHelper::getSetting('trevora_chatbot_fallback')),
            ])
            ->add('trevora_chatbot_fallback_ar', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.settings.fallback_ar'),
                'attr' => ['rows' => 3, 'dir' => 'rtl'],
                'value' => old('trevora_chatbot_fallback_ar', ChatbotHelper::getSetting('trevora_chatbot_fallback_ar')),
            ]);
    }
}
