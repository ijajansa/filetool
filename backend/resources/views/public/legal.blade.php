@extends('layouts.public')

@section('content')
    <article class="container website-page">
        <h1>{{ $title }}</h1>
        @foreach($blocks as $block)
            @if(str_starts_with($block, '## ') && ! str_contains($block, "\n"))
                <h2>{{ substr($block, 3) }}</h2>
            @else
                <p class="website-copy">{{ $block }}</p>
            @endif
        @endforeach
        @if(\App\Services\WebsiteSettings::hasContact($website))
            <p><a class="back-link" href="{{ route('website.contact') }}">Contact {{ $website['name'] }}</a></p>
        @endif
    </article>
@endsection
