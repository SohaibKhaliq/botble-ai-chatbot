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
use Botble\TrevoraChatbot\Models\ChatbotGreeting;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ChatbotGreetingTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(ChatbotGreeting::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.greetings.edit'),
                DeleteAction::make()->route('trevora-chatbot.greetings.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()
                    ->route('trevora-chatbot.greetings.edit')
                    ->alignLeft(),
                NameColumn::make('url_pattern')
                    ->title(trans('plugins/trevora-chatbot::chatbot.greeting_url_pattern'))
                    ->alignLeft(),
                NameColumn::make('delay_seconds')
                    ->title(trans('plugins/trevora-chatbot::chatbot.greeting_delay'))
                    ->alignLeft(),
                StatusColumn::make('is_active'),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.greetings'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'name', 'url_pattern', 'delay_seconds', 'is_active', 'created_at')->orderBy('order'));
    }
}
