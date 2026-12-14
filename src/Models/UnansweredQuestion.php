<?php

namespace Botble\TrevoraChatbot\Models;

use Botble\Base\Models\BaseModel;
use Botble\TrevoraChatbot\Services\ChatbotEngine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class UnansweredQuestion extends BaseModel
{
    protected $table = 'trevora_chatbot_unanswered';

    protected $fillable = [
        'question',
        'question_hash',
        'language',
        'sample_answer',
        'ask_count',
        'status',
        'entry_id',
        'session_id',
        'last_asked_at',
    ];

    protected $casts = [
        'ask_count' => 'integer',
        'entry_id' => 'integer',
        'last_asked_at' => 'datetime',
    ];

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', 'new');
    }

    /**
     * Record a question the chatbot could not answer from its knowledge.
     * Repeat asks of the same question bump the counter instead of
     * creating duplicates.
     */
    public static function record(string $question, string $language, ?string $sessionId = null, ?string $sampleAnswer = null): ?self
    {
        if (! Schema::hasTable('trevora_chatbot_unanswered')) {
            return null;
        }

        try {
            $hash = hash('sha256', app(ChatbotEngine::class)->normalize($question));

            $existing = static::query()->where('question_hash', $hash)->first();

            if ($existing) {
                $existing->increment('ask_count');
                $existing->update([
                    'last_asked_at' => now(),
                    'session_id' => $sessionId ?? $existing->session_id,
                ]);

                return $existing;
            }

            return static::query()->create([
                'question' => $question,
                'question_hash' => $hash,
                'language' => $language,
                'sample_answer' => $sampleAnswer,
                'ask_count' => 1,
                'status' => 'new',
                'session_id' => $sessionId,
                'last_asked_at' => now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }
}
