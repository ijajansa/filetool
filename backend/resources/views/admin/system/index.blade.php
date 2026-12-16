@extends('layouts.admin')
@section('title', 'System controls')
@section('section', 'System controls')

@section('content')
    <header class="admin-page-heading">
        <div><h1>System controls</h1><p>Manage platform-wide access, processing and file retention.</p></div>
        <a class="button admin-button-secondary" href="{{ route('admin.people.index') }}">Staff access</a>
    </header>
    <x-admin.alerts />

    <div class="admin-overview-grid">
        <section class="admin-panel admin-editor-form" aria-labelledby="controls-heading">
            <h2 id="controls-heading">Platform settings</h2>
            <form method="POST" action="{{ route('admin.system.update') }}">
                @csrf @method('PATCH')
                <div class="admin-form-grid admin-management-grid">
                    @foreach($switches + ['ads_enabled' => 'Advertisements'] as $key => $label)
                        <label class="admin-check">
                            <input type="hidden" name="{{ $key }}" value="0">
                            <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $key === 'ads_enabled' ? $adsEnabled : $settings[$key]))>
                            {{ $label }}
                        </label>
                    @endforeach
                    <label class="admin-field">Global upload limit per file (MB)
                        <input name="max_upload_mb" type="number" min="1" max="50" value="{{ old('max_upload_mb', $settings['max_upload_mb']) }}" required>
                    </label>
                    <label class="admin-field">Maximum active jobs
                        <input name="max_active_jobs" type="number" min="1" max="10000" placeholder="No platform cap" value="{{ old('max_active_jobs', $settings['max_active_jobs']) }}">
                        <small>Queued and running jobs count toward this limit.</small>
                    </label>
                    <label class="admin-field">File retention (hours)
                        <input name="retention_hours" type="number" min="1" max="720" value="{{ old('retention_hours', $settings['retention_hours']) }}" required>
                    </label>
                </div>
                <div class="admin-form-actions"><button class="button button-primary">Save system controls</button></div>
            </form>
        </section>

        <section class="admin-panel" aria-labelledby="service-heading">
            <header class="admin-panel-heading"><h2 id="service-heading">Processing service</h2></header>
            <dl class="admin-health-list">
                <div><dt>API</dt><dd>{{ ($health['success'] ?? false) ? 'Online' : 'Unavailable' }}</dd></div>
                <div><dt>Workers responding</dt><dd>{{ $health['responding_workers'] ?? 'Unavailable' }}</dd></div>
                <div><dt>Queue consumption</dt><dd>{{ isset($health['workers_paused']) ? ($health['workers_paused'] ? 'Paused' : 'Enabled') : 'Unavailable' }}</dd></div>
                <div><dt>Queued messages</dt><dd>{{ $health['queued_messages'] ?? 'Unavailable' }}</dd></div>
                <div><dt>Active jobs</dt><dd>{{ number_format($activeJobs) }}</dd></div>
                <div><dt>CPU usage</dt><dd>{{ isset($health['cpu_percent']) ? $health['cpu_percent'].'%' : 'Unavailable' }}</dd></div>
                <div><dt>RAM usage</dt><dd>{{ isset($health['ram']) ? number_format($health['ram']['used_bytes'] / 1073741824, 2).' / '.number_format($health['ram']['total_bytes'] / 1073741824, 2).' GiB' : 'Unavailable' }}</dd></div>
                <div><dt>Disk usage</dt><dd>{{ isset($health['disk']) ? number_format($health['disk']['used_bytes'] / 1073741824, 2).' / '.number_format($health['disk']['total_bytes'] / 1073741824, 2).' GiB' : 'Unavailable' }}</dd></div>
                <div><dt>Processing files</dt><dd>{{ isset($health['storage_bytes']) ? number_format($health['storage_bytes'] / 1048576, 2).' MiB' : 'Unavailable' }}</dd></div>
            </dl>
            <form method="POST" class="admin-toolbar" action="{{ route('admin.system.workers') }}">
                @csrf
                <button class="button admin-button-secondary" name="paused" value="1">Pause workers</button>
                <button class="button admin-button-secondary" name="paused" value="0">Resume workers</button>
            </form>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="system-tools-heading">
        <header class="admin-panel-heading"><h2 id="system-tools-heading">Individual tools</h2></header>
        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead><tr><th scope="col">Tool</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>@foreach($tools as $tool)
                    <tr>
                        <th scope="row">{{ $tool->name }}</th>
                        <td>{{ $tool->category?->name ?? '—' }}</td>
                        <td><x-admin.status :active="$tool->is_active" /></td>
                        <td><form method="POST" action="{{ route('admin.tools.toggle', $tool) }}">@csrf @method('PATCH')
                            <button class="admin-row-action">{{ $tool->is_active ? 'Disable' : 'Enable' }}</button>
                        </form></td>
                    </tr>
                @endforeach</tbody>
            </table>
        </div>
    </section>
@endsection
