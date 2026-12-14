<?php

namespace Botble\TrevoraChatbot\Tables;

use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\Action;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\TrevoraChatbot\Models\UnansweredQuestion;
use Illuminate\Contracts\Database\Eloquent\Builder;

class UnansweredQuestionTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(UnansweredQuestion::class)
            ->addActions([
                Action::make('add-to-kb')
                    ->label(trans('plugins/trevora-chatbot::chatbot.unanswered_add'))
                    ->icon('ti ti-book-plus')
                    ->color('success')
                    ->route('trevora-chatbot.unanswered.add')
                    ->permission('trevora-chatbot.create'),
                Action::make('dismiss')
                    ->label(trans('plugins/trevora-chatbot::chatbot.unanswered_dismiss'))
                    ->icon('ti ti-eye-off')
                    ->color('secondary')
                    ->route('trevora-chatbot.unanswered.dismiss')
                    ->action('POST')
                    ->permission('trevora-chatbot.unanswered'),
                DeleteAction::make()->route('trevora-chatbot.unanswered.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('question')
                    ->title(trans('plugins/trevora-chatbot::chatbot.unanswered_question'))
                    ->alignLeft(),
                NameColumn::make('language')
                    ->title(trans('plugins/trevora-chatbot::chatbot.unanswered_language'))
                    ->alignLeft(),
                Column::make('ask_count')
                    ->title(trans('plugins/trevora-chatbot::chatbot.unanswered_count'))
                    ->alignCenter(),
                NameColumn::make('status')
                    ->title(trans('plugins/trevora-chatbot::chatbot.status'))
                    ->alignLeft(),
                Column::make('last_asked_at')
                    ->title(trans('plugins/trevora-chatbot::chatbot.unanswered_last_asked'))
                    ->alignLeft(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.unanswered'),
            ])
            ->queryUsing(fn (Builder $query) => $query
                ->select('id', 'question', 'language', 'ask_count', 'status', 'last_asked_at', 'created_at')
                ->orderByRaw("CASE WHEN status = 'new' THEN 0 ELSE 1 END")
                ->orderByDesc('ask_count')
                ->latest());
    }

    public function buttons(): array
    {
        return [];
    }
}
