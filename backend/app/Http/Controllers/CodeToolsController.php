<?php

namespace App\Http\Controllers;

use App\Models\Tool;
use App\Services\AccessAdministration;
use App\Services\CodeTools;
use App\Services\DeveloperGenerators;
use App\Services\PhpCodeFormatter;
use App\Services\PythonService;
use App\Services\SystemControls;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CodeToolsController extends Controller
{
    public function process(Request $request, string $slug, PythonService $python, PhpCodeFormatter $phpFormatter, DeveloperGenerators $generators): JsonResponse
    {
        AccessAdministration::assertAddressAllowed($request);
        $tool = Tool::where('slug', $slug)->where('is_active', true)->with('category')->firstOrFail();
        $task = $tool->python_task;
        abort_unless(isset(CodeTools::OPERATIONS[$task]) && $tool->category?->is_active, 404);
        abort_unless($tool->permits($request->user()), 403, 'Sign in with an active account to use this tool.');
        abort_if($tool->maintenance_mode, 503, 'This tool is temporarily under maintenance.');
        SystemControls::requireSubmission(SystemControls::current(), $task, $request->user(), false);

        $contentLimit = in_array($task, ['image_to_base64', 'base64_to_image'], true) ? 10000000 : 500000;
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:'.$contentLimit],
        ]);

        $client = $request->user()
            ? 'user:'.$request->user()->id
            : 'ip:'.hash('sha256', (string) $request->ip());
        $rateKey = 'code:'.$tool->id.':'.$client;
        abort_if(RateLimiter::hit($rateKey, 60) > ($tool->requests_per_minute ?? 20), 429, 'Too many requests. Try again shortly.', [
            'Retry-After' => (string) RateLimiter::availableIn($rateKey),
        ]);

        $operation = CodeTools::OPERATIONS[$task];
        $result = isset(config('developer_catalog.tools')[$task])
            ? ['success' => true, 'output' => $generators->generate($task, $validated['content'])]
            : ($task === 'php_formatter'
            ? ['success' => true, 'output' => $phpFormatter->format($validated['content'])]
            : $python->formatCode($operation['endpoint'], $validated['content']));

        return response()->json($result)->withHeaders([
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
