<?php

namespace Botble\TrevoraChatbot\Forms;

use Botble\Base\Forms\FormAbstract;
use Botble\TrevoraChatbot\Http\Requests\ChatbotBookingRequest;
use Botble\TrevoraChatbot\Models\ChatbotBooking;

class ChatbotBookingForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->model(ChatbotBooking::class)
            ->setValidatorClass(ChatbotBookingRequest::class)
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
            ->add('service', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.booking_service'),
                'attr' => ['disabled' => true],
            ])
            ->add('starts_at', 'text', [
                'label' => trans('plugins/trevora-chatbot::chatbot.booking_when'),
                'attr' => ['disabled' => true],
            ])
            ->add('qualification_text', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.qualification_answers'),
                'attr' => ['rows' => 5, 'disabled' => true],
            ])
            ->add('notes', 'textarea', [
                'label' => trans('plugins/trevora-chatbot::chatbot.booking_notes'),
                'attr' => ['rows' => 4],
            ])
            ->add('status', 'select', [
                'label' => trans('plugins/trevora-chatbot::chatbot.status'),
                'required' => true,
                'choices' => [
                    'booked' => trans('plugins/trevora-chatbot::chatbot.status_booked'),
                    'cancelled' => trans('plugins/trevora-chatbot::chatbot.status_cancelled'),
                    'completed' => trans('plugins/trevora-chatbot::chatbot.status_completed'),
                ],
            ])
            ->setBreakFieldPoint('status');
    }
}
