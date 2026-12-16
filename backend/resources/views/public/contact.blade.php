@extends('layouts.public')

@section('content')
    <article class="container contact-page">
        <header class="contact-hero">
            <div>
                <h1>Contact us</h1>
                <p>{{ $website['contact_intro'] }}</p>
            </div>
            <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
        </header>

        <section class="contact-content" aria-labelledby="contact-options">
            <h2 id="contact-options">Get in touch</h2>
            @if($hasContact)
                <dl class="contact-channels">
                    @if($website['contact_email'])
                        <div class="contact-channel">
                            <dt><span class="contact-channel-icon" aria-hidden="true">@</span>Email</dt>
                            <dd><a href="mailto:{{ $website['contact_email'] }}">{{ $website['contact_email'] }} <x-ui-icon name="arrow_outward" /></a></dd>
                        </div>
                    @endif
                    @if($website['contact_phone'])
                        <div class="contact-channel">
                            <dt><span class="contact-channel-icon" aria-hidden="true">☎</span>Phone</dt>
                            <dd><a href="tel:{{ preg_replace('/[^+0-9]/', '', $website['contact_phone']) }}">{{ $website['contact_phone'] }} <x-ui-icon name="arrow_outward" /></a></dd>
                        </div>
                    @endif
                    @if($website['contact_address'])
                        <div class="contact-channel">
                            <dt><span class="contact-channel-icon"><x-ui-icon name="description" /></span>Address</dt>
                            <dd><address>{{ $website['contact_address'] }}</address></dd>
                        </div>
                    @endif
                </dl>
            @else
                <div class="contact-empty">
                    <p>Support contact details are currently unavailable.</p>
                    <a class="button button-primary" href="{{ route('home') }}">Browse tools <x-ui-icon name="arrow_forward" /></a>
                </div>
            @endif
        </section>
    </article>
@endsection
