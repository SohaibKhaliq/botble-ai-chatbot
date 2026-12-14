<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotHandoverRequest;
use Botble\TrevoraChatbot\Models\ChatbotHandover;

class ChatbotHandoverForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(ChatbotHandover::class)
            ->setValidatorClass(ChatbotHandoverRequest::class)
            ->withCustomFields()
            ->add('name', 'text', [
                'label' => trans('core/base::forms.name'),
                'attr' => ['disabled' => true],
            ])
            ->add('phone', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.phone'),
                'attr' => ['disabled' => true],
            ])
            ->add('email', 'text', [
                'label' => trans('core/base::forms.email'),
                'attr' => ['disabled' => true],
            ])
            ->add('message', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.message'),
                'attr' => ['rows' => 4, 'disabled' => true],
            ])
            ->add('qualification_text', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.qualification_answers'),
                'attr' => ['rows' => 5, 'disabled' => true],
            ])
            ->add('transcript_text', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.handover_transcript'),
                'attr' => ['rows' => 10, 'disabled' => true],
            ])
            ->add('admin_reply', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.handover_reply'),
                'help_block' => ['text' => trans('plugins/trevora-chatbot::chatbot.handover_reply_help')],
                'attr' => ['rows' => 6],
            ])
            ->add('status', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.status'),
                'required' => true,
                'choices' => [
                    'open' => trans('plugins/trevora-chatbot::chatbot.status_open'),
                    'replied' => trans('plugins/trevora-chatbot::chatbot.status_replied'),
                    'closed' => trans('plugins/trevora-chatbot::chatbot.status_closed'),
                ],
            ])
            ->setBreakFieldPoint('status');
    }
}
