<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsReport;
use App\Services\PythonService;
use App\Services\RevenueReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsReport $analytics, PythonService $pythonService): View
    {
        $today = today();
        $earliest = $today->copy()->subDays(89);
        $filters = $request->validate([
            'days' => ['nullable', Rule::in([7, 30, 90])],
            'audience' => ['nullable', Rule::in(['all', 'guest', 'customer'])],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d', 'after_or_equal:'.$earliest->toDateString()],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.$today->toDateString()],
        ]);
        $custom = isset($filters['from'], $filters['to']);
        $days = (int) ($filters['days'] ?? 30);
        $audience = $filters['audience'] ?? 'all';
        $from = $custom ? Carbon::parse($filters['from'])->startOfDay() : $today->copy()->subDays($days - 1);
        $to = $custom ? Carbon::parse($filters['to'])->startOfDay() : $today;
        $report = $analytics->build($from, $to, $audience);
        $campaigns = null;
        $revenue = null;
        if (config('monetization.admin_visible')) {
            $campaigns = DB::table('campaign_daily_metrics')->join('campaigns', 'campaigns.id', '=', 'campaign_daily_metrics.campaign_id')
                ->whereBetween('campaign_daily_metrics.day', [$from->toDateString(), $to->toDateString()])
                ->select('campaigns.name', 'campaigns.channel')
                ->selectRaw('SUM(impressions) AS impressions, SUM(campaign_daily_metrics.clicks) AS clicks')
                ->groupBy('campaigns.id', 'campaigns.name', 'campaigns.channel')->orderByDesc('impressions')->get();
            $revenue = $request->user()->can('revenue.view') ? RevenueReport::rows() : null;
        }

        try {
            $operations = $pythonService->operations();
        } catch (HttpExceptionInterface) {
            $operations = [];
        }

        return view('admin.analytics.index', $report + compact(
            'days', 'audience', 'from', 'to', 'earliest', 'today', 'custom', 'campaigns', 'revenue', 'operations',
        ));
    }
}
