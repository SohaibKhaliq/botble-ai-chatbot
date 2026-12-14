@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-bold">{{ trans('plugins/trevora-chatbot::chatbot.analytics_range') }}:</span>
        @foreach ([7, 30, 90] as $range)
            <a href="{{ route('trevora-chatbot.analytics', ['days' => $range]) }}"
               class="btn btn-sm {{ $days === $range ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ trans('plugins/trevora-chatbot::chatbot.analytics_days', ['days' => $range]) }}
            </a>
        @endforeach
    </div>

    <div class="row row-cards mb-3">
        @foreach ($cards as $card)
            <div class="col-sm-6 col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <span class="avatar bg-primary-lt me-3"><i class="{{ $card['icon'] }}"></i></span>
                            <div>
                                <div class="h2 mb-0">{{ $card['value'] }}</div>
                                <div class="text-secondary">{{ $card['label'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_questions_chart') }}</h3></div>
                <div class="card-body">{!! $questionsChart !!}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_engine_chart') }}</h3></div>
                <div class="card-body">{!! $engineChart !!}</div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_leads_chart') }}</h3></div>
                <div class="card-body">{!! $leadsChart !!}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_language_chart') }}</h3></div>
                <div class="card-body">{!! $languageChart !!}</div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_cost_chart') }}</h3></div>
                <div class="card-body">{!! $costChart !!}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_sentiment_chart') }}</h3></div>
                <div class="card-body">{!! $sentimentChart !!}</div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_top_entries') }}</h3></div>
                <div class="card-body">{!! $topEntriesChart !!}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_caps') }}</h3></div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <td>{{ trans('plugins/trevora-chatbot::chatbot.analytics_cost_today') }}</td>
                                <td class="text-end">${{ number_format($caps['cost_today'], 4) }}@if ($caps['daily_cost'] > 0) / ${{ number_format($caps['daily_cost'], 2) }}@endif</td>
                            </tr>
                            <tr>
                                <td>{{ trans('plugins/trevora-chatbot::chatbot.analytics_cost_month') }}</td>
                                <td class="text-end">${{ number_format($caps['cost_month'], 4) }}@if ($caps['monthly_cost'] > 0) / ${{ number_format($caps['monthly_cost'], 2) }}@endif</td>
                            </tr>
                            <tr>
                                <td>{{ trans('plugins/trevora-chatbot::chatbot.analytics_requests_today') }}</td>
                                <td class="text-end">{{ $caps['requests_today'] }}@if ($caps['daily_requests'] > 0) / {{ $caps['daily_requests'] }}@endif</td>
                            </tr>
                        </tbody>
                    </table>
                    <a href="{{ route('trevora-chatbot.settings') }}" class="btn btn-sm btn-outline-primary">{{ trans('plugins/trevora-chatbot::chatbot.customize') }}</a>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_usage_provider') }}</h3></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_provider') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_requests') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_tokens') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_cost') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_cache_hits') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($usageByProvider as $row)
                                <tr>
                                    <td>{{ $row->provider }}</td>
                                    <td>{{ $row->requests }}</td>
                                    <td>{{ number_format($row->tokens_in + $row->tokens_out) }}</td>
                                    <td>${{ number_format($row->cost_usd, 4) }}</td>
                                    <td>{{ $row->cached_hits }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">{{ trans('plugins/trevora-chatbot::chatbot.analytics_no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_top_unanswered') }}</h3></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.unanswered_question') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.unanswered_count') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($topUnanswered as $row)
                                <tr>
                                    <td>{{ $row->question }}</td>
                                    <td>{{ $row->ask_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-secondary">{{ trans('plugins/trevora-chatbot::chatbot.analytics_no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <a href="{{ route('trevora-chatbot.unanswered.index') }}" class="btn btn-sm btn-outline-primary">{{ trans('plugins/trevora-chatbot::chatbot.unanswered') }}</a>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.analytics_recent') }}</h3></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.unanswered_question') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.unanswered_language') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_engine') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_score') }}</th>
                                <th>{{ trans('plugins/trevora-chatbot::chatbot.analytics_when') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentQuestions as $row)
                                <tr>
                                    <td>{{ $row->question }}</td>
                                    <td>{{ $row->language }}</td>
                                    <td>{{ $row->engine ?: 'rules' }}{{ $row->cached ? ' (cache)' : '' }}</td>
                                    <td>{{ $row->score }}</td>
                                    <td>{{ $row->created_at }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">{{ trans('plugins/trevora-chatbot::chatbot.analytics_no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
