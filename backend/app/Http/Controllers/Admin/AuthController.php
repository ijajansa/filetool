<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors([
                    'email' => 'Invalid email or password.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (! $user->hasAnyRole(['Super Admin', 'Admin', 'Staff', 'Support', 'Finance Manager'])) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'You are not authorized to access the admin panel.',
            ]);
        }

        $destination = match (true) {
            $user->can('dashboard.view') => 'admin.dashboard',
            $user->can('reports.view') => 'admin.analytics.index',
            $user->can('tools.view') => 'admin.tools.index',
            $user->can('categories.view') => 'admin.categories.index',
            $user->can('users.view') => 'admin.customers.index',
            $user->can('jobs.view') => 'admin.jobs.index',
            config('monetization.admin_visible') && $user->canAny(['revenue.view', 'advertisements.manage']) => 'admin.monetization.index',
            default => 'admin.workspace',
        };

        return redirect()->intended(route($destination));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
