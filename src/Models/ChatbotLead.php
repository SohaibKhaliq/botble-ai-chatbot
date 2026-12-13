<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class ChatbotLead extends BaseModel
{
    protected $table = 'trevora_chatbot_leads';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'message',
        'session_id',
        'page_url',
        'status',
    ];
}
