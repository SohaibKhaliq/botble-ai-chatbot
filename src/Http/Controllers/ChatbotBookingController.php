<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Events\BeforeUpdateContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Forms\ChatbotBookingForm;
use Botble\TrevoraChatbot\Http\Requests\ChatbotBookingRequest;
use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Botble\TrevoraChatbot\Tables\ChatbotBookingTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ChatbotBookingController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.bookings'), route('trevora-chatbot.bookings.index'));
    }

    public function index(ChatbotBookingTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.bookings'));

        return $table->renderTable();
    }

    public function edit(ChatbotBooking $booking, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $booking->name ?: '#' . $booking->id]));

        return $formBuilder->create(ChatbotBookingForm::class, ['model' => $booking])->renderForm();
    }

    public function update(ChatbotBooking $booking, ChatbotBookingRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $booking));

        $booking->update($request->validated());

        event(new UpdatedContentEvent('trevora-chatbot-booking', $request, $booking));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.bookings.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ChatbotBooking $booking): DeleteResourceAction
    {
        return DeleteResourceAction::make($booking);
    }
}
