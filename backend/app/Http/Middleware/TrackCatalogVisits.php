<?php

namespace App\Http\Middleware;

use App\Services\AccessAdministration;
use App\Services\PrivacyAnalytics;
use App\Services\SystemControls;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HtmlResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TrackCatalogVisits
{
    public function handle(Request $request, Closure $next): Response
    {
        AccessAdministration::assertAddressAllowed($request);
        abort_if(SystemControls::current()['emergency_maintenance'], 503, 'fileTool is temporarily in maintenance mode.');
        $response = $next($request);
        $session = $request->session();

        if (! $request->isMethod('GET') || ! $response->isSuccessful() || ! PrivacyAnalytics::tracksPage($request)) {
            return $response;
        }

        $view = $response instanceof HtmlResponse ? $response->getOriginalContent() : null;
        $canonical = $view instanceof View ? ($view->getData()['seo']['canonical'] ?? null) : null;
        $path = $canonical !== null ? parse_url($canonical, PHP_URL_PATH) : null;
        if ($request->routeIs('search')) {
            $path = '/search';
        }
        if (! is_string($path) || $path === '' || strlen($path) > 255) {
            return $response;
        }

        PrivacyAnalytics::recordVisit($request, $path);
        if (! $session->has('catalog_visit_counted')) {
            $day = today()->toDateString();
            DB::table('daily_visits')->insertOrIgnore(['day' => $day]);
            DB::table('daily_visits')->where('day', $day)->increment('visits');
            $session->put('catalog_visit_counted', true);
        }

        return $response;
    }
}
