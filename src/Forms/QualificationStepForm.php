<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\QualificationStepRequest;
use Botble\TrevoraChatbot\Models\QualificationStep;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class QualificationStepForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(QualificationStep::class)
            ->setValidatorClass(QualificationStepRequest::class)
            ->withCustomFields();

        $model = $this->getModel();
        $questions = $model instanceof QualificationStep && is_array($model->questions) ? $model->questions : [];
        $options = $model instanceof QualificationStep && is_array($model->options) ? $model->options : [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $language = ChatbotLanguages::meta()[$locale] ?? ['name' => $locale, 'rtl' => false];
            $dir = $language['rtl'] ? 'rtl' : 'ltr';
            $optionList = $options[$locale] ?? [];
            $optionsValue = is_array($optionList) ? implode("\n", $optionList) : (string) $optionList;

            $this
                ->add('question_' . $locale, 'text', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.qualification_question') . ' (' . $language['name'] . ')',
                    'required' => $locale === ChatbotLanguages::defaultLocale(),
                    'value' => old('question_' . $locale, $questions[$locale] ?? ''),
                    'attr' => ['dir' => $dir],
                ])
                ->add('options_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.qualification_options') . ' (' . $language['name'] . ')',
                    'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.qualification_options_help')],
                    'value' => old('options_' . $locale, $optionsValue),
                    'attr' => ['rows' => 5, 'dir' => $dir],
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
