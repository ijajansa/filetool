@php($website ??= \App\Services\WebsiteSettings::current())
<!DOCTYPE html>
<html lang="{{ $website['language'] }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    @if($seo['canonical'])
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $website['name'] }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:url" content="{{ $seo['canonical'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:type" content="image/webp">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="900">
        <meta property="og:image:alt" content="{{ $seo['image_alt'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo['title'] }}">
        <meta name="twitter:description" content="{{ $seo['description'] }}">
        <meta name="twitter:image" content="{{ $seo['image'] }}">
        <meta name="twitter:image:alt" content="{{ $seo['image_alt'] }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    @if($seo['schema'])
        <script type="application/ld+json">@json($seo['schema'])</script>
    @endif
    <link rel="icon" href="{{ \App\Services\WebsiteSettings::assetUrl('favicon', $website) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/filetool.css') }}">
    <meta name="google-adsense-account" content="ca-pub-3917531026488943">
    @stack('styles')
</head>
<body class="public-site">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" aria-label="{{ $website['name'] }} home"><x-brand :website="$website" /></a>
            <button type="button" class="site-menu-button" id="site-menu-button" aria-controls="site-navigation" aria-expanded="false" hidden>
                <span class="site-menu-icon" aria-hidden="true"></span> Menu
            </button>
            <nav class="site-nav" id="site-navigation" aria-label="Main navigation">
                <a href="{{ route('tools.index') }}" @if(request()->routeIs('tools.index')) aria-current="page" @endif>All Tools</a>
                @foreach(\App\Services\WebsiteSettings::navigation($website, 'header') as $link)
                    @continue(in_array(rtrim($link['url'], '/'), [route('tools.index', absolute: false), route('tools.index'), route('website.about', absolute: false), route('website.about')], true))
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ route('website.about') }}" @if(request()->routeIs('website.about')) aria-current="page" @endif>About Us</a>
                <a href="{{ route('website.contact') }}" @if(request()->routeIs('website.contact')) aria-current="page" @endif>Contact</a>
                @guest
                    <a href="{{ route('customer.login') }}" @if(request()->routeIs('customer.login')) aria-current="page" @endif>Sign in</a>
                @else
                    @if(auth()->user()->hasRole('Customer'))<a href="{{ route('customer.account') }}">Account</a>@endif
                    <form method="POST" action="{{ route('customer.logout') }}">@csrf<button class="nav-signout">Sign out</button></form>
                @endguest
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a href="{{ route('home') }}" aria-label="{{ $website['name'] }} home"><x-brand :website="$website" /></a>
            <div class="footer-links">
                <nav aria-label="Footer navigation">
                    @foreach(\App\Services\WebsiteSettings::navigation($website, 'footer') as $link)
                        @continue(in_array(rtrim($link['url'], '/'), [route('website.about', absolute: false), route('website.about')], true))
                        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @endforeach
                    <a href="{{ route('website.about') }}" @if(request()->routeIs('website.about')) aria-current="page" @endif>About Us</a>
                    <a href="{{ route('website.contact') }}">Contact Us</a>
                    @if($website['privacy_published'])<a href="{{ route('website.privacy') }}">{{ $website['privacy_title'] }}</a>@endif
                    @if($website['terms_published'])<a href="{{ route('website.terms') }}">{{ $website['terms_title'] }}</a>@endif
                </nav>
                @if($website['social_links'])
                    <nav aria-label="Social links">
                        @foreach($website['social_links'] as $network => $link)
                            <a href="{{ $link }}" rel="noopener noreferrer">{{ config('website.social_networks.'.$network) }}</a>
                        @endforeach
                    </nav>
                @endif
                @if($website['footer_text'])<p>{{ $website['footer_text'] }}</p>@endif
                <p>© {{ date('Y') }} {{ $website['name'] }}</p>
            </div>
        </div>
    </footer>

    <script type="module" src="{{ asset('js/site-menu.js') }}"></script>
    @stack('scripts')
</body>
</html>
