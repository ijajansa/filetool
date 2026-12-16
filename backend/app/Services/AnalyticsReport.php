<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AnalyticsReport
{
    public const SOURCES = [
        'direct' => 'Direct or unknown',
        'search' => 'Organic search',
        'social' => 'Social media',
        'referral' => 'Other websites',
        'paid' => 'Paid campaigns',
        'email' => 'Email campaigns',
    ];

    public function build(CarbonInterface $from, CarbonInterface $to, string $audience): array
    {
        $visits = $this->visits($from, $to, $audience);
        $traffic = $this->traffic($from, $to, $audience);
        $jobs = $this->jobs($from, $to, $audience);

        $breakdowns = [];
        foreach (['country' => 'Country', 'device' => 'Device', 'browser' => 'Browser'] as $column => $label) {
            $breakdowns[$label] = (clone $visits)->select($column.' as label')->selectRaw('COUNT(*) AS total')
                ->groupBy($column)->orderByDesc('total')->orderBy($column)->limit(10)->get();
        }
        $pages = (clone $traffic)->select('path')->selectRaw('SUM(page_views) AS views, SUM(sessions) AS sessions')
            ->groupBy('path')->orderByDesc('views')->orderBy('path')->limit(15)->get();
        $landings = (clone $traffic)->select('path')->selectRaw('SUM(sessions) AS sessions')
            ->groupBy('path')->havingRaw('SUM(sessions) > 0')->orderByDesc('sessions')->orderBy('path')->limit(15)->get();
        $sources = (clone $traffic)->select('source')->selectRaw('SUM(page_views) AS views, SUM(sessions) AS sessions')
            ->groupBy('source')->orderByDesc('sessions')->orderBy('source')->get();
        $tools = (clone $jobs)->select('tool_name')->selectRaw('COUNT(*) AS total')
            ->groupBy('tool_name')->orderByDesc('total')->orderBy('tool_name')->limit(10)->get();
        $collectionStart = DB::table('catalog_traffic')->min('day');
        $series = $this->daily($from, $to, $audience, $collectionStart);
        $totals = $this->totals($visits, $series);
        $days = (int) $from->diffInDays($to) + 1;
        $previousFrom = $from->copy()->subDays($days);
        $previousTo = $from->copy()->subDay();
        $previous = null;

        if ($previousFrom->gte(today()->subDays(89))) {
            $previous = $this->daily($previousFrom, $previousTo, $audience, $collectionStart);
        }

        $processing = [
            'processing_ms' => (clone $jobs)->where('status', 'SUCCESS')->avg('processing_ms'),
            'queue_wait_ms' => (clone $jobs)->avg('queue_wait_ms'),
            'api_jobs' => DB::table('api_usage')->where('period', BusinessApi::period())->sum('jobs'),
        ];

        return compact('breakdowns', 'pages', 'landings', 'sources', 'tools', 'series', 'previous', 'totals', 'processing', 'collectionStart');
    }

    private function visits(CarbonInterface $from, CarbonInterface $to, string $audience): Builder
    {
        return DB::table('catalog_visits')->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->when($audience !== 'all', fn (Builder $query) => $query->where($audience.'_seen', true));
    }

    private function traffic(CarbonInterface $from, CarbonInterface $to, string $audience): Builder
    {
        return DB::table('catalog_traffic')->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->when($audience !== 'all', fn (Builder $query) => $query->where('audience', $audience));
    }

    private function jobs(CarbonInterface $from, CarbonInterface $to, string $audience): Builder
    {
        return DB::table('processing_jobs')->where('created_at', '>=', $from->copy()->startOfDay())
            ->where('created_at', '<', $to->copy()->addDay()->startOfDay())
            ->when($audience === 'guest', fn (Builder $query) => $query->whereNull('user_id'))
            ->when($audience === 'customer', fn (Builder $query) => $query->whereIn('user_id', User::role('Customer')->select('users.id')));
    }

    private function daily(CarbonInterface $from, CarbonInterface $to, string $audience, ?string $collectionStart): array
    {
        $visits = $this->visits($from, $to, $audience)->selectRaw('day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day');
        $traffic = $this->traffic($from, $to, $audience)
            ->selectRaw("day, SUM(page_views) AS views, SUM(sessions) AS sessions, SUM(CASE WHEN source = 'search' THEN sessions ELSE 0 END) AS organic")
            ->groupBy('day')->get()->keyBy('day');
        $jobs = $this->jobs($from, $to, $audience)
            ->selectRaw("DATE(created_at) AS day, COUNT(*) AS jobs, SUM(CASE WHEN status = 'SUCCESS' THEN 1 ELSE 0 END) AS successful, SUM(CASE WHEN status = 'FAILURE' THEN 1 ELSE 0 END) AS failed")
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $signups = $audience === 'guest' ? collect() : User::role('Customer')
            ->where('users.created_at', '>=', $from->copy()->startOfDay())->where('users.created_at', '<', $to->copy()->addDay()->startOfDay())
            ->selectRaw('DATE(users.created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(users.created_at)')->pluck('total', 'day');
        $rows = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $day = $date->toDateString();
            $entry = $traffic->get($day);
            $outcome = $jobs->get($day);
            $hasTrafficData = $collectionStart !== null && $day >= $collectionStart;
            $rows[] = [
                'day' => $day,
                'visitors' => (int) ($visits[$day] ?? 0),
                'views' => $hasTrafficData ? (int) ($entry->views ?? 0) : null,
                'sessions' => $hasTrafficData ? (int) ($entry->sessions ?? 0) : null,
                'organic' => $hasTrafficData ? (int) ($entry->organic ?? 0) : null,
                'signups' => (int) ($signups[$day] ?? 0),
                'jobs' => (int) ($outcome->jobs ?? 0),
                'successful' => (int) ($outcome->successful ?? 0),
                'failed' => (int) ($outcome->failed ?? 0),
            ];
        }

        return $rows;
    }

    private function totals(Builder $visits, array $series): array
    {
        $totals = ['visitors' => $visits->distinct()->count('visitor')];
        foreach (['views', 'sessions', 'organic', 'signups', 'jobs', 'successful', 'failed'] as $metric) {
            $values = array_filter(array_column($series, $metric), is_int(...));
            $totals[$metric] = $values === [] ? null : array_sum($values);
        }

        return $totals;
    }
}
