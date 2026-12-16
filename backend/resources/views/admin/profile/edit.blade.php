@extends('layouts.admin')

@section('title', 'Account settings')
@section('section', 'Account settings')

@section('content')
    <header class="admin-page-heading">
        <div><h1>Account settings</h1><p>Update the email and password you use to sign in to the admin panel.</p></div>
    </header>
    <x-admin.alerts />

    <section class="admin-panel admin-editor-form" aria-labelledby="account-settings-heading">
        <h2 id="account-settings-heading">Sign-in details</h2>
        <form method="POST" action="{{ route('admin.profile.update') }}">
            @csrf
            @method('PATCH')
            <div class="admin-form-grid">
                <label class="admin-field admin-field-wide">Email address
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="255" required>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label class="admin-field">New password
                    <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72">
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label class="admin-field">Confirm new password
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72">
                </label>
                <label class="admin-field admin-field-wide">Current password <span>(required to save changes)</span>
                    <input type="password" name="current_password" autocomplete="current-password" required>
                    @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>
            <div class="admin-form-actions"><button class="button button-primary" type="submit">Save account settings</button></div>
        </form>
    </section>
@endsection
