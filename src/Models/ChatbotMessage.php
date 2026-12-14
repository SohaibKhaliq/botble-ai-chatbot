<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class ChatbotMessage extends BaseModel
{
    protected $table = 'trevora_chatbot_messages';

    protected $fillable = [
        'session_id',
        'question',
        'answer',
        'matched_entry_id',
        'score',
        'language',
        'engine',
        'matched',
        'sentiment',
        'escalated',
        'cached',
        'page_url',
    ];

    protected $casts = [
        'matched_entry_id' => 'integer',
        'score' => 'integer',
        'matched' => 'boolean',
        'escalated' => 'boolean',
        'cached' => 'boolean',
    ];
}
