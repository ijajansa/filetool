@php($siteBrand = \App\Services\WebsiteSettings::current())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') — {{ $siteBrand['name'] }} Admin</title>
    <link rel="icon" href="{{ \App\Services\WebsiteSettings::assetUrl('favicon', $siteBrand) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/filetool.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-site">
    <a class="skip-link" href="#admin-content">Skip to content</a>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
            <div class="admin-sidebar-heading">
                <a class="admin-brand" href="{{ route('home') }}" aria-label="{{ $siteBrand['name'] }} home"><x-brand :website="$siteBrand" /></a>
                <button class="admin-sidebar-close" id="admin-sidebar-close" type="button" aria-label="Close navigation" hidden>Close</button>
            </div>
            <nav class="admin-nav" aria-label="Admin navigation">
                @can('dashboard.view')
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <x-ui-icon name="grid_view" /> Overview
                    </a>
                @endcan
                @can('categories.view')
                    <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="{{ request()->routeIs('admin.categories.index') ? 'page' : 'location' }}" @endif>
                        <x-ui-icon name="folder_open" /> Categories
                    </a>
                @endcan
                @can('tools.view')
                    <a href="{{ route('admin.tools.index') }}" @if(request()->routeIs('admin.tools.*')) aria-current="{{ request()->routeIs('admin.tools.index') ? 'page' : 'location' }}" @endif>
                        <x-ui-icon name="description" /> Tools
                    </a>
                @endcan
                @can('users.view')
                    <a href="{{ route('admin.customers.index') }}" @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif>
                        <x-ui-icon name="lock_open" /> Customers
                    </a>
                @endcan
                @role('Super Admin')
                    <a href="{{ route('admin.website.index') }}" @if(request()->routeIs('admin.website.*')) aria-current="page" @endif>
                        <x-ui-icon name="edit_note" /> Website Settings
                    </a>
                    <a href="{{ route('admin.system.index') }}" @if(request()->routeIs('admin.system.*', 'admin.people.*')) aria-current="page" @endif>
                        <x-ui-icon name="lock" /> System
                    </a>
                @endrole
                @can('reports.view')
                    <a href="{{ route('admin.analytics.index') }}" @if(request()->routeIs('admin.analytics.*')) aria-current="page" @endif>
                        <x-ui-icon name="grid_view" /> Analytics
                    </a>
                @endcan
                @if(config('monetization.admin_visible') && auth()->user()->canAny(['revenue.view', 'advertisements.manage']))
                    <a href="{{ route('admin.monetization.index') }}" @if(request()->routeIs('admin.monetization.*')) aria-current="page" @endif>
                        <x-ui-icon name="grid_view" /> Monetization
                    </a>
                @endif
                @can('jobs.view')
                    <a href="{{ route('admin.jobs.index') }}" @if(request()->routeIs('admin.jobs.index')) aria-current="page" @endif>
                        <x-ui-icon name="rotate_right" /> Jobs
                    </a>
                @endcan
            </nav>

            <a class="admin-site-link" href="{{ route('home') }}">
                View website <x-ui-icon name="arrow_outward" />
            </a>
        </aside>
        <button class="admin-sidebar-backdrop" id="admin-sidebar-backdrop" type="button" aria-label="Close navigation" hidden></button>

        <div class="admin-main">
            <header class="admin-topbar">
                <button class="admin-menu-button" id="admin-menu-button" type="button" aria-controls="admin-sidebar" aria-expanded="false" hidden>Menu</button>
                <span class="admin-context">Admin <span aria-hidden="true">/</span> <strong>@yield('section', 'Overview')</strong></span>
                <details class="admin-account-menu">
                    <summary aria-label="Account menu">
                        <span class="admin-avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="admin-account-name">{{ auth()->user()->name }}</span>
                        <span class="admin-account-chevron" aria-hidden="true">▾</span>
                    </summary>
                    <div class="admin-account-dropdown">
                        <a href="{{ route('admin.profile.edit') }}" @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>Account settings</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit">Sign out</button>
                        </form>
                    </div>
                </details>
            </header>

            <main id="admin-content" class="admin-content">
                @yield('content')
            </main>
        </div>
    </div>
    <script type="module" src="{{ asset('js/admin-menu.js') }}"></script>
    @stack('scripts')
</body>
</html>
