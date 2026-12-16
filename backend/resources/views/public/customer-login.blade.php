@extends('layouts.public')

@section('content')
    <x-customer-auth title="Sign in" description="Open your account and pick up where you left off.">
        <form method="POST" class="login-form customer-auth-form" action="{{ route('customer.login.submit') }}">
            @csrf
            <div class="customer-field">
                <label for="customer-email">Email</label>
                <input type="email" id="customer-email" name="email" value="{{ old('email') }}" autocomplete="username" required
                    @error('email') aria-invalid="true" aria-describedby="customer-email-error" @enderror>
                @error('email')<p class="customer-field-error" id="customer-email-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="customer-field">
                <label for="customer-password">Password</label>
                <div class="customer-password">
                    <input type="password" id="customer-password" name="password" autocomplete="current-password" required
                        @error('password') aria-invalid="true" aria-describedby="customer-password-error" @enderror>
                    <button type="button" class="password-toggle" data-password-toggle="customer-password" aria-controls="customer-password" aria-label="Show password" hidden>Show</button>
                </div>
                @error('password')<p class="customer-field-error" id="customer-password-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="button button-primary">Sign in <x-ui-icon name="arrow_forward" /></button>
        </form>

        @if($registrationEnabled || $guestEnabled)
            <div class="customer-auth-links">
                @if($registrationEnabled)
                    <p>New here? <a href="{{ route('customer.register') }}">Create an account</a></p>
                @endif
                @if($guestEnabled)
                    <a href="{{ route('home') }}">Continue as a guest</a>
                @endif
            </div>
        @endif
    </x-customer-auth>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/customer-auth.js') }}"></script>
@endpush
