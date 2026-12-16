<?php

namespace App\Http\Controllers;

use App\Services\AccessAdministration;
use App\Services\PrivacyAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CampaignController extends Controller
{
    public function adsTxt()
    {
        $publishers = DB::table('campaigns')->where('channel', 'advertising')->whereNotNull('adsense_client')
            ->distinct()->pluck('adsense_client');
        $lines = $publishers->map(fn ($publisher) => 'google.com, '.substr($publisher, 3).', DIRECT, f08c47fec0942fa0');

        return response($lines->isEmpty() ? '' : $lines->join("\n")."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function affiliate(Request $request, int $campaign)
    {
        AccessAdministration::assertAddressAllowed($request);
        $channel = $request->routeIs('sponsor.click') ? 'sponsorship' : 'affiliate';
        $track = ! PrivacyAnalytics::respectsPrivacy($request);
        $target = DB::transaction(function () use ($campaign, $channel, $track) {
            $campaign = DB::table('campaigns')->where([
                'id' => $campaign, 'channel' => $channel, 'is_active' => true,
            ])->lockForUpdate()->first();
            abort_unless($campaign && is_string($campaign->target_url) && parse_url($campaign->target_url, PHP_URL_SCHEME) === 'https', 404);
            if ($track) {
                DB::table('campaigns')->where('id', $campaign->id)->increment('clicks');
                PrivacyAnalytics::campaignCount($campaign->id, 'clicks');
            }

            return $campaign->target_url;
        });

        return redirect()->away($target)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function impression(Request $request, int $campaign)
    {
        $visitor = PrivacyAnalytics::visitor($request);
        if ($visitor === null) {
            return response()->noContent();
        }

        DB::transaction(function () use ($campaign, $visitor): void {
            $placement = DB::table('campaigns')->where(['id' => $campaign, 'is_active' => true])->first();
            if ($placement === null || ($placement->channel === 'advertising'
                && ! DB::table('platform_flags')->where('name', 'advertisements')->value('enabled'))) {
                return;
            }

            $added = DB::table('campaign_impressions')->insertOrIgnore([
                'day' => today()->toDateString(), 'campaign_id' => $campaign, 'visitor' => $visitor,
            ]);
            if ($added === 1) {
                PrivacyAnalytics::campaignCount($campaign, 'impressions');
            }
        });

        return response()->noContent();
    }
}
