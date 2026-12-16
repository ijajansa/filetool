<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AccessAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $attributes = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);
        unset($attributes['current_password']);
        if (! filled($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }

        $changedPassword = isset($attributes['password']);
        $user->fill($attributes);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($changedPassword) {
            $user->setRememberToken(Str::random(60));
        }
        $user->saveOrFail();
        if ($changedPassword && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate($changedPassword);
        AccessAdministration::audit($request, 'admin.profile_updated', $user->id);

        return back()->with('success', 'Account settings saved.');
    }
}
