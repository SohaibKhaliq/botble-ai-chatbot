<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class ChatbotEntry extends BaseModel
{
    protected $table = 'trevora_chatbot_entries';

    protected $fillable = [
        'name',
        'category',
        'keywords',
        'answer_en',
        'answer_ar',
        'priority',
        'order',
        'is_active',
    ];

    protected $casts = [
        'priority' => 'integer',
        'order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderByDesc('priority')
            ->orderBy('order')
            ->orderBy('id');
    }
}
