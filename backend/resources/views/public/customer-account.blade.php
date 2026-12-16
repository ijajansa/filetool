@extends('layouts.public')

@section('content')
<div class="container workspace-page account-page">
    <header class="workspace-heading">
        <h1>Your account</h1>
        <p>{{ $customer->email }}</p>
    </header>

    @if(session('success'))<p class="account-notice" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())
        <ul class="file-error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif

    <section class="upload-card" aria-labelledby="profile-heading">
        <h2 id="profile-heading">Account settings</h2>
        <form class="login-form account-fields" method="POST" action="{{ route('customer.account.update') }}">
            @csrf @method('PATCH')
            <label>Name <input name="name" value="{{ old('name', $customer->name) }}" autocomplete="name" required></label>
            <label>Email <input name="email" type="email" value="{{ old('email', $customer->email) }}" autocomplete="username" required></label>
            <label>New password (optional) <input name="password" type="password" autocomplete="new-password" minlength="12"></label>
            <label>Confirm new password <input name="password_confirmation" type="password" autocomplete="new-password"></label>
            <label>Current password <input name="current_password" type="password" autocomplete="current-password" required></label>
            <button type="submit" class="button button-primary">Save account settings</button>
        </form>
    </section>

    <section class="upload-card" aria-labelledby="history-heading">
        <h2 id="history-heading">Processing history</h2>
        <form class="account-actions" method="POST" action="{{ route('customer.account.preferences') }}">
            @csrf @method('PATCH')
            <input type="hidden" name="keep_processing_history" value="0">
            <label><input name="keep_processing_history" value="1" type="checkbox" @checked($customer->keep_processing_history)> Keep new jobs in my history</label>
            <button type="submit" class="button account-outline">Save preference</button>
        </form>
        @if($history && $history->isNotEmpty())
            <div class="account-table-scroll">
                <table class="account-table">
                    <thead><tr><th scope="col">Tool</th><th scope="col">Status</th><th scope="col">Submitted (UTC)</th><th scope="col">Result</th></tr></thead>
                    <tbody>
                    @foreach($history as $job)
                        <tr>
                            <th scope="row">{{ $job->tool_name }}</th>
                            <td>{{ \App\Models\ProcessingJob::LABELS[$job->status] ?? $job->status }}</td>
                            <td>{{ $job->created_at->format('d M Y, H:i') }}</td>
                            <td>@isset($downloadLinks[$job->id])<a class="back-link" href="{{ $downloadLinks[$job->id] }}">Download</a>@else — @endisset</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($history->hasPages())<div class="pagination">{{ $history->links('pagination::simple-bootstrap-5') }}</div>@endif
        @elseif($history)
            <p>No jobs have been saved to your history.</p>
        @else
            <p>Enable history to see new jobs here.</p>
        @endif
    </section>

    <section class="upload-card" aria-labelledby="sessions-heading">
        <h2 id="sessions-heading">Active sessions</h2>
        @if($sessions === null)
            <p>Session management requires database-backed sessions.</p>
        @else
            <ul class="account-list">
                @forelse($sessions as $session)
                    <li>
                        <div>{{ implode(' · ', \App\Services\PrivacyAnalytics::device($session->user_agent)) }}
                            <small>{{ $session->id === $currentSession ? 'Current session' : 'Last active '.\Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</small>
                        </div>
                        @if($session->id !== $currentSession)
                            <form method="POST" action="{{ route('customer.account.session.revoke', $session->id) }}">
                                @csrf @method('DELETE')
                                <button class="button account-outline" type="submit">Sign out device</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li>No active sessions found.</li>
                @endforelse
            </ul>
        @endif
    </section>

    <section class="upload-card" aria-labelledby="api-heading">
        <h2 id="api-heading">Personal API access</h2>
        @if($plan?->is_active && $controls['api_enabled'])
            <p>{{ $plan->name }} · {{ number_format($apiJobs) }} / {{ number_format($plan->monthly_quota) }} jobs this month</p>
            <form class="account-actions" method="POST" action="{{ route('customer.account.key.issue') }}">
                @csrf
                <button class="button account-outline" type="submit">Generate API key</button>
            </form>
        @else
            <p>API access requires an active business plan and enabled API access.</p>
        @endif
        @if($keys->isNotEmpty())
            <ul class="account-list">
                @foreach($keys as $key)
                    <li>
                        <div>Key #{{ $key->id }}<small>{{ $key->last_used_at ? 'Last used '.$key->last_used_at->diffForHumans() : 'Unused' }}</small></div>
                        <form method="POST" action="{{ route('customer.account.key.revoke', $key->id) }}">
                            @csrf @method('DELETE')
                            <button class="button account-outline" type="submit">Revoke key</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
