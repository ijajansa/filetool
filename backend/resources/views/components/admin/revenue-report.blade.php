@props(['report'])

<section class="admin-panel admin-management-grid" aria-label="Revenue by channel and currency">
    <header class="admin-panel-heading"><h2>Revenue overview</h2></header>
    <div class="admin-table-scroll">
        <table class="admin-table admin-table-list" aria-label="Revenue overview">
            <thead><tr><th scope="col">Channel</th><th scope="col">Currency</th><th scope="col">Estimated revenue</th><th scope="col">Confirmed earnings</th><th scope="col">Payments received</th></tr></thead>
            <tbody>
            @forelse($report as $row)
                <tr>
                    <th scope="row">{{ $row['channel'] === 'api' ? 'Business API' : ucfirst($row['channel']) }}</th>
                    <td data-label="Currency">{{ $row['currency'] }}</td>
                    <td data-label="Estimated">{{ number_format($row['estimated'] / 100, 2) }}</td>
                    <td data-label="Confirmed">{{ number_format($row['confirmed'] / 100, 2) }}</td>
                    <td data-label="Payments received">{{ number_format($row['received'] / 100, 2) }}</td>
                </tr>
            @empty
                <tr><td class="admin-table-empty" colspan="5">No revenue recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
