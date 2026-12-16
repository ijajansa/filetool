@props(['tool'])

<a class="tool-card" href="{{ route('tool.show', $tool->slug) }}" data-tone="{{ $tool->category->slug }}">
    <div class="card-top">
        <x-catalog-icon :item="$tool" />
        <x-ui-icon name="arrow_outward" class="card-arrow" />
    </div>
    <h3>{{ $tool->name }}</h3>
    @if(filled($tool->description))
        <p>{{ $tool->description }}</p>
    @endif
</a>
