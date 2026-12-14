<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Calendar sync via a service account (no SDK dependency).
 * When sync is off or fails, bookings still work: the confirmation
 * email carries an ICS file and a Google "add event" link instead.
 */
class GoogleCalendarService
{
    public function isConfigured(): bool
    {
        if (! (bool) ChatbotHelper::getSetting('trevora_chatbot_google_calendar_enabled', false)) {
            return false;
        }

        return $this->calendarId() !== '' && $this->serviceAccount() !== null;
    }

    public function createEvent(ChatbotBooking $booking): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $token = $this->accessToken();

        if ($token === null) {
            return null;
        }

        $timezone = $booking->timezone ?: 'Asia/Qatar';
        $start = $booking->starts_at->copy()->setTimezone($timezone);
        $end = ($booking->ends_at ?: $booking->starts_at->copy()->addMinutes(30))->copy()->setTimezone($timezone);

        $attendees = [];

        if ($booking->email) {
            $attendees[] = ['email' => $booking->email, 'displayName' => $booking->name ?: null];
        }

        $teamEmail = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($teamEmail) {
            $attendees[] = ['email' => $teamEmail];
        }

        $description = 'Discovery call booked through the website chatbot.'
            . "\nService: " . ($booking->service ?: '-')
            . "\nPhone: " . ($booking->phone ?: '-')
            . "\nNotes: " . ($booking->notes ?: '-')
            . ($booking->qualification_text !== '' ? "\n\nQualification:\n" . $booking->qualification_text : '');

        try {
            $response = Http::withToken($token)
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($this->calendarId()) . '/events?sendUpdates=all', [
                    'summary' => 'Discovery call — ' . ($booking->name ?: 'Website visitor') . ($booking->service ? ' (' . $booking->service . ')' : ''),
                    'description' => $description,
                    'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => $timezone],
                    'end' => ['dateTime' => $end->toRfc3339String(), 'timeZone' => $timezone],
                    'attendees' => $attendees,
                    'reminders' => [
                        'useDefault' => false,
                        'overrides' => [
                            ['method' => 'email', 'minutes' => 1440],
                            ['method' => 'popup', 'minutes' => 30],
                        ],
                    ],
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Google Calendar event failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Google Calendar HTTP error', ['status' => $response->status()]);

            return null;
        }

        return [
            'id' => (string) $response->json('id'),
            'link' => (string) $response->json('htmlLink'),
        ];
    }

    public function googleAddLink(ChatbotBooking $booking): string
    {
        $timezone = $booking->timezone ?: 'Asia/Qatar';
        $start = $booking->starts_at->copy()->setTimezone($timezone);
        $end = ($booking->ends_at ?: $booking->starts_at->copy()->addMinutes(30))->copy()->setTimezone($timezone);

        $params = [
            'action' => 'TEMPLATE',
            'text' => 'Discovery call with Trevora Media',
            'dates' => $start->format('Ymd\THis') . '/' . $end->format('Ymd\THis'),
            'ctz' => $timezone,
            'details' => 'Discovery call booked through the Trevora Media website chatbot. Service: ' . ($booking->service ?: '-'),
        ];

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
    }

    public function icsContent(ChatbotBooking $booking): string
    {
        $timezone = $booking->timezone ?: 'Asia/Qatar';
        $start = $booking->starts_at->copy()->setTimezone('UTC');
        $end = ($booking->ends_at ?: $booking->starts_at->copy()->addMinutes(30))->copy()->setTimezone('UTC');
        $uid = 'trevora-chatbot-booking-' . $booking->id . '@trevoramedia.com';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Trevora Chatbot//Booking//EN',
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . now()->setTimezone('UTC')->format('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis\Z'),
            'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:Discovery call with Trevora Media',
            'DESCRIPTION:Discovery call booked through the Trevora Media website chatbot. Service: ' . $this->icsEscape((string) ($booking->service ?: '-')) . ' (' . $timezone . ')',
            'BEGIN:VALARM',
            'TRIGGER:-PT24H',
            'ACTION:DISPLAY',
            'DESCRIPTION:Reminder: discovery call with Trevora Media',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines) . "\r\n";
    }

    protected function icsEscape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $text);
    }

    protected function calendarId(): string
    {
        return trim((string) ChatbotHelper::getSetting('trevora_chatbot_google_calendar_id', ''));
    }

    protected function serviceAccount(): ?array
    {
        $raw = trim((string) ChatbotHelper::getSetting('trevora_chatbot_google_service_account_json', ''));

        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    protected function accessToken(): ?string
    {
        $account = $this->serviceAccount();

        if ($account === null) {
            return null;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/calendar.events',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $encode = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
        $signingInput = $encode($header) . '.' . $encode($claims);

        $signature = '';

        if (! openssl_sign($signingInput, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::warning('Trevora chatbot Google Calendar JWT signing failed');

            return null;
        }

        $jwt = $signingInput . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        try {
            $response = Http::asForm()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Trevora chatbot Google Calendar token failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Trevora chatbot Google Calendar token HTTP error', ['status' => $response->status()]);

            return null;
        }

        $token = $response->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
