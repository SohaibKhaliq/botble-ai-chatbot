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
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'session_id' => ['nullable', 'string', 'max:80'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['nullable', 'string', 'in:user,assistant'],
            'history.*.text' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $engine->answer($validated['message'], $validated['history'] ?? []);

        if (Schema::hasTable('trevora_chatbot_messages')) {
            try {
                ChatbotMessage::query()->create([
                    'session_id' => $validated['session_id'] ?? null,
                    'question' => $validated['message'],
                    'answer' => $result['answer'],
                    'matched_entry_id' => $result['entry_id'],
                    'score' => $result['score'],
                    'language' => $result['language'],
                ]);
            } catch (\Throwable) {
                // Logging must never break the chat.
            }
        }

        return $this->httpResponse()->setData([
            'answer' => $result['answer'],
            'language' => $result['language'],
            'matched' => $result['matched'],
            'suggest_lead' => $result['suggest_lead'],
            'actions' => $result['actions'],
            'engine' => $result['engine'] ?? 'rules',
        ]);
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
            ]);
        }

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if ($recipient) {
            try {
                $body = "New Trevora Media chatbot lead\n\n"
                    . 'Name: ' . ($validated['name'] ?? '-') . "\n"
                    . 'Phone: ' . ($validated['phone'] ?? '-') . "\n"
                    . 'Email: ' . ($validated['email'] ?? '-') . "\n"
                    . 'Page: ' . ($validated['page_url'] ?? '-') . "\n\n"
                    . "Message:\n" . ($validated['message'] ?? '-');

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
