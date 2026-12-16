@extends('layouts.admin')
@section('title', 'Analytics')
@section('section', 'Analytics')

@section('content')
<header class="admin-page-heading analytics-heading">
    <div><h1>Analytics</h1><p>See how visitors find fileTool and what they do after arriving.</p></div>
</header>

<div class="admin-panel analytics-filters">
    <nav aria-label="Date range" class="analytics-ranges">
        @foreach([7, 30, 90] as $period)
            <a class="analytics-chip" href="{{ route('admin.analytics.index', ['days' => $period, 'audience' => $audience]) }}"
                @if(!$custom && $days === $period) aria-current="true" @endif>{{ $period }} days</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('admin.analytics.index') }}" class="analytics-range-form">
        <label class="admin-field">From
            <input type="date" name="from" value="{{ old('from', $from->toDateString()) }}" min="{{ $earliest->toDateString() }}" max="{{ $today->toDateString() }}" required>
        </label>
        <label class="admin-field">To
            <input type="date" name="to" value="{{ old('to', $to->toDateString()) }}" min="{{ $earliest->toDateString() }}" max="{{ $today->toDateString() }}" required>
        </label>
        <label class="admin-field"><span id="analytics-audience-label">Audience</span>
            <select name="audience" aria-labelledby="analytics-audience-label">
                @foreach(['all' => 'Everyone', 'guest' => 'Guests', 'customer' => 'Signed-in customers'] as $key => $label)
                    <option value="{{ $key }}" @selected($audience === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="button admin-button-secondary">Apply</button>
    </form>
    <x-admin.alerts />
</div>

@php
    $trafficLabels = ['visitors' => 'Unique visitors', 'views' => 'Page views', 'sessions' => 'Sessions', 'organic' => 'Search referrals'];
    if ($audience !== 'guest') {
        $trafficLabels['signups'] = 'New customers';
    }
    $jobLabels = ['jobs' => 'Jobs submitted', 'successful' => 'Successful jobs', 'failed' => 'Failed jobs'];
    $labels = ['traffic' => $trafficLabels, 'processing' => $jobLabels];
@endphp

<section class="admin-panel analytics-panel" aria-labelledby="traffic-heading" data-analytics-chart="traffic">
    <header class="analytics-panel-heading">
        <div>
            <h2 id="traffic-heading">Website traffic</h2>
            <p>{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }} · {{ config('app.timezone') }}</p>
        </div>
        @if($previous)
            <label class="admin-check"><input type="checkbox" data-chart-compare> Compare previous period</label>
        @endif
    </header>
    <div class="analytics-metrics" aria-label="Traffic chart metrics">
        @foreach($trafficLabels as $metric => $label)
            <button type="button" class="analytics-metric" data-chart-metric="{{ $metric }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                <span>{{ $label }}</span><strong>{{ $totals[$metric] === null ? '—' : number_format($totals[$metric]) }}</strong>
            </button>
        @endforeach
    </div>
    <div class="analytics-chart-frame">
        <canvas data-chart-canvas aria-label="Interactive daily traffic trend" tabindex="0">
            Daily traffic values are available in the table below.
        </canvas>
    </div>
    <output data-chart-output class="analytics-chart-output" aria-live="polite"></output>
    <p class="admin-overview-note">
        @if($collectionStart)
            Page views, sessions, traffic sources and visitor audience splits are available from {{ \Illuminate\Support\Carbon::parse($collectionStart)->format('M j, Y') }}.
        @else
            Page views, sessions, traffic sources and visitor audience splits will appear as visitors use the site.
        @endif
        Search referrals count arrivals from recognizable search engines.
    </p>
    <details class="analytics-table-details">
        <summary>View daily traffic data</summary>
        <div class="admin-table-scroll"><table class="admin-table">
            <thead><tr><th scope="col">Date</th>@foreach($trafficLabels as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($series as $row)
                    <tr><th scope="row">{{ $row['day'] }}</th>
                        @foreach($trafficLabels as $key => $label)<td>{{ $row[$key] === null ? '—' : number_format($row[$key]) }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </details>
</section>

<x-admin.analytics-table title="Traffic sources" label="Source" :headers="['Sessions', 'Page views']"
    :rows="$sources->map(fn ($row) => [\App\Services\AnalyticsReport::SOURCES[$row->source] ?? 'Unknown', (int) $row->sessions, (int) $row->views])" />

<div class="analytics-breakdowns">
    <x-admin.analytics-table title="Top landing pages" label="Page" :headers="['Sessions']"
        :rows="$landings->map(fn ($row) => [$row->path, (int) $row->sessions])" />
    <x-admin.analytics-table title="Most viewed pages" label="Page" :headers="['Page views']"
        :rows="$pages->map(fn ($row) => [$row->path, (int) $row->views])" />
    @foreach($breakdowns as $label => $rows)
        <x-admin.analytics-table :title="$label" :label="$label" :headers="['Visitor days']"
            :rows="$rows->map(fn ($row) => [$row->label ?? 'Unknown', (int) $row->total])" />
    @endforeach
    <x-admin.analytics-table title="Tool usage" label="Tool" :headers="['Jobs']"
        :rows="$tools->map(fn ($row) => [$row->tool_name, (int) $row->total])" />
</div>

<section class="admin-panel analytics-panel" aria-labelledby="processing-heading" data-analytics-chart="processing">
    <header class="analytics-panel-heading">
        <div><h2 id="processing-heading">Processing activity</h2><p>Jobs grouped by submission date.</p></div>
        @if($previous)
            <label class="admin-check"><input type="checkbox" data-chart-compare> Compare previous period</label>
        @endif
    </header>
    <div class="analytics-metrics" aria-label="Processing chart metrics">
        @foreach($jobLabels as $metric => $label)
            <button type="button" class="analytics-metric" data-chart-metric="{{ $metric }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                <span>{{ $label }}</span><strong>{{ number_format($totals[$metric]) }}</strong>
            </button>
        @endforeach
    </div>
    <div class="analytics-chart-frame">
        <canvas data-chart-canvas aria-label="Interactive daily processing trend" tabindex="0">
            Daily processing values are available in the table below.
        </canvas>
    </div>
    <output data-chart-output class="analytics-chart-output" aria-live="polite"></output>
    <details class="analytics-table-details">
        <summary>View daily processing data</summary>
        <div class="admin-table-scroll"><table class="admin-table">
            <thead><tr><th scope="col">Date</th>@foreach($jobLabels as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>@foreach($series as $row)<tr><th scope="row">{{ $row['day'] }}</th>
                @foreach($jobLabels as $key => $label)<td>{{ number_format($row[$key]) }}</td>@endforeach
            </tr>@endforeach</tbody>
        </table></div>
    </details>
    <dl class="analytics-operational">
        <div><dt>Avg. worker time</dt><dd>{{ $processing['processing_ms'] === null ? '—' : number_format($processing['processing_ms'] / 1000, 2).' s' }}</dd></div>
        <div><dt>Avg. queue wait</dt><dd>{{ $processing['queue_wait_ms'] === null ? '—' : number_format($processing['queue_wait_ms'] / 1000, 2).' s' }}</dd></div>
        <div><dt>API jobs this month</dt><dd>{{ number_format($processing['api_jobs']) }}</dd></div>
        <div><dt>Queued now</dt><dd>{{ isset($operations['queued_messages']) ? number_format($operations['queued_messages']) : '—' }}</dd></div>
        <div><dt>Processing storage</dt><dd>{{ isset($operations['storage_bytes']) ? number_format($operations['storage_bytes'] / 1048576, 2).' MiB' : '—' }}</dd></div>
    </dl>
</section>

@if($campaigns !== null)
    <x-admin.analytics-table title="Campaign performance" label="Campaign" :headers="['Impressions', 'Clicks']"
        :rows="$campaigns->map(fn ($row) => [$row->name, (int) $row->impressions, (int) $row->clicks])" />
@endif
@if($revenue !== null)<x-admin.revenue-report :report="$revenue" />@endif

<p class="admin-overview-note analytics-privacy">Visit tracking honors browser privacy opt-outs. Country requires a country code from a trusted proxy. Google Search impressions, queries and rankings come from Google Search Console.</p>

@php($chartData = compact('series', 'previous', 'labels'))
<script type="application/json" id="analytics-series">@json($chartData)</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/admin-analytics.js') }}"></script>
@endpush
