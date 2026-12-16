@props(['active'])

<span {{ $attributes->class(['admin-status', 'is-active' => $active]) }}>
    {{ $active ? 'Active' : 'Inactive' }}
</span>
