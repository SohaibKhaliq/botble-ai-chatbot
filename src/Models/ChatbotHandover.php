<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class ChatbotHandover extends BaseModel
{
    protected $table = 'trevora_chatbot_handovers';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'message',
        'transcript',
        'qualification',
        'status',
        'admin_reply',
        'replied_at',
        'session_id',
        'page_url',
    ];

    protected $casts = [
        'transcript' => 'array',
        'qualification' => 'array',
        'replied_at' => 'datetime',
    ];

    public function getTranscriptTextAttribute(): string
    {
        if (! is_array($this->transcript)) {
            return '';
        }

        $lines = [];

        foreach ($this->transcript as $turn) {
            if (! is_array($turn)) {
                continue;
            }

            $role = ($turn['role'] ?? '') === 'assistant' ? 'Bot' : 'Visitor';
            $text = trim((string) ($turn['text'] ?? ''));

            if ($text !== '') {
                $lines[] = $role . ': ' . $text;
            }
        }

        return implode("\n\n", $lines);
    }

    public function getQualificationTextAttribute(): string
    {
        return ChatbotBooking::formatQualification($this->qualification);
    }
}
