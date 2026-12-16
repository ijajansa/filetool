<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProcessingJob;
use App\Models\Tool;
use App\Services\AccessAdministration;
use App\Services\PythonService;
use App\Services\SystemControls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SystemControlController extends Controller
{
    public function index(PythonService $pythonService)
    {
        try {
            $health = $pythonService->operations();
        } catch (HttpExceptionInterface) {
            $health = [];
        }

        return view('admin.system.index', [
            'settings' => SystemControls::current(),
            'switches' => SystemControls::SWITCHES,
            'adsEnabled' => (bool) DB::table('platform_flags')->where('name', 'advertisements')->value('enabled'),
            'health' => $health,
            'activeJobs' => ProcessingJob::whereIn('status', ProcessingJob::ACTIVE)->count(),
            'tools' => Tool::with('category')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $rules = array_fill_keys(array_keys(SystemControls::SWITCHES), ['required', 'boolean']);
        $settings = $request->validate($rules + [
            'ads_enabled' => ['required', 'boolean'],
            'max_upload_mb' => ['required', 'integer', 'between:1,50'],
            'max_active_jobs' => ['nullable', 'integer', 'between:1,10000'],
            'retention_hours' => ['required', 'integer', 'between:1,720'],
        ]);

        DB::transaction(function () use ($request, $settings): void {
            $ads = $settings['ads_enabled'];
            unset($settings['ads_enabled']);
            DB::table('platform_controls')->upsert([['id' => 1] + $settings], 'id', array_keys($settings));
            DB::table('platform_flags')->upsert([['name' => 'advertisements', 'enabled' => $ads]], 'name', ['enabled']);
            AccessAdministration::audit($request, 'system.controls_changed', 'platform');
        });

        return back()->with('success', 'System controls saved.');
    }

    public function workers(Request $request, PythonService $pythonService)
    {
        $request->validate(['paused' => ['required', 'boolean']]);
        $paused = $request->boolean('paused');
        try {
            $pythonService->setWorkerPaused($paused);
        } catch (HttpExceptionInterface) {
            return back()->with('error', 'The worker control signal could not be confirmed.');
        }
        AccessAdministration::audit($request, $paused ? 'workers.paused' : 'workers.resumed', 'processing queue');

        return back()->with('success', $paused ? 'Queue consumption paused. Running jobs can finish.' : 'Queue consumption resumed.');
    }
}
