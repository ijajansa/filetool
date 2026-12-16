<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrivacyAnalytics
{
    public const COOKIE = 'filetool_visitor';

    public static function respectsPrivacy(Request $request): bool
    {
        return $request->header('Sec-GPC') === '1' || $request->header('DNT') === '1';
    }

    public static function visitor(Request $request, bool $issueCookie = false): ?string
    {
        if (self::respectsPrivacy($request)) {
            return null;
        }

        $visitor = $request->cookie(self::COOKIE);
        if (! is_string($visitor) || ! Str::isUuid($visitor)) {
            if (! $issueCookie) {
                return null;
            }

            $visitor = (string) Str::uuid();
        }
        if ($issueCookie) {
            Cookie::queue(cookie(self::COOKIE, $visitor, 60 * 24 * 90, secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'));
        }

        return hash_hmac('sha256', $visitor, config('app.key'));
    }

    public static function tracksPage(Request $request): bool
    {
        return ! self::respectsPrivacy($request)
            && ($request->user() === null || $request->user()->hasRole('Customer'))
            && ! preg_match('/bot\b|crawler|spider|slurp/i', $request->userAgent() ?? '')
            && ! str_contains(strtolower((string) $request->header('Sec-Purpose').' '.$request->header('Purpose')), 'prefetch');
    }

    public static function recordVisit(Request $request, string $path): void
    {
        $visitor = self::visitor($request, issueCookie: true);
        if ($visitor === null) {
            return;
        }

        [$device, $browser] = self::device($request->userAgent());
        $country = config('services.analytics_country_header') && $request->isFromTrustedProxy()
            ? strtoupper((string) $request->header(config('services.analytics_country_header'))) : '';

        $day = today()->toDateString();
        $audience = $request->user() ? 'customer' : 'guest';
        $seen = $audience.'_seen';
        $session = $request->session()->get('catalog_traffic_session');
        $time = now()->timestamp;
        $newSession = ! is_array($session) || $session['at'] <= $time - 1800 || $session['audience'] !== $audience;
        $source = $newSession ? self::source($request) : $session['source'];
        $request->session()->put('catalog_traffic_session', ['at' => $time, 'source' => $source, 'audience' => $audience]);

        DB::transaction(function () use ($day, $visitor, $seen, $device, $browser, $country, $path, $source, $audience, $newSession): void {
            $visit = ['day' => $day, 'visitor' => $visitor];
            DB::table('catalog_visits')->upsert([$visit + [
                'device' => $device, 'browser' => $browser, $seen => true,
                'country' => preg_match('/^[A-Z]{2}$/D', $country) && ! in_array($country, ['XX', 'ZZ'], true) ? $country : null,
            ]], ['day', 'visitor'], [$seen]);

            $traffic = ['day' => $day, 'path' => $path, 'source' => $source, 'audience' => $audience];
            DB::table('catalog_traffic')->insertOrIgnore($traffic);
            DB::table('catalog_traffic')->where($traffic)->incrementEach(['page_views' => 1, 'sessions' => (int) $newSession]);
        });
    }

    private static function source(Request $request): string
    {
        $medium = $request->query('utm_medium');
        $campaign = is_string($medium) ? match (strtolower($medium)) {
            'cpc', 'paid', 'paidsearch', 'paid-social', 'ppc', 'display' => 'paid',
            'email', 'newsletter' => 'email',
            'social', 'social-media' => 'social',
            default => null,
        } : null;
        if ($campaign !== null) {
            return $campaign;
        }

        $host = strtolower((string) parse_url((string) $request->header('Referer'), PHP_URL_HOST));
        if ($host === '' || $host === strtolower($request->getHost())) {
            return 'direct';
        }
        if (preg_match('/(^|\.)(google\.[a-z]{2,3}(\.[a-z]{2})?|bing\.com|search\.yahoo\.com|duckduckgo\.com|baidu\.com|yandex\.(com|ru))$/D', $host)) {
            return 'search';
        }
        if (preg_match('/(^|\.)(facebook\.com|instagram\.com|linkedin\.com|x\.com|twitter\.com|t\.co|reddit\.com|tiktok\.com|youtube\.com)$/D', $host)) {
            return 'social';
        }

        return 'referral';
    }

    public static function campaignCount(int $id, string $metric): void
    {
        $row = ['day' => today()->toDateString(), 'campaign_id' => $id];
        DB::table('campaign_daily_metrics')->insertOrIgnore($row);
        DB::table('campaign_daily_metrics')->where($row)->increment($metric);
    }

    public static function device(?string $ua): array
    {
        $agent = strtolower($ua ?? '');
        $device = match (true) {
            $agent === '' => 'Unknown',
            str_contains($agent, 'ipad'), str_contains($agent, 'tablet') => 'Tablet',
            str_contains($agent, 'mobile'), str_contains($agent, 'iphone') => 'Mobile',
            str_contains($agent, 'android') => 'Tablet',
            default => 'Desktop',
        };

        $browser = match (true) {
            str_contains($agent, 'edg/') => 'Edge',
            str_contains($agent, 'firefox'), str_contains($agent, 'fxios') => 'Firefox',
            str_contains($agent, 'chrome'), str_contains($agent, 'crios') => 'Chrome',
            str_contains($agent, 'safari') => 'Safari',
            default => 'Other',
        };

        return [$device, $browser];
    }
}
