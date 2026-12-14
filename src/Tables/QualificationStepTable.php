<?php

namespace Botble\TrevoraChatbot\Tables;

use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\TrevoraChatbot\Models\QualificationStep;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;
use Illuminate\Contracts\Database\Eloquent\Builder;

class QualificationStepTable extends TableAbstract
{
    public function setup(): void
    {
        $default = ChatbotLanguages::defaultLocale();

        $this
            ->model(QualificationStep::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.qualification.edit'),
                DeleteAction::make()->route('trevora-chatbot.qualification.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('order')
                    ->title(trans('plugins/trevora-chatbot::chatbot.order'))
                    ->alignLeft(),
                NameColumn::make('question')
                    ->title(trans('plugins/trevora-chatbot::chatbot.qualification_question'))
                    ->alignLeft()
                    ->renderUsing(fn (QualificationStep $step) => $step->questionFor($default, $default)),
                StatusColumn::make('is_active'),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.qualification'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'questions', 'options', 'is_active', 'order', 'created_at')->orderBy('order'));
    }
}
