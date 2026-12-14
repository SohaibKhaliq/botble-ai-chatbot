<?php

namespace Botble\TrevoraChatbot\Commands;

use Botble\TrevoraChatbot\Models\ChatbotBooking;
use Botble\TrevoraChatbot\Models\ChatbotHandover;
use Botble\TrevoraChatbot\Models\ChatbotLead;
use Botble\TrevoraChatbot\Models\UnansweredQuestion;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendLeadDigestCommand extends Command
{
    protected $signature = 'trevora-chatbot:send-lead-digest';

    protected $description = 'Email a daily digest of chatbot leads, bookings, handovers and unanswered questions';

    public function handle(): int
    {
        if (! (bool) ChatbotHelper::getSetting('trevora_chatbot_lead_digest_enabled', false)) {
            return self::SUCCESS;
        }

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if (! $recipient) {
            return self::SUCCESS;
        }

        $since = now()->subDay();
        $lines = ['Chatbot daily digest — ' . now()->format('d F Y'), ''];

        if (Schema::hasTable('trevora_chatbot_leads')) {
            $leads = ChatbotLead::query()->where('created_at', '>=', $since)->latest()->get();
            $lines[] = 'New leads: ' . $leads->count();

            foreach ($leads as $lead) {
                $lines[] = '- ' . ($lead->name ?: 'Visitor') . ' · ' . ($lead->phone ?: $lead->email ?: '-') . ' · ' . ($lead->source ?: 'chatbot');
            }

            $lines[] = '';
        }

        if (Schema::hasTable('trevora_chatbot_bookings')) {
            $bookings = ChatbotBooking::query()->where('status', 'booked')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(10)->get();
            $lines[] = 'Upcoming bookings: ' . $bookings->count();

            foreach ($bookings as $booking) {
                $lines[] = '- ' . $booking->starts_at->copy()->setTimezone($booking->timezone)->format('d M, h:i A') . ' · ' . ($booking->name ?: 'Visitor') . ' · ' . ($booking->service ?: '-');
            }

            $lines[] = '';
        }

        if (Schema::hasTable('trevora_chatbot_handovers')) {
            $open = ChatbotHandover::query()->where('status', 'open')->count();
            $lines[] = 'Open handovers waiting for a reply: ' . $open;
            $lines[] = '';
        }

        if (Schema::hasTable('trevora_chatbot_unanswered')) {
            $unanswered = UnansweredQuestion::query()->whereIn('status', ['new', 'auto_added'])->orderByDesc('ask_count')->limit(5)->get();
            $lines[] = 'Top unanswered questions: ' . $unanswered->count();

            foreach ($unanswered as $question) {
                $lines[] = '- (' . $question->ask_count . 'x) ' . $question->question;
            }
        }

        try {
            Mail::raw(implode("\n", $lines), function ($mail) use ($recipient): void {
                $mail->to($recipient)->subject('Chatbot daily digest');
            });
        } catch (\Throwable) {
            // Digest is best-effort.
        }

        return self::SUCCESS;
    }
}
