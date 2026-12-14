<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Models\ChatbotLead;
use Botble\TrevoraChatbot\Models\QuoteItem;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Package builder / quote estimator. Prices are always recomputed on
 * the server from the quote items table — client-sent prices are ignored.
 */
class QuoteService
{
    public function enabled(): bool
    {
        return (bool) ChatbotHelper::getSetting('trevora_chatbot_quote_enabled', false)
            && Schema::hasTable('trevora_chatbot_quote_items');
    }

    public function currency(): string
    {
        return trim((string) ChatbotHelper::getSetting('trevora_chatbot_quote_currency', 'QAR')) ?: 'QAR';
    }

    public function items(string $locale): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $default = ChatbotLanguages::defaultLocale();

        return QuoteItem::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (QuoteItem $item) => [
                'id' => $item->id,
                'name' => $item->nameFor($locale, $default),
                'description' => $item->descriptionFor($locale, $default),
                'unit' => $item->unit,
                'unit_price' => (float) $item->unit_price,
            ])
            ->filter(fn (array $item) => $item['name'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return array{lead?: ChatbotLead, estimate?: array, error?: string}
     */
    public function submit(array $data, string $locale = 'en'): array
    {
        if (! $this->enabled()) {
            return ['error' => trans('plugins/trevora-chatbot::chatbot.quote_unavailable')];
        }

        $default = ChatbotLanguages::defaultLocale();
        $lines = [];
        $total = 0.0;

        foreach ((array) ($data['items'] ?? []) as $requested) {
            $id = (int) ($requested['id'] ?? 0);
            $quantity = max(0, min(1000, (int) ($requested['quantity'] ?? 0)));

            if ($id <= 0 || $quantity <= 0) {
                continue;
            }

            $item = QuoteItem::query()->where('is_active', true)->find($id);

            if (! $item) {
                continue;
            }

            $lineTotal = round((float) $item->unit_price * $quantity, 2);
            $total += $lineTotal;

            $lines[] = [
                'id' => $item->id,
                'name' => $item->nameFor($locale, $default),
                'unit' => $item->unit,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }

        if ($lines === []) {
            return ['error' => trans('plugins/trevora-chatbot::chatbot.quote_no_items')];
        }

        $estimate = [
            'currency' => $this->currency(),
            'items' => $lines,
            'total' => round($total, 2),
            'note' => (string) ChatbotHelper::getSetting('trevora_chatbot_quote_note', ''),
        ];

        $lead = null;

        if (Schema::hasTable('trevora_chatbot_leads')) {
            $lead = ChatbotLead::query()->create([
                'name' => $data['name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'message' => $data['message'] ?? null,
                'session_id' => $data['session_id'] ?? null,
                'page_url' => $data['page_url'] ?? null,
                'status' => 'new',
                'qualification' => $data['qualification'] ?? null,
                'estimate' => $estimate,
                'source' => 'quote',
            ]);
        }

        $this->sendAlert($lead, $estimate, $data);

        return ['lead' => $lead, 'estimate' => $estimate];
    }

    public static function formatEstimate(mixed $estimate): string
    {
        if (! is_array($estimate) || empty($estimate['items'])) {
            return '';
        }

        $currency = (string) ($estimate['currency'] ?? 'QAR');
        $lines = [];

        foreach ((array) $estimate['items'] as $item) {
            $lines[] = '- ' . ($item['name'] ?? '') . ' x' . ($item['quantity'] ?? 1)
                . ' @ ' . number_format((float) ($item['unit_price'] ?? 0), 2) . ' ' . $currency
                . ' = ' . number_format((float) ($item['line_total'] ?? 0), 2) . ' ' . $currency;
        }

        $lines[] = 'Total estimate: ' . number_format((float) ($estimate['total'] ?? 0), 2) . ' ' . $currency;

        if (! empty($estimate['note'])) {
            $lines[] = (string) $estimate['note'];
        }

        return implode("\n", $lines);
    }

    protected function sendAlert(?ChatbotLead $lead, array $estimate, array $data): void
    {
        if (! (bool) ChatbotHelper::getSetting('trevora_chatbot_lead_alert_instant', true)) {
            return;
        }

        $recipient = ChatbotHelper::getSetting('trevora_chatbot_lead_email', 'info@trevoramedia.com');

        if (! $recipient) {
            return;
        }

        try {
            $body = "New quote estimate from the website chatbot\n\n"
                . 'Name: ' . ($data['name'] ?? '-') . "\n"
                . 'Phone: ' . ($data['phone'] ?? '-') . "\n"
                . 'Email: ' . ($data['email'] ?? '-') . "\n\n"
                . self::formatEstimate($estimate)
                . (! empty($data['message']) ? "\n\nMessage:\n" . $data['message'] : '');

            Mail::raw($body, function ($mail) use ($recipient, $data): void {
                $mail->to($recipient)->subject('New chatbot quote estimate');

                if (! empty($data['email'])) {
                    $mail->replyTo($data['email'], $data['name'] ?? null);
                }
            });
        } catch (\Throwable) {
            // The lead stays stored even if mail fails.
        }
    }
}
