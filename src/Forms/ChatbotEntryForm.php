<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotEntryRequest;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class ChatbotEntryForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(ChatbotEntry::class)
            ->setValidatorClass(ChatbotEntryRequest::class)
            ->withCustomFields()
            ->add('name', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.entry_name'),
                'required' => true,
                'attr' => ['data-counter' => 255],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.entry_name_help')],
            ])
            ->add('category', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.category'),
                'attr' => ['placeholder' => 'services, pricing, contact, faq...'],
            ]);

        $model = $this->getModel();
        $answers = $model instanceof ChatbotEntry && is_array($model->answers) ? $model->answers : [];
        $keywordsMap = $model instanceof ChatbotEntry && is_array($model->keywords_map) ? $model->keywords_map : [];
        $defaultLocale = ChatbotLanguages::defaultLocale();

        foreach (ChatbotLanguages::configured() as $locale) {
            $languageName = ChatbotLanguages::name($locale);
            $answerValue = $answers[$locale]
                ?? ($locale === 'en' ? ($model->answer_en ?? '') : ($locale === 'ar' ? ($model->answer_ar ?? '') : ''));
            $keywordsValue = $keywordsMap[$locale] ?? ($locale === 'en' ? ($model->keywords ?? '') : '');

            $this
                ->add('keywords_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.keywords_locale', ['language' => $languageName]),
                    'value' => old('keywords_' . $locale, $keywordsValue),
                    'attr' => ['rows' => 2, 'dir' => ChatbotLanguages::isRtl($locale) ? 'rtl' : 'ltr'],
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.keywords_help')],
                ])
                ->add('answer_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.answer_locale', ['language' => $languageName]),
                    'required' => $locale === $defaultLocale,
                    'value' => old('answer_' . $locale, $answerValue),
                    'attr' => ['rows' => 8, 'dir' => ChatbotLanguages::isRtl($locale) ? 'rtl' : 'ltr'],
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.answer_help')],
                ]);
        }

        $this
            ->add('priority', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.priority'),
                'default_value' => 0,
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.priority_help')],
            ])
            ->add('order', 'number', [
                'label' => trans('core/base::forms.order'),
                'default_value' => 0,
            ])
            ->add('is_active', 'onOff', [
                'label' => trans('plugins/trevora-chatbot::chatbot.is_active'),
                'default_value' => true,
            ])
            ->setBreakFieldPoint('is_active');
    }
}
