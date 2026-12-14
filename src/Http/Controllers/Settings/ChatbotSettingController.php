<?php

namespace Botble\TrevoraChatbot\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Setting\Http\Controllers\SettingController;
use Botble\TrevoraChatbot\Forms\Settings\ChatbotSettingForm;
use Botble\TrevoraChatbot\Http\Requests\Settings\ChatbotSettingRequest;

class ChatbotSettingController extends SettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('core/base::base.panel.others'));
    }

    public function edit()
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.settings.name'));

        return ChatbotSettingForm::create()->renderForm();
    }

    public function update(ChatbotSettingRequest $request): BaseHttpResponse
    {
        $data = $request->validated();

        // Languages are stored as a JSON list; the default language is
        // always part of the enabled list.
        $languages = array_values(array_filter(array_map(
            fn ($code) => trim((string) $code),
            (array) ($data['trevora_chatbot_languages'] ?? [])
        )));
        $valid = array_keys(\Botble\TrevoraChatbot\Supports\ChatbotLanguages::all());
        $languages = array_values(array_filter($languages, fn (string $code) => in_array($code, $valid, true)));

        $default = trim((string) ($data['trevora_chatbot_default_language'] ?? 'en'));

        if (! in_array($default, $valid, true)) {
            $default = 'en';
        }

        if (! in_array($default, $languages, true)) {
            array_unshift($languages, $default);
        }

        $data['trevora_chatbot_languages'] = json_encode(array_values(array_unique($languages)));
        $data['trevora_chatbot_default_language'] = $default;

        // Booking days are stored as a JSON list of ISO weekdays.
        $days = array_values(array_filter(array_map('intval', (array) ($data['trevora_chatbot_booking_days'] ?? [])), fn ($day) => $day >= 1 && $day <= 7));
        $data['trevora_chatbot_booking_days'] = json_encode($days !== [] ? $days : [1, 2, 3, 4, 6, 7]);

        // API key fields are submitted blank to keep the saved keys.
        foreach (array_keys($data) as $key) {
            if (str_ends_with($key, '_api_key') && empty($data[$key])) {
                unset($data[$key]);
            }
        }

        if (empty($data['trevora_chatbot_google_service_account_json'])) {
            unset($data['trevora_chatbot_google_service_account_json']);
        }

        return $this->performUpdate($data);
    }
}
