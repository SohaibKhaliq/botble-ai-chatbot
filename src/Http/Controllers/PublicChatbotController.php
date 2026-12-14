<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\TrevoraChatbot\Models\ChatbotLead;
use Botble\TrevoraChatbot\Models\ChatbotMessage;
use Botble\TrevoraChatbot\Services\ChatbotEngine;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class PublicChatbotController extends BaseController
{
    public function ask(Request $request, ChatbotEngine $engine): BaseHttpResponse
    {
        $validated = $this->validateAsk($request);

        $result = $engine->answer($validated['message'], $validated['history'] ?? [], $validated['language'] ?? null);

        $this->afterAnswer($validated, $result);

        return $this->httpResponse()->setData($this->answerData($result));
    }

    /**
     * Streaming ask: Server-Sent Events with "delta" chunks as the answer
     * is generated, then one "final" event with the complete result.
     */
    public function stream(Request $request, ChatbotEngine $engine): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $validated = $this->validateAsk($request);

        return response()->stream(function () use ($engine, $validated): void {
            $send = function (string $event, array $data): void {
                echo 'event: ' . $event . "\n";
                echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            };

            $send('start', ['ok' => true]);

            try {
                $result = $engine->answerStreaming(
                    $validated['message'],
                    $validated['history'] ?? [],
                    $validated['language'] ?? null,
                    function (string $type, string $text) use ($send): void {
                        $send($type, ['text' => $text]);
                    }
                );
            } catch (\Throwable) {
                $send('error', ['message' => 'stream_failed']);

                return;
            }

            $this->afterAnswer($validated, $result);

            $send('final', $this->answerData($result));
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    protected function validateAsk(Request $request): array
    {
        return $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['nullable', 'string', 'in:user,assistant'],
            'history.*.text' => ['nullable', 'string', 'max:1000'],
            'language' => ['nullable', 'string', 'max:20'],
            'page_url' => ['nullable', 'string', 'max:500'],
        ]);
    }

    protected function answerData(array $result): array
    {
        return [
            'answer' => $result['answer'],
            'language' => $result['language'],
            'matched' => $result['matched'],
            'suggest_lead' => $result['suggest_lead'],
            'actions' => $result['actions'],
            'engine' => $result['engine'] ?? 'rules',
            'cached' => (bool) ($result['cached'] ?? false),
            'sentiment' => $result['sentiment'] ?? 'neutral',
            'escalated' => (bool) ($result['escalated'] ?? false),
        ];
    }

    protected function afterAnswer(array $validated, array $result): void
    {
        if (Schema::hasTable('trevora_chatbot_messages')) {
            try {
                $data = [
                    'session_id' => $validated['session_id'] ?? null,
                    'question' => $validated['message'],
                    'answer' => $result['answer'],
                    'matched_entry_id' => $result['entry_id'] ?? null,
                    'score' => $result['score'] ?? 0,
                    'language' => $result['language'],
                ];

                if (Schema::hasColumn('trevora_chatbot_messages', 'engine')) {
                    $data['engine'] = $result['engine'] ?? 'rules';
                }

                if (Schema::hasColumn('trevora_chatbot_messages', 'matched')) {
                    $data['matched'] = (bool) ($result['matched'] ?? false);
                }

                if (Schema::hasColumn('trevora_chatbot_messages', 'sentiment')) {
                    $data['sentiment'] = $result['sentiment'] ?? 'neutral';
                }

                if (Schema::hasColumn('trevora_chatbot_messages', 'escalated')) {
                    $data['escalated'] = (bool) ($result['escalated'] ?? false);
                }

                if (Schema::hasColumn('trevora_chatbot_messages', 'cached')) {
                    $data['cached'] = (bool) ($result['cached'] ?? false);
                }

                if (Schema::hasColumn('trevora_chatbot_messages', 'page_url')) {
                    $data['page_url'] = $validated['page_url'] ?? null;
                }

                ChatbotMessage::query()->create($data);
            } catch (\Throwable) {
                // Logging must never break the chat.
            }
        }

        // Learning loop: questions without a confident answer are queued
        // for the admin to turn into knowledge entries.
        if (! ($result['confident'] ?? false)) {
            \Botble\TrevoraChatbot\Models\UnansweredQuestion::record(
                $validated['message'],
                $result['language'],
                $validated['session_id'] ?? null,
                $result['answer']
            );
        }

        if (! empty($result['escalated'])) {
            $this->sendEscalationEmail($validated, $result);
        }
    }

    /**
     * Sentiment escalation alert: one email per session per 30 minutes
     * so a frustrated visitor gets human attention without inbox spam.
     */
    protected function sendEscalationEmail(array $validated, array $result): void
    {
        if (! (bool) ChatbotHelper::getSetting('trevora_chatbot_escalation_email_enabled', true)) {
            return;
        }

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if (! $recipient) {
            return;
        }

        $throttleKey = 'trevora_chatbot_escalation_' . hash('sha256', (string) ($validated['session_id'] ?? $validated['message']));

        try {
            if (! \Illuminate\Support\Facades\Cache::add($throttleKey, true, 1800)) {
                return;
            }
        } catch (\Throwable) {
            // Throttling is best-effort; still send the alert.
        }

        try {
            $body = "A chatbot visitor sounds frustrated and has been offered a human handover.\n\n"
                . 'Question: ' . $validated['message'] . "\n"
                . 'Language: ' . ($result['language'] ?? '-') . "\n"
                . 'Page: ' . ($validated['page_url'] ?? '-') . "\n"
                . 'Session: ' . ($validated['session_id'] ?? '-') . "\n\n"
                . "Chatbot answer:\n" . ($result['answer'] ?? '-');

            Mail::raw($body, function ($mail) use ($recipient): void {
                $mail->to($recipient)->subject('Chatbot escalation: frustrated visitor needs a human');
            });
        } catch (\Throwable) {
            // Escalation mail must never break the chat.
        }
    }

    public function booking(Request $request, \Botble\TrevoraChatbot\Services\BookingService $bookings, \Botble\TrevoraChatbot\Services\GoogleCalendarService $calendar): BaseHttpResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'service' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'qualification' => ['nullable', 'array', 'max:20'],
            'qualification.*.question' => ['nullable', 'string', 'max:500'],
            'qualification.*.answer' => ['nullable', 'string', 'max:500'],
        ]);

        if (empty($validated['phone']) && empty($validated['email'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.lead_contact_required'));
        }

        $result = $bookings->book($validated);

        if (isset($result['error'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage($result['error']);
        }

        $booking = $result['booking'];

        return $this->httpResponse()
            ->setData([
                'id' => $booking->id,
                'starts_at' => $booking->starts_at->copy()->setTimezone($booking->timezone)->format('l, d F Y, h:i A'),
                'timezone' => $booking->timezone,
                'calendar_synced' => (bool) $booking->calendar_synced,
                'google_link' => $booking->google_event_link ?: $calendar->googleAddLink($booking),
            ])
            ->setMessage(trans('plugins/trevora-chatbot::chatbot.booking_received'));
    }

    public function handover(Request $request): BaseHttpResponse
    {
        if (! (bool) ChatbotHelper::getSetting('trevora_chatbot_handover_enabled', true) || ! Schema::hasTable('trevora_chatbot_handovers')) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.booking_unavailable'));
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:3000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'transcript' => ['nullable', 'array', 'max:40'],
            'transcript.*.role' => ['nullable', 'string', 'max:20'],
            'transcript.*.text' => ['nullable', 'string', 'max:4000'],
            'qualification' => ['nullable', 'array', 'max:20'],
            'qualification.*.question' => ['nullable', 'string', 'max:500'],
            'qualification.*.answer' => ['nullable', 'string', 'max:500'],
        ]);

        if (empty($validated['phone']) && empty($validated['email'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.lead_contact_required'));
        }

        $handover = \Botble\TrevoraChatbot\Models\ChatbotHandover::query()->create([
            'name' => $validated['name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'message' => $validated['message'] ?? null,
            'transcript' => $validated['transcript'] ?? null,
            'qualification' => $validated['qualification'] ?? null,
            'status' => 'open',
            'session_id' => $validated['session_id'] ?? null,
            'page_url' => $validated['page_url'] ?? null,
        ]);

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($recipient && (bool) ChatbotHelper::getSetting('trevora_chatbot_lead_alert_instant', true)) {
            try {
                $body = "A website visitor asked to talk to a human through the chatbot.\n\n"
                    . 'Name: ' . ($handover->name ?: '-') . "\n"
                    . 'Phone: ' . ($handover->phone ?: '-') . "\n"
                    . 'Email: ' . ($handover->email ?: '-') . "\n"
                    . 'Page: ' . ($handover->page_url ?: '-') . "\n\n"
                    . "Message:\n" . ($handover->message ?: '-')
                    . ($handover->qualification_text !== '' ? "\n\nQualification:\n" . $handover->qualification_text : '')
                    . ($handover->transcript_text !== '' ? "\n\nConversation:\n" . $handover->transcript_text : '')
                    . "\n\nReply from the admin panel: " . route('trevora-chatbot.handovers.edit', $handover->id);

                Mail::raw($body, function ($mail) use ($recipient, $handover): void {
                    $mail->to($recipient)->subject('Chatbot: visitor wants to talk to a human');

                    if ($handover->email) {
                        $mail->replyTo($handover->email, $handover->name ?: null);
                    }
                });
            } catch (\Throwable) {
                // The handover is stored even if mail fails.
            }
        }

        return $this->httpResponse()
            ->setData(['id' => $handover->id])
            ->setMessage(trans('plugins/trevora-chatbot::chatbot.handover_received'));
    }

    public function quote(Request $request, \Botble\TrevoraChatbot\Services\QuoteService $quotes): BaseHttpResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:3000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'language' => ['nullable', 'string', 'max:20'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:1000'],
            'qualification' => ['nullable', 'array', 'max:20'],
            'qualification.*.question' => ['nullable', 'string', 'max:500'],
            'qualification.*.answer' => ['nullable', 'string', 'max:500'],
        ]);

        if (empty($validated['phone']) && empty($validated['email'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.lead_contact_required'));
        }

        $language = \Botble\TrevoraChatbot\Supports\ChatbotLanguages::resolve($validated['language'] ?? null, '');
        $result = $quotes->submit($validated, $language);

        if (isset($result['error'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage($result['error']);
        }

        return $this->httpResponse()
            ->setData([
                'id' => $result['lead']?->id,
                'estimate' => $result['estimate'],
            ])
            ->setMessage(trans('plugins/trevora-chatbot::chatbot.quote_received'));
    }

    public function lead(Request $request): BaseHttpResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:3000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'qualification' => ['nullable', 'array', 'max:20'],
            'qualification.*.question' => ['nullable', 'string', 'max:500'],
            'qualification.*.answer' => ['nullable', 'string', 'max:500'],
            'source' => ['nullable', 'string', 'max:60'],
        ]);

        if (empty($validated['phone']) && empty($validated['email'])) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.lead_contact_required'));
        }

        $lead = null;

        if (Schema::hasTable('trevora_chatbot_leads')) {
            $lead = ChatbotLead::query()->create([
                'name' => $validated['name'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'message' => $validated['message'] ?? null,
                'session_id' => $validated['session_id'] ?? null,
                'page_url' => $validated['page_url'] ?? null,
                'status' => 'new',
                'qualification' => $validated['qualification'] ?? null,
                'source' => $validated['source'] ?? 'chatbot',
            ]);
        }

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($recipient && (bool) ChatbotHelper::getSetting('trevora_chatbot_lead_alert_instant', true)) {
            try {
                $body = "New Trevora Media chatbot lead\n\n"
                    . 'Name: ' . ($validated['name'] ?? '-') . "\n"
                    . 'Phone: ' . ($validated['phone'] ?? '-') . "\n"
                    . 'Email: ' . ($validated['email'] ?? '-') . "\n"
                    . 'Page: ' . ($validated['page_url'] ?? '-') . "\n\n"
                    . "Message:\n" . ($validated['message'] ?? '-')
                    . (($qualificationText = \Botble\TrevoraChatbot\Models\ChatbotBooking::formatQualification($validated['qualification'] ?? null)) !== '' ? "\n\nQualification:\n" . $qualificationText : '');

                Mail::raw($body, function ($mail) use ($recipient, $validated): void {
                    $mail->to($recipient)
                        ->subject('New chatbot lead from trevoramedia.com');

                    if (! empty($validated['email'])) {
                        $mail->replyTo($validated['email'], $validated['name'] ?? null);
                    }
                });
            } catch (\Throwable) {
                // The lead is stored in the admin panel even if mail fails.
            }
        }

        return $this->httpResponse()
            ->setData(['id' => $lead?->id])
            ->setMessage(trans('plugins/trevora-chatbot::chatbot.lead_received'));
    }
}
