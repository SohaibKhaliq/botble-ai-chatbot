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
        'qualification',
        'estimate',
        'source',
    ];

    protected $casts = [
        'qualification' => 'array',
        'estimate' => 'array',
    ];

    public function getQualificationTextAttribute(): string
    {
        return ChatbotBooking::formatQualification($this->qualification);
    }

    public function getEstimateTextAttribute(): string
    {
        return \Botble\TrevoraChatbot\Services\QuoteService::formatEstimate($this->estimate);
    }
}
