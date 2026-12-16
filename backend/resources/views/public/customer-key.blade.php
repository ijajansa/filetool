@extends('layouts.public')

@section('content')
<div class="container workspace-page">
    <section class="upload-card" aria-labelledby="key-heading">
        <h1 id="key-heading">Your API key</h1>
        <p>Copy this key now. It is shown once.</p>
        <div class="login-form">
            <label>API key <input value="{{ $key }}" readonly spellcheck="false"></label>
            <a class="back-link" href="{{ route('customer.account') }}">Back to your account</a>
        </div>
    </section>
</div>
@endsection
