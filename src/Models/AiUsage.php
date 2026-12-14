<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;

class AiUsage extends BaseModel
{
    protected $table = 'trevora_chatbot_ai_usage';

    protected $fillable = [
        'usage_date',
        'provider',
        'model',
        'requests',
        'tokens_in',
        'tokens_out',
        'cost_usd',
        'cached_hits',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'requests' => 'integer',
        'tokens_in' => 'integer',
        'tokens_out' => 'integer',
        'cost_usd' => 'float',
        'cached_hits' => 'integer',
    ];
}
