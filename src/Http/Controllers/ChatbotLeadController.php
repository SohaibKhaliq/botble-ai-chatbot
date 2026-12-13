<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Events\BeforeUpdateContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Forms\ChatbotLeadForm;
use Botble\TrevoraChatbot\Http\Requests\ChatbotLeadRequest;
use Botble\TrevoraChatbot\Models\ChatbotLead;
use Botble\TrevoraChatbot\Tables\ChatbotLeadTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ChatbotLeadController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.leads'), route('trevora-chatbot.leads.index'));
    }

    public function index(ChatbotLeadTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.leads'));

        return $table->renderTable();
    }

    public function edit(ChatbotLead $lead, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $lead->name ?: '#' . $lead->id]));

        return $formBuilder->create(ChatbotLeadForm::class, ['model' => $lead])->renderForm();
    }

    public function update(ChatbotLead $lead, ChatbotLeadRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $lead));

        $lead->update($request->validated());

        event(new UpdatedContentEvent('trevora-chatbot-lead', $request, $lead));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.leads.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ChatbotLead $lead): DeleteResourceAction
    {
        return DeleteResourceAction::make($lead);
    }
}
