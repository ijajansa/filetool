@extends('layouts.admin')

@section('title', 'Customers and access')
@section('section', 'Customers')

@section('content')
    <header class="admin-page-heading"><div><h1>Customers and access</h1><p>Manage customer accounts, API plans and blocked IP addresses.</p></div></header>
    <x-admin.alerts />
    <section class="admin-panel" aria-labelledby="customers-heading">
        <header class="admin-panel-heading"><h2 id="customers-heading">Customer directory</h2></header>
        <form class="admin-toolbar" method="GET" action="{{ route('admin.customers.index') }}">
            <label class="admin-search"><span class="sr-only">Find customers</span><input name="q" type="search" value="{{ request('q') }}" placeholder="Name or email"></label>
            <button class="button admin-button-secondary">Search</button>
        </form>
        <div class="admin-table-scroll">
            <table class="admin-table admin-table-list">
                <thead><tr><th scope="col">Customer</th><th scope="col">Usage</th><th scope="col">Account and API access</th></tr></thead>
                <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <th scope="row">{{ $customer->name }}<small>{{ $customer->email }}</small></th>
                        <td data-label="Usage">
                            {{ $usage[$customer->id] ?? 0 }} jobs
                            <small>{{ $apiUsage[$customer->id] ?? 0 }} API jobs this month</small>
                            @can('jobs.view')<a class="admin-row-action" href="{{ route('admin.jobs.index', ['customer_id' => $customer->id]) }}">View jobs</a>@endcan
                        </td>
                        <td class="admin-actions-cell">
                            @can('users.update')
                                <form class="admin-row-actions" method="POST" action="{{ route('admin.customers.access', $customer) }}">
                                    @csrf @method('PATCH')
                                    <label class="admin-filter"><span class="sr-only">Account status</span>
                                        <select name="blocked">
                                            <option value="0" @selected(!$customer->blocked_at)>Active</option>
                                            <option value="1" @selected($customer->blocked_at)>Blocked</option>
                                        </select>
                                    </label>
                                    <label class="admin-filter"><span class="sr-only">API plan</span>
                                        <select name="api_plan_id">
                                            <option value="">No API plan</option>
                                            @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($customer->api_plan_id == $plan->id)>{{ $plan->name }}</option>@endforeach
                                        </select>
                                    </label>
                                    <button class="button admin-button-secondary">Save access</button>
                                </form>
                                <div class="admin-row-actions">
                                    @if($customer->api_plan_id && !$customer->blocked_at)
                                        <form method="POST" action="{{ route('admin.customers.key', $customer) }}">@csrf<button class="admin-row-action">Generate API key</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.customers.revoke', $customer) }}" onsubmit="return confirm('Revoke all business API keys for this customer?')">
                                        @csrf @method('DELETE')<button class="admin-row-action admin-row-danger">Revoke API keys</button>
                                    </form>
                                </div>
                                @foreach($keys[$customer->id] ?? [] as $token)
                                    <form class="admin-row-actions" method="POST" action="{{ route('admin.customers.revoke-key', [$customer, $token->id]) }}">
                                        @csrf @method('DELETE')
                                        <small>Key #{{ $token->id }} · Issued {{ $token->created_at }}</small>
                                        <button class="admin-row-action admin-row-danger">Revoke key</button>
                                    </form>
                                @endforeach
                            @else
                                {{ $customer->blocked_at ? 'Blocked' : 'Active' }}
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td class="admin-table-empty" colspan="3">No customers found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :items="$customers" />
    </section>

    <div class="admin-overview-grid admin-management-grid">
        @can('users.create')
            <section class="admin-panel admin-editor-form">
                <form method="POST" action="{{ route('admin.customers.store') }}">
                    @csrf
                    <fieldset class="admin-form-section"><legend>Add customer</legend>
                        <div class="admin-form-grid">
                            <label class="admin-field">Name<input name="name" value="{{ old('name') }}" required></label>
                            <label class="admin-field">Email<input type="email" name="email" value="{{ old('email') }}" required></label>
                            <label class="admin-field admin-field-wide">Initial password<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
                        </div>
                    </fieldset>
                    <div class="admin-form-actions"><button class="button button-primary">Create account</button></div>
                </form>
            </section>
        @endcan

        @can('users.update')
            <section class="admin-panel admin-editor-form">
                <form method="POST" action="{{ route('admin.customers.address-block') }}">
                    @csrf
                    <fieldset class="admin-form-section"><legend>IP blocks</legend><label class="admin-field">IP address<input name="address" required></label></fieldset>
                    <div class="admin-form-actions"><button class="button admin-button-secondary">Block address</button></div>
                </form>
                @foreach($addresses as $address)
                    <form class="admin-row-actions" method="POST" action="{{ route('admin.customers.address-unblock', $address->address_key) }}">
                        @csrf @method('DELETE') <span>{{ $address->address }}</span><button class="admin-row-action">Unblock</button>
                    </form>
                @endforeach
            </section>
        @endcan
    </div>
    @can('reports.view')
        <section class="admin-panel" aria-label="Administrative audit">
            <header class="admin-panel-heading"><h2>Recent access and billing changes</h2></header>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead><tr><th scope="col">Event</th><th scope="col">Actor ID</th><th scope="col">Record</th><th scope="col">Time (UTC)</th></tr></thead>
                    <tbody>
                        @forelse($audits as $entry)
                            <tr><th scope="row">{{ $entry->event }}</th><td>{{ $entry->actor_id }}</td><td>{{ $entry->subject }}</td><td>{{ $entry->created_at }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="admin-table-empty">No changes logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endcan
@endsection
