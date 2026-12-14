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
use Botble\TrevoraChatbot\Forms\QualificationStepForm;
use Botble\TrevoraChatbot\Http\Requests\QualificationStepRequest;
use Botble\TrevoraChatbot\Models\QualificationStep;
use Botble\TrevoraChatbot\Tables\QualificationStepTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class QualificationStepController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.qualification'), route('trevora-chatbot.qualification.index'));
    }

    public function index(QualificationStepTable $table): View|JsonResponse
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.qualification'));

        return $table->renderTable();
    }

    public function create(FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.create'));

        return $formBuilder->create(QualificationStepForm::class)->renderForm();
    }

    public function store(QualificationStepRequest $request): BaseHttpResponse
    {
        $step = QualificationStep::query()->create($request->stepData());

        event(new CreatedContentEvent('trevora-chatbot-qualification-step', $request, $step));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.qualification.index'))
            ->setNextUrl(route('trevora-chatbot.qualification.edit', $step->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(QualificationStep $qualification, FormBuilder $formBuilder): string
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => '#' . $qualification->id]));

        return $formBuilder->create(QualificationStepForm::class, ['model' => $qualification])->renderForm();
    }

    public function update(QualificationStep $qualification, QualificationStepRequest $request): BaseHttpResponse
    {
        event(new BeforeUpdateContentEvent($request, $qualification));

        $qualification->update($request->stepData());

        event(new UpdatedContentEvent('trevora-chatbot-qualification-step', $request, $qualification));

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.qualification.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(QualificationStep $qualification): DeleteResourceAction
    {
        return DeleteResourceAction::make($qualification);
    }
}
