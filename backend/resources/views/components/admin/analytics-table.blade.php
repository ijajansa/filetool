@props(['title', 'label', 'headers', 'rows'])

<section {{ $attributes->class(['admin-panel', 'analytics-panel', 'analytics-breakdown']) }} aria-label="{{ $title }}">
    <header class="admin-panel-heading"><h2>{{ $title }}</h2></header>
    <div class="admin-table-scroll">
        <table class="admin-table analytics-breakdown-table">
            <thead><tr><th scope="col">{{ $label }}</th>@foreach($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>
            <tbody>
                @php($maximum = max(1, $rows->max(fn ($row) => $row[1]) ?? 0))
                @forelse($rows as $row)
                    <tr>
                        <th scope="row">{{ $row[0] }}</th>
                        <td>
                            <span class="analytics-bar-value">
                                <span class="analytics-bar" style="--share: {{ round($row[1] * 100 / $maximum, 2) }}%" aria-hidden="true"></span>
                                {{ number_format($row[1]) }}
                            </span>
                        </td>
                        @foreach(array_slice($row, 2) as $value)<td>{{ number_format($value) }}</td>@endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headers) + 1 }}" class="admin-table-empty">No data for this selection.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
