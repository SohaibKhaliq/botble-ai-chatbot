<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\QuoteItemRequest;
use Botble\TrevoraChatbot\Models\QuoteItem;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

class QuoteItemForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(QuoteItem::class)
            ->setValidatorClass(QuoteItemRequest::class)
            ->withCustomFields();

        $model = $this->getModel();
        $names = $model instanceof QuoteItem && is_array($model->names) ? $model->names : [];
        $descriptions = $model instanceof QuoteItem && is_array($model->descriptions) ? $model->descriptions : [];

        foreach (ChatbotLanguages::configured() as $locale) {
            $language = ChatbotLanguages::meta()[$locale] ?? ['name' => $locale, 'rtl' => false];
            $dir = $language['rtl'] ? 'rtl' : 'ltr';

            $this
                ->add('name_' . $locale, 'text', [
                    'label' => trans('core/base::forms.name') . ' (' . $language['name'] . ')',
                    'required' => $locale === ChatbotLanguages::defaultLocale(),
                    'value' => old('name_' . $locale, $names[$locale] ?? ''),
                    'attr' => ['dir' => $dir],
                ])
                ->add('description_' . $locale, 'textarea', [
                    'label' => trans('plugins/trevora-chatbot::chatbot.quote_description') . ' (' . $language['name'] . ')',
                    'value' => old('description_' . $locale, $descriptions[$locale] ?? ''),
                    'attr' => ['rows' => 2, 'dir' => $dir],
                ]);
        }

        $this
            ->add('unit_price', 'number', [
                'label' => trans('plugins/trevora-chatbot::chatbot.quote_unit_price'),
                'required' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
            ])
            ->add('unit', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.quote_unit'),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.quote_unit_help')],
            ])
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
