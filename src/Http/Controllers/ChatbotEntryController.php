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
use Botble\TrevoraChatbot\Forms\ChatbotEntryForm;
use Botble\TrevoraChatbot\Http\Requests\ChatbotEntryRequest;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Tables\ChatbotEntryTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ChatbotEntryController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'));
    }

    public function index(ChatbotEntryTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.entries'));

        return $table->renderTable();
    }

    public function create(FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.create'));

        return $formBuilder->create(ChatbotEntryForm::class)->renderForm();
    }

    public function store(ChatbotEntryRequest $request): BaseHttpResponse
    {
        $entry = ChatbotEntry::query()->create($request->entryData());

        if ($request->integer('unanswered_id') > 0) {
            \Botble\TrevoraChatbot\Models\UnansweredQuestion::query()
                ->whereKey($request->integer('unanswered_id'))
                ->update(['status' => 'added', 'entry_id' => $entry->id]);
        }

        event(new CreatedContentEvent('trevora-chatbot-entry', $request, $entry));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.index'))
            ->setNextUrl(route('trevora-chatbot.edit', $entry->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(ChatbotEntry $trevora_chatbot_entry, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $trevora_chatbot_entry->name]));

        return $formBuilder->create(ChatbotEntryForm::class, ['model' => $trevora_chatbot_entry])->renderForm();
    }

    public function update(ChatbotEntry $trevora_chatbot_entry, ChatbotEntryRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $trevora_chatbot_entry));

        $trevora_chatbot_entry->update($request->entryData());

        event(new UpdatedContentEvent('trevora-chatbot-entry', $request, $trevora_chatbot_entry));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ChatbotEntry $trevora_chatbot_entry): DeleteResourceAction
    {
        return DeleteResourceAction::make($trevora_chatbot_entry);
    }
}
