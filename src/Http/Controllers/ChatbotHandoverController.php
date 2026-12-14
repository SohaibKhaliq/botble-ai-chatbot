<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Events\BeforeUpdateContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Forms\ChatbotHandoverForm;
use Botble\TrevoraChatbot\Http\Requests\ChatbotHandoverRequest;
use Botble\TrevoraChatbot\Models\ChatbotHandover;
use Botble\TrevoraChatbot\Tables\ChatbotHandoverTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class ChatbotHandoverController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.handovers'), route('trevora-chatbot.handovers.index'));
    }

    public function index(ChatbotHandoverTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.handovers'));

        return $table->renderTable();
    }

    public function edit(ChatbotHandover $handover, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $handover->name ?: '#' . $handover->id]));

        return $formBuilder->create(ChatbotHandoverForm::class, ['model' => $handover])->renderForm();
    }

    public function update(ChatbotHandover $handover, ChatbotHandoverRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $handover));

        $data = $request->validated();
        $reply = trim((string) ($data['admin_reply'] ?? ''));
        $replyChanged = $reply !== '' && $reply !== trim((string) $handover->admin_reply);

        if ($replyChanged) {
            $data['replied_at'] = now();

            if (($data['status'] ?? 'open') === 'open') {
                $data['status'] = 'replied';
            }
        }

        $handover->update($data);

        if ($replyChanged && $handover->email) {
            try {
                Mail::raw("Hello " . ($handover->name ?: 'there') . ",\n\n" . $reply . "\n\n— Trevora Media team", function ($mail) use ($handover): void {
                    $mail->to($handover->email, $handover->name ?: null)
                        ->subject('Re: Your message to Trevora Media');
                });
            } catch (\Throwable) {
                // The reply stays saved in the admin panel even if mail fails.
            }
        }

        event(new UpdatedContentEvent('trevora-chatbot-handover', $request, $handover));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.handovers.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ChatbotHandover $handover): DeleteResourceAction
    {
        return DeleteResourceAction::make($handover);
    }
}
