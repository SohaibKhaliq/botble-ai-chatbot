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
use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ChatbotBookingTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(ChatbotBooking::class)
            ->addActions([
                EditAction::make()->route('trevora-chatbot.bookings.edit'),
                DeleteAction::make()->route('trevora-chatbot.bookings.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()
                    ->route('trevora-chatbot.bookings.edit')
                    ->alignLeft(),
                PhoneColumn::make()->linkable()->withEmptyState(),
                EmailColumn::make()->linkable()->withEmptyState(),
                NameColumn::make('service')
                    ->title(trans('plugins/trevora-chatbot::chatbot.booking_service'))
                    ->alignLeft(),
                NameColumn::make('starts_at')
                    ->title(trans('plugins/trevora-chatbot::chatbot.booking_when'))
                    ->alignLeft(),
                NameColumn::make('status')
                    ->title(trans('plugins/trevora-chatbot::chatbot.status'))
                    ->alignLeft(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('trevora-chatbot.bookings'),
            ])
            ->queryUsing(fn (Builder $query) => $query->select('id', 'name', 'phone', 'email', 'service', 'starts_at', 'status', 'created_at')->orderBy('starts_at'));
    }

    public function buttons(): array
    {
        return [];
    }
}
