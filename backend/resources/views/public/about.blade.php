@extends('layouts.public')

@section('content')
    <article class="container catalog-page">
        <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />

        <header class="page-banner catalog-hero">
            <div>
                <h1>About us</h1>
                <p>{{ $seo['intro'] }}</p>
                <a class="button button-primary about-primary" href="{{ route('tools.index') }}">
                    Browse all tools <x-ui-icon name="arrow_forward" />
                </a>
            </div>
            <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
        </header>

        <section class="catalog-section" aria-labelledby="about-tools">
            <div class="section-heading"><h2 id="about-tools">What you can do</h2></div>
            <div class="about-features">
                <section class="about-feature">
                    <span class="catalog-icon"><x-ui-icon name="description" /></span>
                    <h3>Work with PDFs</h3>
                    <p>Merge files, split or extract pages, reduce file size, and convert between PDF and Word.</p>
                </section>
                <section class="about-feature">
                    <span class="catalog-icon"><x-ui-icon name="image" /></span>
                    <h3>Edit and convert images</h3>
                    <p>Resize or crop photos, change formats, remove backgrounds, or process a batch at once.</p>
                </section>
                <section class="about-feature">
                    <span class="catalog-icon"><x-ui-icon name="photo_library" /></span>
                    <h3>Scan paper documents</h3>
                    <p>Smart Scan straightens page photos and can add searchable text to the resulting PDF.</p>
                </section>
            </div>
        </section>

        <section class="tool-guide" aria-labelledby="about-files">
            <h2 id="about-files">Your files and account</h2>
            <p>Guest access is available on supported tools. Registered customers can choose to save their processing history. Download links expire, and temporary files are scheduled for deletion.</p>
            <div class="about-links">
                <a class="section-link" href="{{ route('website.contact') }}">Contact us <x-ui-icon name="arrow_forward" /></a>
                @if($website['privacy_published'])
                    <a class="section-link" href="{{ route('website.privacy') }}">{{ $website['privacy_title'] }}</a>
                @endif
            </div>
        </section>
    </article>
@endsection
