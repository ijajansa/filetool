@props(['campaigns'])

@if($campaigns->isNotEmpty())
    <aside class="catalog-section campaign-grid" aria-label="Sponsored placements" data-campaign-csrf="{{ csrf_token() }}">
        @foreach($campaigns as $campaign)
            @php($impressionUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('analytics.impression', now()->addHour(), ['campaign' => $campaign->id], absolute: false))
            @if($campaign->channel === 'advertising' && $campaign->adsense_client)
                @pushOnce('scripts', 'filetool-adsense')
                    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $campaign->adsense_client }}" crossorigin="anonymous"></script>
                    <script src="{{ asset('js/adsense.js') }}" defer></script>
                @endPushOnce
                <div class="campaign-card" aria-label="Advertisement" data-impression-url="{{ $impressionUrl }}">
                    <ins class="adsbygoogle" style="display:block"
                         data-ad-client="{{ $campaign->adsense_client }}" data-ad-slot="{{ $campaign->adsense_slot }}"
                         data-ad-format="auto" data-full-width-responsive="true"></ins>
                </div>
            @elseif($campaign->channel === 'advertising')
                <iframe class="campaign-frame" data-impression-url="{{ $impressionUrl }}" title="{{ $campaign->name }}" sandbox="allow-scripts allow-popups"
                        loading="lazy" referrerpolicy="no-referrer" srcdoc="{{ $campaign->ad_markup }}"></iframe>
            @else
                <a class="campaign-card" data-impression-url="{{ $impressionUrl }}" rel="sponsored noopener" referrerpolicy="no-referrer"
                   href="{{ $campaign->channel === 'affiliate' ? route('affiliate.click', $campaign->id) : route('sponsor.click', $campaign->id) }}">
                    @if($campaign->image_url)<img src="{{ $campaign->image_url }}" alt="" loading="lazy" referrerpolicy="no-referrer">@endif
                    <span>{{ $campaign->channel === 'affiliate' ? 'Affiliate link' : 'Sponsored' }}</span>
                    <strong>{{ $campaign->name }}</strong>
                </a>
            @endif
        @endforeach
    </aside>
    @pushOnce('scripts')
        <script src="{{ asset('js/campaign-impressions.js') }}" defer></script>
    @endPushOnce
@endif
