<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProcessingJob;
use App\Models\Tool;
use App\Models\User;
use App\Services\ProcessingTools;
use App\Services\PythonService;
use App\Services\RevenueReport;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DashboardController extends Controller
{
    public function index(PythonService $pythonService): View
    {
        $stats = [
            'visitor_sessions' => DB::table('daily_visits')->sum('visits'),
            'registered_customers' => User::role('Customer')->count(),
            'processed_files' => ProcessingJob::where('status', 'SUCCESS')->sum('input_count'),
            'active_jobs' => ProcessingJob::whereIn('status', ProcessingJob::ACTIVE)->count(),
            'failed_jobs' => ProcessingJob::where('status', 'FAILURE')->count(),
            'total_categories' => Category::count(),
            'total_tools' => Tool::count(),
            'active_tools' => Tool::where('is_active', true)
                ->where('maintenance_mode', false)
                ->whereRelation('category', 'is_active', true)
                ->whereIn('python_task', array_keys(ProcessingTools::OPERATIONS))
                ->count(),
        ];

        $recentTools = Tool::with('category')->latest()->take(5)->get();

        $popularTools = DB::table('processing_jobs')
            ->select('operation', 'tool_name')
            ->selectRaw('COUNT(*) as submissions')
            ->groupBy('operation', 'tool_name')
            ->orderByDesc('submissions')
            ->orderBy('tool_name')
            ->limit(5)
            ->get();

        try {
            $processingOnline = ($pythonService->health()['success'] ?? false) === true;
        } catch (HttpExceptionInterface) {
            $processingOnline = false;
        }

        try {
            $operations = $processingOnline ? $pythonService->operations() : [];
        } catch (HttpExceptionInterface) {
            $operations = [];
        }
        $secureRequest = request()->isSecure();
        $report = config('monetization.admin_visible') && request()->user()->can('revenue.view') ? RevenueReport::rows() : null;

        return view('admin.dashboard', compact('stats', 'recentTools', 'popularTools', 'processingOnline', 'operations', 'secureRequest', 'report'));
    }
}
