@extends('layouts.public')

@section('content')
    <div class="container catalog-page all-tools-page">
        <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />

        <header class="page-banner catalog-hero">
            <div>
                <h1>{{ $seo['heading'] }}</h1>
                <p>{{ $seo['intro'] }}</p>
                <x-tool-search />
            </div>
            <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
        </header>

        @if($categories->isNotEmpty())
            <nav class="all-tools-categories" aria-label="Jump to a tool category">
                <ul class="catalog-list">
                    @foreach($categories as $category)
                        <li><a href="#tools-{{ $category->id }}">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @forelse($categories as $category)
            <section class="catalog-section all-tools-section" id="tools-{{ $category->id }}" aria-labelledby="tools-heading-{{ $category->id }}">
                <div class="section-heading">
                    <h2 id="tools-heading-{{ $category->id }}">
                        <a href="{{ route('category.show', $category->slug) }}">{{ $category->name }} <x-ui-icon name="arrow_forward" /></a>
                    </h2>
                </div>
                @if(filled($category->description))
                    <p class="all-tools-description">{{ $category->description }}</p>
                @endif
                <ul class="tool-grid catalog-list" role="list">
                    @foreach($category->tools as $tool)
                        <li><x-tool-card :tool="$tool" /></li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="empty-state all-tools-empty">There are currently no published tools.</p>
        @endforelse
    </div>
@endsection
