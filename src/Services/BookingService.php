<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Discovery-call booking: working-hours validation, overlap protection,
 * Google Calendar sync with ICS/link fallback, confirmation emails.
 */
class BookingService
{
    public function __construct(protected GoogleCalendarService $calendar)
    {
    }

    public function enabled(): bool
    {
        return (bool) ChatbotHelper::getSetting('trevora_chatbot_booking_enabled', true);
    }

    public function config(): array
    {
        return [
            'enabled' => $this->enabled(),
            'duration' => $this->duration(),
            'timezone' => $this->timezone(),
            'startHour' => (int) ChatbotHelper::getSetting('trevora_chatbot_booking_start_hour', 9),
            'endHour' => (int) ChatbotHelper::getSetting('trevora_chatbot_booking_end_hour', 18),
            'leadHours' => (int) ChatbotHelper::getSetting('trevora_chatbot_booking_lead_hours', 2),
            'days' => $this->workingDays(),
        ];
    }

    public function duration(): int
    {
        return max(10, (int) ChatbotHelper::getSetting('trevora_chatbot_booking_duration', 30));
    }

    public function timezone(): string
    {
        $timezone = trim((string) ChatbotHelper::getSetting('trevora_chatbot_booking_timezone', 'Asia/Qatar'));

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Asia/Qatar';
    }

    /** ISO weekdays: 1 = Monday ... 7 = Sunday. Default Sat-Thu. */
    public function workingDays(): array
    {
        $raw = ChatbotHelper::getSetting('trevora_chatbot_booking_days', '');
        $days = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        $days = array_values(array_filter(array_map('intval', (array) $days), fn ($day) => $day >= 1 && $day <= 7));

        return $days !== [] ? $days : [1, 2, 3, 4, 6, 7];
    }

    /**
     * @return array{booking?: ChatbotBooking, error?: string}
     */
    public function book(array $data): array
    {
        if (! $this->enabled() || ! Schema::hasTable('trevora_chatbot_bookings')) {
            return ['error' => trans('plugins/trevora-chatbot::chatbot.booking_unavailable')];
        }

        $timezone = $this->timezone();

        try {
            $start = Carbon::parse((string) $data['starts_at'], $timezone);
        } catch (\Throwable) {
            return ['error' => trans('plugins/trevora-chatbot::chatbot.booking_invalid_time')];
        }

        $end = $start->copy()->addMinutes($this->duration());
        $error = $this->validateSlot($start, $end);

        if ($error !== null) {
            return ['error' => $error];
        }

        $booking = ChatbotBooking::query()->create([
            'name' => $data['name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'service' => $data['service'] ?? null,
            'starts_at' => $start->copy()->setTimezone(config('app.timezone')),
            'ends_at' => $end->copy()->setTimezone(config('app.timezone')),
            'timezone' => $timezone,
            'status' => 'booked',
            'notes' => $data['notes'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'session_id' => $data['session_id'] ?? null,
            'page_url' => $data['page_url'] ?? null,
        ]);

        $event = $this->calendar->createEvent($booking);

        if ($event !== null) {
            $booking->update([
                'google_event_id' => $event['id'] ?: null,
                'google_event_link' => $event['link'] ?: null,
                'calendar_synced' => true,
            ]);
        }

        $this->sendConfirmationEmails($booking);

        return ['booking' => $booking->refresh()];
    }

    protected function validateSlot(Carbon $start, Carbon $end): ?string
    {
        $timezone = $this->timezone();
        $now = Carbon::now($timezone);

        if ($start->lt($now->copy()->addHours(max(0, (int) ChatbotHelper::getSetting('trevora_chatbot_booking_lead_hours', 2))))) {
            return trans('plugins/trevora-chatbot::chatbot.booking_too_soon');
        }

        if (! in_array($start->dayOfWeekIso, $this->workingDays(), true)) {
            return trans('plugins/trevora-chatbot::chatbot.booking_closed_day');
        }

        $startHour = (int) ChatbotHelper::getSetting('trevora_chatbot_booking_start_hour', 9);
        $endHour = (int) ChatbotHelper::getSetting('trevora_chatbot_booking_end_hour', 18);

        if ($start->hour < $startHour || $end->hour > $endHour || ($end->hour === $endHour && $end->minute > 0)) {
            return trans('plugins/trevora-chatbot::chatbot.booking_outside_hours');
        }

        $overlap = ChatbotBooking::query()
            ->where('status', 'booked')
            ->where('starts_at', '<', $end->copy()->setTimezone(config('app.timezone')))
            ->where('ends_at', '>', $start->copy()->setTimezone(config('app.timezone')))
            ->exists();

        if ($overlap) {
            return trans('plugins/trevora-chatbot::chatbot.booking_slot_taken');
        }

        return null;
    }

    public function sendConfirmationEmails(ChatbotBooking $booking): void
    {
        $when = $booking->starts_at->copy()->setTimezone($booking->timezone)->format('l, d F Y, h:i A') . ' (' . $booking->timezone . ')';
        $googleLink = $booking->google_event_link ?: $this->calendar->googleAddLink($booking);
        $ics = $this->calendar->icsContent($booking);

        $teamEmail = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($teamEmail) {
            try {
                $body = "New discovery call booked through the website chatbot\n\n"
                    . 'Name: ' . ($booking->name ?: '-') . "\n"
                    . 'Phone: ' . ($booking->phone ?: '-') . "\n"
                    . 'Email: ' . ($booking->email ?: '-') . "\n"
                    . 'Service: ' . ($booking->service ?: '-') . "\n"
                    . 'When: ' . $when . "\n"
                    . 'Google Calendar: ' . ($booking->calendar_synced ? 'Synced' : 'Not synced (use the attached ICS or link)') . "\n"
                    . 'Add to Google Calendar: ' . $googleLink . "\n\n"
                    . 'Notes: ' . ($booking->notes ?: '-')
                    . ($booking->qualification_text !== '' ? "\n\nQualification:\n" . $booking->qualification_text : '');

                Mail::raw($body, function ($mail) use ($teamEmail, $booking, $ics): void {
                    $mail->to($teamEmail)->subject('New chatbot discovery call booking');

                    if ($booking->email) {
                        $mail->replyTo($booking->email, $booking->name ?: null);
                    }

                    $mail->attachData($ics, 'discovery-call.ics', ['mime' => 'text/calendar']);
                });
            } catch (\Throwable) {
                // Booking stays stored even if mail fails.
            }
        }

        if ($booking->email) {
            try {
                $body = 'Hello ' . ($booking->name ?: 'there') . ",\n\n"
                    . "Your free discovery call with Trevora Media is booked.\n\n"
                    . 'When: ' . $when . "\n"
                    . 'Service: ' . ($booking->service ?: '-') . "\n\n"
                    . 'Add it to Google Calendar: ' . $googleLink . "\n"
                    . "An ICS calendar file is attached for other calendar apps. We will also send a reminder before the call.\n\n"
                    . 'Need to reschedule? Reply to this email or message us on WhatsApp.';

                Mail::raw($body, function ($mail) use ($booking, $ics): void {
                    $mail->to($booking->email, $booking->name ?: null)
                        ->subject('Your Trevora Media discovery call is booked')
                        ->attachData($ics, 'discovery-call.ics', ['mime' => 'text/calendar']);
                });
            } catch (\Throwable) {
                // Visitor confirmation is best-effort.
            }
        }
    }

    public function sendReminder(ChatbotBooking $booking): bool
    {
        $when = $booking->starts_at->copy()->setTimezone($booking->timezone)->format('l, d F Y, h:i A') . ' (' . $booking->timezone . ')';
        $googleLink = $booking->google_event_link ?: $this->calendar->googleAddLink($booking);
        $sent = false;

        if ($booking->email) {
            try {
                $body = 'Hello ' . ($booking->name ?: 'there') . ",\n\n"
                    . "Reminder: your free discovery call with Trevora Media is coming up.\n\n"
                    . 'When: ' . $when . "\n"
                    . 'Service: ' . ($booking->service ?: '-') . "\n"
                    . 'Calendar: ' . $googleLink . "\n\n"
                    . 'Need to reschedule? Reply to this email or message us on WhatsApp.';

                Mail::raw($body, function ($mail) use ($booking): void {
                    $mail->to($booking->email, $booking->name ?: null)
                        ->subject('Reminder: your Trevora Media discovery call');
                });

                $sent = true;
            } catch (\Throwable) {
                // Keep reminder_sent_at null so a later run can retry.
            }
        }

        $teamEmail = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($teamEmail) {
            try {
                Mail::raw("Reminder: discovery call with " . ($booking->name ?: 'website visitor') . ' at ' . $when . '. Phone: ' . ($booking->phone ?: '-') . '. Service: ' . ($booking->service ?: '-'), function ($mail) use ($teamEmail): void {
                    $mail->to($teamEmail)->subject('Reminder: upcoming chatbot discovery call');
                });

                $sent = true;
            } catch (\Throwable) {
                // Team reminder is best-effort.
            }
        }

        if ($sent) {
            $booking->update(['reminder_sent_at' => now()]);
        }

        return $sent;
    }
}
