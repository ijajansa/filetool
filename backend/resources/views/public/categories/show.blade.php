@extends('layouts.public')

@section('content')
<div class="container catalog-page">
    <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />
    <header class="page-banner" data-tone="{{ $category->slug }}">
        <x-catalog-icon :item="$category" />
        <h1>{{ $category->name }}</h1>
        <p>{{ $description }}</p>
    </header>

    <section class="catalog-section" aria-labelledby="category-tools-heading">
        <div class="section-heading">
            <h2 id="category-tools-heading">Available tools</h2>
            <span class="section-meta">{{ $tools->count() }} {{ Str::plural('tool', $tools->count()) }}</span>
        </div>
        @if($tools->isNotEmpty())
            <ul class="tool-grid catalog-list" role="list">
                @foreach($tools as $tool)
                    <li><x-tool-card :tool="$tool" /></li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">There are currently no active tools in this category.</p>
        @endif
    </section>
</div>
@endsection
