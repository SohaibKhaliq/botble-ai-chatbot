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

        // API key fields are submitted blank to keep the saved keys.
        foreach (array_keys($data) as $key) {
            if (str_ends_with($key, '_api_key') && empty($data[$key])) {
                unset($data[$key]);
            }
        }

        return $this->performUpdate($data);
    }
}
