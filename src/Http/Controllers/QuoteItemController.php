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
use Botble\TrevoraChatbot\Forms\QuoteItemForm;
use Botble\TrevoraChatbot\Http\Requests\QuoteItemRequest;
use Botble\TrevoraChatbot\Models\QuoteItem;
use Botble\TrevoraChatbot\Tables\QuoteItemTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class QuoteItemController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.quote_items'), route('trevora-chatbot.quote-items.index'));
    }

    public function index(QuoteItemTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.quote_items'));

        return $table->renderTable();
    }

    public function create(FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.create'));

        return $formBuilder->create(QuoteItemForm::class)->renderForm();
    }

    public function store(QuoteItemRequest $request): BaseHttpResponse
    {
        $item = QuoteItem::query()->create($request->itemData());

        event(new CreatedContentEvent('trevora-chatbot-quote-item', $request, $item));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.quote-items.index'))
            ->setNextUrl(route('trevora-chatbot.quote-items.edit', $item->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(QuoteItem $quoteItem, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => '#' . $quoteItem->id]));

        return $formBuilder->create(QuoteItemForm::class, ['model' => $quoteItem])->renderForm();
    }

    public function update(QuoteItem $quoteItem, QuoteItemRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $quoteItem));

        $quoteItem->update($request->itemData());

        event(new UpdatedContentEvent('trevora-chatbot-quote-item', $request, $quoteItem));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.quote-items.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(QuoteItem $quoteItem): DeleteResourceAction
    {
        return DeleteResourceAction::make($quoteItem);
    }
}
