@props(['items'])

@if($items->total() > 0)
    <div class="admin-table-footer">
        <p>Showing {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} of {{ $items->total() }}</p>
        @if($items->hasPages())
            {{ $items->links('pagination::simple-bootstrap-5') }}
        @endif
    </div>
@endif
