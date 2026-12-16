@php($siteBrand = \App\Services\WebsiteSettings::current())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Admin sign in — {{ $siteBrand['name'] }}</title>
    <link rel="icon" href="{{ \App\Services\WebsiteSettings::assetUrl('favicon', $siteBrand) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/filetool.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-login">
    <main class="admin-login-shell">
        <div class="admin-login-card">
            <a href="{{ route('home') }}" aria-label="{{ $siteBrand['name'] }} home"><x-brand :website="$siteBrand" /></a>
            <h1>Admin sign in</h1>

            <x-admin.alerts />

            <form class="login-form" method="POST" action="{{ route('admin.login.submit') }}">
                @csrf

                <label>
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
                </label>

                <label>
                    Password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>

                <label class="remember-choice">
                    <input type="checkbox" name="remember" value="1">
                    Remember me
                </label>

                <button class="button button-primary" type="submit">Sign in</button>
            </form>
        </div>
        <img class="admin-login-art" src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
    </main>
</body>
</html>
