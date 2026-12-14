<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Models\AiUsage;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Models\ChatbotLead;
use Botble\TrevoraChatbot\Models\ChatbotMessage;
use Botble\TrevoraChatbot\Models\UnansweredQuestion;
use Botble\TrevoraChatbot\Services\AiUsageService;
use Botble\TrevoraChatbot\Supports\Charts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AnalyticsController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'));
    }

    public function index(Request $request): View
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.analytics'));

        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $from = now()->subDays($days - 1)->startOfDay();

        $hasMessages = Schema::hasTable('trevora_chatbot_messages');
        $hasUsage = Schema::hasTable('trevora_chatbot_ai_usage');

        $messages = $hasMessages
            ? ChatbotMessage::query()->where('created_at', '>=', $from)
            : null;

        $totalQuestions = $messages ? (clone $messages)->count() : 0;
        $matchedCount = $messages ? (clone $messages)->where('matched', true)->count() : 0;
        $sessions = $messages ? (clone $messages)->distinct('session_id')->count('session_id') : 0;
        $escalations = $messages ? (clone $messages)->where('escalated', true)->count() : 0;
        $cacheHits = $messages ? (clone $messages)->where('cached', true)->count() : 0;
        $avgScore = $messages ? round((float) (clone $messages)->avg('score'), 1) : 0;

        $leads = Schema::hasTable('trevora_chatbot_leads')
            ? ChatbotLead::query()->where('created_at', '>=', $from)->count()
            : 0;

        $unansweredOpen = Schema::hasTable('trevora_chatbot_unanswered')
            ? UnansweredQuestion::query()->where('status', 'new')->count()
            : 0;

        $conversion = $sessions > 0 ? round($leads / $sessions * 100, 1) : 0;
        $answerRate = $totalQuestions > 0 ? round($matchedCount / $totalQuestions * 100, 1) : 0;

        // Daily series
        $questionsPerDay = $this->dailySeries($days, function ($date) use ($hasMessages) {
            return $hasMessages
                ? ChatbotMessage::query()->whereDate('created_at', $date)->count()
                : 0;
        });

        $leadsPerDay = $this->dailySeries($days, function ($date) {
            return Schema::hasTable('trevora_chatbot_leads')
                ? ChatbotLead::query()->whereDate('created_at', $date)->count()
                : 0;
        });

        $costPerDay = $this->dailySeries($days, function ($date) use ($hasUsage) {
            return $hasUsage
                ? round((float) AiUsage::query()->whereDate('usage_date', $date)->sum('cost_usd'), 4)
                : 0;
        });

        $engineSplit = $messages
            ? (clone $messages)->selectRaw('engine, COUNT(*) as total')->groupBy('engine')->pluck('total', 'engine')->all()
            : [];

        $languageSplit = $messages
            ? (clone $messages)->selectRaw('language, COUNT(*) as total')->groupBy('language')->pluck('total', 'language')->all()
            : [];

        $sentimentSplit = $messages
            ? (clone $messages)->whereNotNull('sentiment')->selectRaw('sentiment, COUNT(*) as total')->groupBy('sentiment')->pluck('total', 'sentiment')->all()
            : [];

        $topEntries = $messages
            ? (clone $messages)->whereNotNull('matched_entry_id')
                ->selectRaw('matched_entry_id, COUNT(*) as total')
                ->groupBy('matched_entry_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get()
                ->map(fn ($row) => [
                    'name' => ChatbotEntry::query()->whereKey($row->matched_entry_id)->value('name') ?? ('#' . $row->matched_entry_id),
                    'total' => (int) $row->total,
                ])->all()
            : [];

        $topUnanswered = Schema::hasTable('trevora_chatbot_unanswered')
            ? UnansweredQuestion::query()->where('status', 'new')->orderByDesc('ask_count')->limit(10)->get()
            : collect();

        $recentQuestions = $messages
            ? (clone $messages)->latest()->limit(15)->get()
            : collect();

        $usageByProvider = $hasUsage
            ? AiUsage::query()->whereDate('usage_date', '>=', $from->toDateString())
                ->selectRaw('provider, SUM(requests) as requests, SUM(tokens_in) as tokens_in, SUM(tokens_out) as tokens_out, SUM(cost_usd) as cost_usd, SUM(cached_hits) as cached_hits')
                ->groupBy('provider')
                ->get()
            : collect();

        $usageService = app(AiUsageService::class);
        $dailyCap = (float) \Botble\TrevoraChatbot\Supports\ChatbotHelper::getSetting('trevora_chatbot_ai_daily_cost_cap', 0);
        $monthlyCap = (float) \Botble\TrevoraChatbot\Supports\ChatbotHelper::getSetting('trevora_chatbot_ai_monthly_cost_cap', 0);
        $requestCap = (int) \Botble\TrevoraChatbot\Supports\ChatbotHelper::getSetting('trevora_chatbot_ai_daily_request_cap', 0);

        $bookings = Schema::hasTable('trevora_chatbot_bookings')
            ? \Botble\TrevoraChatbot\Models\ChatbotBooking::query()->where('created_at', '>=', $from)->count()
            : 0;

        $handovers = Schema::hasTable('trevora_chatbot_handovers')
            ? \Botble\TrevoraChatbot\Models\ChatbotHandover::query()->where('created_at', '>=', $from)->count()
            : 0;

        return view('plugins/trevora-chatbot::analytics', [
            'days' => $days,
            'cards' => [
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_questions'), 'value' => $totalQuestions, 'icon' => 'ti ti-messages'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_answer_rate'), 'value' => $answerRate . '%', 'icon' => 'ti ti-circle-check'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_sessions'), 'value' => $sessions, 'icon' => 'ti ti-users'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.leads'), 'value' => $leads, 'icon' => 'ti ti-mail'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_conversion'), 'value' => $conversion . '%', 'icon' => 'ti ti-percentage'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_unanswered'), 'value' => $unansweredOpen, 'icon' => 'ti ti-help-circle'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_cache_hits'), 'value' => $cacheHits, 'icon' => 'ti ti-bolt'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_escalations'), 'value' => $escalations, 'icon' => 'ti ti-alert-triangle'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_bookings'), 'value' => $bookings, 'icon' => 'ti ti-calendar'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_handovers'), 'value' => $handovers, 'icon' => 'ti ti-user-share'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_avg_score'), 'value' => $avgScore, 'icon' => 'ti ti-target'],
                ['label' => trans('plugins/trevora-chatbot::chatbot.analytics_cost_today'), 'value' => '$' . number_format($usageService->costToday(), 4), 'icon' => 'ti ti-coin'],
            ],
            'questionsChart' => Charts::line($questionsPerDay),
            'leadsChart' => Charts::bars($leadsPerDay, '#22c55e'),
            'costChart' => Charts::line($costPerDay, '#a855f7'),
            'engineChart' => Charts::donut($engineSplit),
            'languageChart' => Charts::donut($languageSplit),
            'sentimentChart' => Charts::donut($sentimentSplit),
            'topEntries' => $topEntries,
            'topEntriesChart' => Charts::bars(array_column($topEntries, 'total', 'name'), '#0ea5e9'),
            'topUnanswered' => $topUnanswered,
            'recentQuestions' => $recentQuestions,
            'usageByProvider' => $usageByProvider,
            'caps' => [
                'daily_cost' => $dailyCap,
                'monthly_cost' => $monthlyCap,
                'daily_requests' => $requestCap,
                'cost_today' => $usageService->costToday(),
                'cost_month' => $usageService->costThisMonth(),
                'requests_today' => $usageService->requestsToday(),
            ],
        ]);
    }

    protected function dailySeries(int $days, callable $valueFor): array
    {
        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $series[$date->format('d M')] = $valueFor($date->toDateString());
        }

        return $series;
    }
}
