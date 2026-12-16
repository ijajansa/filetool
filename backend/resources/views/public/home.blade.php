@extends('layouts.public')

@section('content')
<div class="container">
    <section class="home-hero" aria-labelledby="home-heading">
        <div class="hero-copy">
            <h1 id="home-heading">{{ $website['home_heading'] }}@if($website['home_accent'])<br><span>{{ $website['home_accent'] }}</span>@endif</h1>
            <p>{{ $website['home_intro'] }}</p>
            @if($website['show_search'])<x-tool-search />@endif
        </div>
        <div class="hero-art" aria-hidden="true">
            <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900" fetchpriority="high">
        </div>
    </section>

    @if($website['show_featured'])
    <section class="catalog-section" id="featured" aria-labelledby="featured-heading">
        <div class="section-heading">
            <h2 id="featured-heading">Popular tools</h2>
            <a class="section-link" href="{{ route('tools.index') }}">View all tools <x-ui-icon name="arrow_forward" /></a>
        </div>
        @if($featuredTools->isNotEmpty())
            <ul class="tool-grid catalog-list" role="list">
                @foreach($featuredTools as $tool)
                    <li><x-tool-card :tool="$tool" /></li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">No featured tools available right now.</p>
        @endif
    </section>

    @endif

    @if($website['show_categories'])
    <section class="catalog-section" id="categories" aria-labelledby="categories-heading">
        <div class="section-heading">
            <h2 id="categories-heading">Browse by category</h2>
        </div>
        @if($categories->isNotEmpty())
            <ul class="category-grid catalog-list" role="list">
                @foreach($categories as $category)
                    <li>
                        <a class="category-card" href="{{ route('category.show', $category->slug) }}" data-tone="{{ $category->slug }}">
                            <x-catalog-icon :item="$category" />
                            <div>
                                <h3>{{ $category->name }}</h3>
                                <p>{{ $category->tools_count }} {{ Str::plural('tool', $category->tools_count) }}</p>
                            </div>
                            <x-ui-icon name="arrow_forward" class="card-arrow" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">No categories available right now.</p>
        @endif
    </section>
    @endif
    <x-campaigns :campaigns="$campaigns" />
</div>
@endsection
