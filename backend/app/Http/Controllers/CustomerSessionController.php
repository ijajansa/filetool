<?php

namespace App\Http\Controllers;

use App\Services\AccessAdministration;
use App\Services\CatalogSeo;
use App\Services\SystemControls;
use App\Services\WebsiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerSessionController extends Controller
{
    public function create()
    {
        $settings = SystemControls::current();
        $website = WebsiteSettings::current();

        return view('public.customer-login', [
            'registrationEnabled' => $settings['registration_enabled'],
            'guestEnabled' => $settings['guest_enabled'],
            'seo' => CatalogSeo::page('Customer sign in', 'Sign in to your '.$website['name'].' account.'),
        ]);
    }

    public function store(Request $request)
    {
        AccessAdministration::assertAddressAllowed($request);
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials + ['blocked_at' => null]) || ! $request->user()->hasRole('Customer')) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'The sign-in details were not accepted.']);
        }
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
