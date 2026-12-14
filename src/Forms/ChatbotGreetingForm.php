<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotGreetingRequest;
use Botble\TrevoraChatbot\Models\ChatbotGreeting;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class ChatbotGreetingForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(ChatbotGreeting::class)
            ->setValidatorClass(ChatbotGreetingRequest::class)
            ->withCustomFields()
            ->add('name', 'text', [
                'label' => trans('core/base::forms.name'),
                'required' => true,
            ])
            ->add('url_pattern', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.greeting_url_pattern'),
                'required' => true,
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.greeting_url_pattern_help')],
            ])
            ->add('delay_seconds', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.greeting_delay'),
                'required' => true,
                'attr' => ['min' => 0, 'max' => 600],
            ]);

        $model = $this->getModel();
        $messages = $model instanceof ChatbotGreeting && is_array($model->messages) ? $model->messages : [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $language = ChatbotLanguages::meta()[$locale] ?? ['name' => $locale, 'rtl' => false];

            $this->add('message_' . $locale, 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.greeting_message') . ' (' . $language['name'] . ')',
                'required' => $locale === ChatbotLanguages::defaultLocale(),
                'value' => old('message_' . $locale, $messages[$locale] ?? ''),
                'attr' => [
                    'rows' => 3,
                    'dir' => $language['rtl'] ? 'rtl' : 'ltr',
                ],
            ]);
        }

        $this
            ->add('order', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.order'),
                'attr' => ['min' => 0],
            ])
            ->add('is_active', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.active'),
                'required' => true,
                'choices' => [
                    1 => trans('core/base::base.yes'),
                    0 => trans('core/base::base.no'),
                ],
            ])
            ->setBreakFieldPoint('is_active');
    }
}
