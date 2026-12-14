<?php

namespace Botble\TrevoraChatbot\Tables;

use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\YesNoColumn;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ChatbotEntryTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(ChatbotEntry::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.edit'),
                DeleteAction::make()->route('trevora-chatbot.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()
                    ->route('trevora-chatbot.edit')
                    ->alignLeft(),
                NameColumn::make('category')
                    ->title(trans('plugins/trevora-chatbot::chatbot.category'))
                    ->alignLeft(),
                YesNoColumn::make('is_active')
                    ->title(trans('plugins/trevora-chatbot::chatbot.is_active')),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.destroy'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'name', 'category', 'is_active', 'created_at'));
    }

    public function buttons(): array
    {
        $buttons = $this->addCreateButton(route('trevora-chatbot.create'), 'trevora-chatbot.create');

        if (auth()->user()?->hasPermission('trevora-chatbot.create')) {
            $buttons['transfer'] = [
                'link' => route('trevora-chatbot.transfer.import'),
                'text' => '<i class="ti ti-arrows-exchange"></i> ' . trans('plugins/trevora-chatbot::chatbot.transfer'),
                'class' => 'btn-outline-primary',
            ];
        }

        return $buttons;
    }
}
