@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    <section class="admin-hero" aria-labelledby="overview-heading">
        <div>
            <h1 id="overview-heading">Dashboard overview</h1>
            <p>Welcome back, {{ auth()->user()->name }}.</p>
        </div>
        <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
    </section>

    @php
        $cards = [
            ['visitor_sessions', 'Visitor sessions', 'grid_view', 'edit-pdf'],
            ['registered_customers', 'Registered customers', 'lock_open', 'optimize-pdf'],
            ['processed_files', 'Files processed', 'description', 'secure-pdf'],
            ['active_jobs', 'Active jobs', 'rotate_right', 'organize-pdf'],
            ['failed_jobs', 'Failed jobs', 'description', 'edit-pdf'],
            ['total_categories', 'Categories', 'folder_open', 'organize-pdf'],
            ['total_tools', 'Total tools', 'description', 'convert-pdf'],
            ['active_tools', 'Active tools', 'grid_view', 'secure-pdf'],
        ];
    @endphp

    <dl class="admin-stats" aria-label="Dashboard totals">
        @foreach($cards as [$key, $label, $icon, $tone])
            <div class="admin-stat" data-tone="{{ $tone }}">
                <span class="admin-stat-icon"><x-ui-icon :name="$icon" /></span>
                <dt>{{ $label }}</dt>
                <dd>{{ number_format($stats[$key]) }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="admin-overview-grid">
        <section class="admin-panel" aria-labelledby="popular-tools-heading">
            <header class="admin-panel-heading">
                <h2 id="popular-tools-heading">Most-used tools</h2>
                @can('jobs.view')
                    <a class="section-link" href="{{ route('admin.jobs.index') }}">Processing jobs <x-ui-icon name="arrow_forward" /></a>
                @endcan
            </header>
            @if($popularTools->isEmpty())
                <p class="admin-overview-note">Usage will appear as files are submitted through fileTool.</p>
            @else
                <div class="admin-table-scroll">
                    <table class="admin-table" aria-labelledby="popular-tools-heading">
                        <thead><tr><th scope="col">Tool</th><th scope="col">Submitted jobs</th></tr></thead>
                        <tbody>
                            @foreach($popularTools as $item)
                                <tr>
                                    <th scope="row">{{ $item->tool_name }}</th>
                                    <td>{{ number_format($item->submissions) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="admin-panel" aria-labelledby="service-health-heading">
            <header class="admin-panel-heading">
                <h2 id="service-health-heading">System health</h2>
            </header>
            <dl class="admin-health-list">
                <div><dt>Database</dt><dd><span class="admin-status is-active">Connected</span></dd></div>
                <div>
                    <dt>Processing API</dt>
                    <dd>
                        <span @class(['admin-status', 'is-active' => $processingOnline, 'admin-job-failed' => ! $processingOnline])>
                            {{ $processingOnline ? 'Online' : 'Unavailable' }}
                        </span>
                    </dd>
                </div>
                <div><dt>Worker replies</dt><dd>{{ $operations['responding_workers'] ?? 'Unavailable' }}</dd></div>
                <div><dt>Messages in queue</dt><dd>{{ $operations['queued_messages'] ?? 'Unavailable' }}</dd></div>
                <div><dt>Processing storage</dt><dd>{{ isset($operations['storage_bytes']) ? number_format($operations['storage_bytes'] / 1048576, 2).' MiB' : 'Unavailable' }}</dd></div>
                <div><dt>Malware scanner</dt><dd>{{ filled(config('services.filetool_python.malware_scanner')) ? 'Configured' : 'Awaiting configuration' }}</dd></div>
                <div><dt>Admin connection</dt><dd>{{ $secureRequest ? 'HTTPS' : 'HTTP' }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="recent-tools-heading">
        <header class="admin-panel-heading">
            <h2 id="recent-tools-heading">Recently added tools</h2>
            @can('tools.view')
                <a class="section-link" href="{{ route('admin.tools.index') }}">View all tools <x-ui-icon name="arrow_forward" /></a>
            @endcan
        </header>
        <div class="admin-table-scroll">
            <table class="admin-table" aria-labelledby="recent-tools-heading">
                <thead>
                    <tr>
                        <th scope="col">Tool</th>
                        <th scope="col">Category</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTools as $tool)
                        <tr>
                            <th scope="row">
                                <div class="admin-row-name" data-tone="{{ $tool->category?->slug }}">
                                    <x-catalog-icon :item="$tool" />
                                    {{ $tool->name }}
                                </div>
                            </th>
                            <td>{{ $tool->category?->name ?? '—' }}</td>
                            <td><x-admin.status :active="$tool->is_active" /></td>
                        </tr>
                    @empty
                        <tr><td class="admin-table-empty" colspan="3">No tools available yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @if($report !== null)
        <x-admin.revenue-report :report="$report" />
    @endif
@endsection
