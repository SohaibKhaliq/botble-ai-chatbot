<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotEntryRequest;
use Botble\TrevoraChatbot\Models\ChatbotEntry;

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
            ])
            ->add('keywords', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.keywords'),
                'attr' => ['rows' => 3],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.keywords_help')],
            ])
            ->add('answer_en', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.answer_en'),
                'required' => true,
                'attr' => ['rows' => 8],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.answer_help')],
            ])
            ->add('answer_ar', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.answer_ar'),
                'attr' => ['rows' => 8, 'dir' => 'rtl'],
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.answer_ar_help')],
            ])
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
