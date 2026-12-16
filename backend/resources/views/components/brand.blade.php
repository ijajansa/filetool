@props(['website' => null])
@php($website ??= \App\Services\WebsiteSettings::current())

<span {{ $attributes->class(['brand-lockup']) }}>
    <img src="{{ \App\Services\WebsiteSettings::assetUrl('logo', $website) }}" alt="" width="36" height="36">
    @if($website['name'] === 'fileTool')
        <span>file<span class="brand-accent">Tool</span></span>
    @else
        <span>{{ $website['name'] }}</span>
    @endif
</span>
