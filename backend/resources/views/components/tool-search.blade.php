@props(['value' => ''])

<form class="tool-search" action="{{ route('search') }}" method="GET" role="search">
    <x-ui-icon name="search" />
    <label class="sr-only" for="tool-search-query">Search tools</label>
    <input type="search" id="tool-search-query" name="q" value="{{ $value }}"
           placeholder="Search for a tool" minlength="2" maxlength="100" required>
    <button class="button button-primary" type="submit">Search</button>
</form>
