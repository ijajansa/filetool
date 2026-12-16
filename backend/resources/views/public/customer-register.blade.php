@extends('layouts.public')

@section('content')
    <x-customer-auth title="Create an account" description="Manage your account and choose whether to save your processing history.">
        <form class="login-form customer-auth-form" method="POST" action="{{ route('customer.register.submit') }}">
            @csrf
            @foreach([
                'name' => ['Name', 'text', 'name'],
                'email' => ['Email', 'email', 'username'],
                'password' => ['Password', 'password', 'new-password'],
                'password_confirmation' => ['Confirm password', 'password', 'new-password'],
            ] as $name => [$label, $type, $autocomplete])
                <div class="customer-field">
                    <label for="customer-{{ $name }}">{{ $label }}</label>
                    <input id="customer-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
                        @if($type === 'password') minlength="12" @else value="{{ old($name) }}" @endif
                        @if($errors->has($name)) aria-invalid="true" @endif
                        @if($errors->has($name) || $name === 'password') aria-describedby="{{ $errors->has($name) ? 'customer-'.$name.'-error' : 'customer-password-hint' }}" @endif>
                    @error($name)<p class="customer-field-error" id="customer-{{ $name }}-error" role="alert">{{ $message }}</p>@enderror
                    @if($name === 'password' && !$errors->has($name))
                        <p class="customer-field-hint" id="customer-password-hint">Use at least 12 characters.</p>
                    @endif
                </div>
            @endforeach
            <button class="button button-primary" type="submit">Create account <x-ui-icon name="arrow_forward" /></button>
        </form>

        <div class="customer-auth-links">
            <p>Already have an account? <a href="{{ route('customer.login') }}">Sign in</a></p>
        </div>
    </x-customer-auth>
@endsection
