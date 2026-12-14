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
use Botble\TrevoraChatbot\Models\QuoteItem;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;
use Illuminate\Contracts\Database\Eloquent\Builder;

class QuoteItemTable extends TableAbstract
{
    public function setup(): void
    {
        $default = ChatbotLanguages::defaultLocale();

        $this
            ->model(QuoteItem::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.quote-items.edit'),
                DeleteAction::make()->route('trevora-chatbot.quote-items.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('name')
                    ->title(trans('core/base::forms.name'))
                    ->alignLeft()
                    ->renderUsing(fn (QuoteItem $item) => $item->nameFor($default, $default)),
                NameColumn::make('unit_price')
                    ->title(trans('plugins/trevora-chatbot::chatbot.quote_unit_price'))
                    ->alignLeft(),
                NameColumn::make('unit')
                    ->title(trans('plugins/trevora-chatbot::chatbot.quote_unit'))
                    ->alignLeft(),
                StatusColumn::make('is_active'),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.quote'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'names', 'descriptions', 'unit', 'unit_price', 'is_active', 'order', 'created_at')->orderBy('order'));
    }
}
