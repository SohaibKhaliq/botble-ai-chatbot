<?php

namespace Botble\TrevoraChatbot\Tables;

use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\EmailColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\PhoneColumn;
use Botble\TrevoraChatbot\Models\ChatbotHandover;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ChatbotHandoverTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(ChatbotHandover::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.handovers.edit'),
                DeleteAction::make()->route('trevora-chatbot.handovers.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()
                    ->route('trevora-chatbot.handovers.edit')
                    ->alignLeft(),
                PhoneColumn::make()->linkable()->withEmptyState(),
                EmailColumn::make()->linkable()->withEmptyState(),
                NameColumn::make('status')
                    ->title(trans('plugins/trevora-chatbot::chatbot.status'))
                    ->alignLeft(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.handovers'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'name', 'phone', 'email', 'status', 'created_at')->latest());
    }

    public function buttons(): array
    {
        return [];
    }
}
