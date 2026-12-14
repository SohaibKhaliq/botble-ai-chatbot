<?php

namespace Botble\TrevoraChatbot\Commands;

use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Botble\TrevoraChatbot\Services\BookingService;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SendBookingRemindersCommand extends Command
{
    protected $signature = 'trevora-chatbot:send-booking-reminders';

    protected $description = 'Send reminder emails for upcoming chatbot discovery-call bookings';

    public function handle(BookingService $bookings): int
    {
        if (! Schema::hasTable('trevora_chatbot_bookings')) {
            return self::SUCCESS;
        }

        $reminderHours = max(1, (int) ChatbotHelper::getSetting('trevora_chatbot_booking_reminder_hours', 24));

        $due = ChatbotBooking::query()
            ->where('status', 'booked')
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours($reminderHours))
            ->get();

        foreach ($due as $booking) {
            $bookings->sendReminder($booking);
        }

        $this->info('Processed ' . $due->count() . ' booking reminder(s).');

        return self::SUCCESS;
    }
}
