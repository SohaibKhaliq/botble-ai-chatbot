<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Events\BeforeUpdateContentEvent;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Forms\ChatbotGreetingForm;
use Botble\TrevoraChatbot\Http\Requests\ChatbotGreetingRequest;
use Botble\TrevoraChatbot\Models\ChatbotGreeting;
use Botble\TrevoraChatbot\Tables\ChatbotGreetingTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ChatbotGreetingController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.greetings'), route('trevora-chatbot.greetings.index'));
    }

    public function index(ChatbotGreetingTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.greetings'));

        return $table->renderTable();
    }

    public function create(FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.create'));

        return $formBuilder->create(ChatbotGreetingForm::class)->renderForm();
    }

    public function store(ChatbotGreetingRequest $request): BaseHttpResponse
    {
        $greeting = ChatbotGreeting::query()->create($request->greetingData());

        event(new CreatedContentEvent('trevora-chatbot-greeting', $request, $greeting));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.greetings.index'))
            ->setNextUrl(route('trevora-chatbot.greetings.edit', $greeting->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(ChatbotGreeting $greeting, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $greeting->name]));

        return $formBuilder->create(ChatbotGreetingForm::class, ['model' => $greeting])->renderForm();
    }

    public function update(ChatbotGreeting $greeting, ChatbotGreetingRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $greeting));

        $greeting->update($request->greetingData());

        event(new UpdatedContentEvent('trevora-chatbot-greeting', $request, $greeting));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.greetings.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ChatbotGreeting $greeting): DeleteResourceAction
    {
        return DeleteResourceAction::make($greeting);
    }
}
