<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotLeadRequest;
use Botble\TrevoraChatbot\Models\ChatbotLead;

class ChatbotLeadForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(ChatbotLead::class)
            ->setValidatorClass(ChatbotLeadRequest::class)
            ->withCustomFields()
            ->add('name', 'text', [
                'label' => trans('core/base::forms.name'),
            ])
            ->add('phone', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.phone'),
            ])
            ->add('email', 'text', [
                'label' => trans('core/base::forms.email'),
            ])
            ->add('message', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.message'),
                'attr' => ['rows' => 6],
            ])
            ->add('qualification_text', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.qualification_answers'),
                'attr' => ['rows' => 5, 'disabled' => true],
            ])
            ->add('estimate_text', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.quote_estimate'),
                'attr' => ['rows' => 6, 'disabled' => true],
            ])
            ->add('source', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.lead_source'),
                'attr' => ['disabled' => true],
            ])
            ->add('status', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.status'),
                'required' => true,
                'choices' => [
                    'new' => trans('plugins/trevora-chatbot::chatbot.status_new'),
                    'contacted' => trans('plugins/trevora-chatbot::chatbot.status_contacted'),
                    'closed' => trans('plugins/trevora-chatbot::chatbot.status_closed'),
                ],
            ])
            ->setBreakFieldPoint('status');
    }
}
