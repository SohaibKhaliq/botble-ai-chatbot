<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Forms\ChatbotEntryForm;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Models\UnansweredQuestion;
use Botble\TrevoraChatbot\Tables\UnansweredQuestionTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Botble\Base\Forms\FormBuilder;

class UnansweredQuestionController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'));
    }

    public function index(UnansweredQuestionTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.unanswered'));

        return $table->renderTable();
    }

    /**
     * Open the knowledge-entry form prefilled from an unanswered question,
     * so the admin only writes the answer and saves.
     */
    public function add(UnansweredQuestion $unanswered, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.unanswered_add'));

        $entry = new ChatbotEntry([
            'name' => mb_substr($unanswered->question, 0, 120),
            'category' => 'faq',
            'answers' => [],
            'keywords_map' => [],
            'is_active' => true,
        ]);
        $entry->setAttribute('unanswered_id', $unanswered->id);

        return $formBuilder->create(ChatbotEntryForm::class, ['model' => $entry])
            ->setUrl(route('trevora-chatbot.store') . '?unanswered_id=' . $unanswered->id)
            ->renderForm();
    }

    public function dismiss(UnansweredQuestion $unanswered): BaseHttpResponse
    {
        $unanswered->update(['status' => 'dismissed']);

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.unanswered.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(UnansweredQuestion $unanswered): DeleteResourceAction
    {
        return DeleteResourceAction::make($unanswered);
    }
}
