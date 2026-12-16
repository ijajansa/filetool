@extends('layouts.admin')

@section('title', 'Processing jobs')
@section('section', 'Processing jobs')

@section('content')
    <header class="admin-page-heading">
        <div>
            <h1>Processing jobs</h1>
            <p>Review job status, file counts and submitted sizes.</p>
        </div>
    </header>

    <x-admin.alerts />

    <section class="admin-panel" aria-label="Processing job history">
        <form class="admin-toolbar" method="GET" action="{{ route('admin.jobs.index') }}">
            @if(request()->filled('customer_id'))
                <input type="hidden" name="customer_id" value="{{ request('customer_id') }}">
                <span>Customer #{{ request('customer_id') }}</span>
            @endif
            <label class="admin-filter">
                <span class="sr-only">Filter by job status</span>
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status => $label)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button admin-button-secondary" type="submit">Filter</button>
            @if(request()->filled('status') || request()->filled('customer_id'))
                <a class="button admin-button-quiet" href="{{ route('admin.jobs.index') }}">Reset</a>
            @endif
        </form>

        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Processing jobs">
            <table class="admin-table admin-table-list" aria-label="Processing jobs">
                <thead>
                    <tr>
                        <th scope="col">Tool</th>
                        <th scope="col">Status</th>
                        <th scope="col">Files</th>
                        <th scope="col">Total upload</th>
                        <th scope="col">Submitted ({{ config('app.timezone') }})</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <th scope="row">
                                {{ $job->tool_name }}
                            </th>
                            <td data-label="Status">
                                <span @class(['admin-status', 'is-active' => $job->status === 'SUCCESS', 'admin-job-failed' => $job->status === 'FAILURE'])>
                                    {{ $statuses[$job->status] ?? $job->status }}
                                </span>
                            </td>
                            <td data-label="Files">{{ number_format($job->input_count) }}</td>
                            <td data-label="Total upload">{{ number_format($job->input_bytes / 1024, 1) }} KiB</td>
                            <td data-label="Submitted">
                                <time datetime="{{ $job->created_at->toIso8601String() }}">{{ $job->created_at->format('d M Y, H:i') }}</time>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="admin-table-empty" colspan="5">No processing jobs found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :items="$jobs" />
    </section>
@endsection
