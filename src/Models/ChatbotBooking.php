<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class ChatbotBooking extends BaseModel
{
    protected $table = 'trevora_chatbot_bookings';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'service',
        'starts_at',
        'ends_at',
        'timezone',
        'status',
        'google_event_id',
        'google_event_link',
        'calendar_synced',
        'reminder_sent_at',
        'notes',
        'qualification',
        'session_id',
        'page_url',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'calendar_synced' => 'boolean',
        'reminder_sent_at' => 'datetime',
        'qualification' => 'array',
    ];

    public function getQualificationTextAttribute(): string
    {
        return self::formatQualification($this->qualification);
    }

    public static function formatQualification(mixed $qualification): string
    {
        if (! is_array($qualification) || $qualification === []) {
            return '';
        }

        $lines = [];

        foreach ($qualification as $item) {
            if (is_array($item)) {
                $question = trim((string) ($item['question'] ?? ''));
                $answer = trim((string) ($item['answer'] ?? ''));

                if ($question !== '' || $answer !== '') {
                    $lines[] = $question . ': ' . $answer;
                }
            }
        }

        return implode("\n", $lines);
    }
}
