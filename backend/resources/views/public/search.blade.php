@extends('layouts.public')

@section('content')
<div class="container catalog-page">
    <a class="back-link" href="{{ route('home') }}"><x-ui-icon name="arrow_back" /> Home</a>
    <header class="page-banner search-banner">
        <h1>Search tools</h1>
        <x-tool-search :value="$search" />
    </header>

    <section class="catalog-section" aria-labelledby="search-results-heading">
        <div class="section-heading">
            <h2 id="search-results-heading">Results for “{{ $search }}”</h2>
            <span class="section-meta">{{ $tools->total() }} {{ Str::plural('result', $tools->total()) }}</span>
        </div>
        @if($tools->isNotEmpty())
            <ul class="tool-grid catalog-list" role="list">
                @foreach($tools as $tool)
                    <li><x-tool-card :tool="$tool" /></li>
                @endforeach
            </ul>
            @if($tools->hasPages())
                <div class="pagination">{{ $tools->links('pagination::simple-bootstrap-5') }}</div>
            @endif
        @else
            <p class="empty-state">No tools match your search. Try a different keyword.</p>
        @endif
    </section>
</div>
@endsection
