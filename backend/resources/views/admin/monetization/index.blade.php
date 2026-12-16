@extends('layouts.admin')

@section('title', 'Monetization')
@section('section', 'Monetization')

@section('content')
    <header class="admin-page-heading"><div><h1>Monetization</h1><p>Manage public placements, partner campaigns and business API billing.</p></div></header>
    <x-admin.alerts />

    @can('revenue.view')<x-admin.revenue-report :report="$report" />@endcan

    @can('advertisements.manage')
        <section class="admin-panel admin-editor-form admin-management-grid">
            @role('Super Admin')
            <form method="POST" action="{{ route('admin.monetization.ads') }}" class="admin-toolbar">
                @csrf
                <input type="hidden" name="enabled" value="0">
                <label class="admin-check"><input type="checkbox" name="enabled" value="1" @checked($adEnabled)> Enable advertisements</label>
                <button class="button admin-button-secondary">Save</button>
            </form>
            @endrole
            <form method="POST" action="{{ route('admin.monetization.partners') }}" class="admin-toolbar">
                @csrf
                <label class="admin-search"><span class="sr-only">Affiliate partner name</span><input name="name" placeholder="Affiliate partner name" required></label>
                <button class="button admin-button-secondary">Add affiliate partner</button>
            </form>
            @if($partners->isNotEmpty())<p class="admin-overview-note">Affiliate partners: {{ $partners->pluck('name')->join(', ') }}</p>@endif
        </section>

        <section class="admin-panel admin-editor-form admin-management-grid">
            <h2>Placements and campaigns</h2>
            <div class="admin-form-grid admin-management-grid">
                @foreach(collect([null])->concat($campaigns) as $campaign)
                    <form method="POST" action="{{ route('admin.monetization.campaigns') }}" class="admin-panel admin-editor-form admin-record">
                        @csrf
                        @if($campaign)<input type="hidden" name="campaign_id" value="{{ $campaign->id }}">@endif
                        <fieldset class="admin-form-section">
                            <legend>{{ $campaign?->name ?? 'Add campaign' }}</legend>
                            <div class="admin-seo-fields">
                                <label class="admin-field">Name<input name="name" value="{{ $campaign?->name }}" required></label>
                                @if($campaign)
                                    <input type="hidden" name="channel" value="{{ $campaign->channel }}">
                                    <p>{{ ucfirst($campaign->channel) }} @if($campaign->channel === 'affiliate') · {{ $campaign->clicks }} referral clicks @endif</p>
                                @else
                                    <label class="admin-field">Channel<select name="channel"><option value="advertising">Advertisement</option><option value="affiliate">Affiliate</option><option value="sponsorship">Sponsorship</option></select></label>
                                @endif
                                <label class="admin-field">Placement<select name="placement"><option value="home" @selected($campaign?->placement === 'home')>Homepage</option><option value="tool" @selected($campaign?->placement === 'tool')>PDF tool pages</option></select></label>
                                @if(!$campaign || $campaign->channel === 'affiliate')
                                    <label class="admin-field">Affiliate partner<select name="affiliate_partner_id"><option value="">Select partner</option>@foreach($partners as $partner)<option value="{{ $partner->id }}" @selected($campaign?->affiliate_partner_id == $partner->id)>{{ $partner->name }}</option>@endforeach</select></label>
                                @endif
                                @if(!$campaign || $campaign->channel !== 'advertising')
                                    <label class="admin-field">Destination URL<input name="target_url" type="url" value="{{ $campaign?->target_url }}" placeholder="https://"></label>
                                    <label class="admin-field">Image URL<input name="image_url" type="url" value="{{ $campaign?->image_url }}" placeholder="https://"></label>
                                @endif
                                @if(!$campaign || $campaign->channel === 'advertising')
                                    <label class="admin-field">AdSense publisher ID<input name="adsense_client" value="{{ $campaign?->adsense_client }}" placeholder="ca-pub-1234567890123456"></label>
                                    <label class="admin-field">AdSense slot ID<input name="adsense_slot" value="{{ $campaign?->adsense_slot }}" inputmode="numeric"></label>
                                    <label class="admin-field">Other ad network markup<textarea name="ad_markup" rows="3">{{ $campaign?->ad_markup }}</textarea><small>Other network markup runs in a sandboxed frame.</small></label>
                                @endif
                                <label class="admin-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($campaign?->is_active)> Active</label>
                                <button class="button button-primary">Save campaign</button>
                            </div>
                        </fieldset>
                    </form>
                @endforeach
            </div>
        </section>
    @endcan

    @can('billing.manage')
        <section class="admin-panel admin-editor-form admin-management-grid">
            <h2>Business API plans</h2>
            <div class="admin-form-grid admin-management-grid">
                @foreach(collect([null])->concat($plans) as $plan)
                    <form method="POST" action="{{ route('admin.monetization.plans') }}" class="admin-panel admin-editor-form">
                        @csrf
                        @if($plan)<input type="hidden" name="plan_id" value="{{ $plan->id }}">@endif
                        <fieldset class="admin-form-section">
                            <legend>{{ $plan?->name ?? 'Add API plan' }}</legend>
                            <div class="admin-seo-fields">
                                <label class="admin-field">Plan name<input name="name" value="{{ $plan?->name }}" required></label>
                                <label class="admin-field">Monthly job quota<input name="monthly_quota" type="number" min="1" max="10000000" value="{{ $plan?->monthly_quota }}" required></label>
                                <label class="admin-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($plan?->is_active ?? true)> Active</label>
                                <button class="button button-primary">Save plan</button>
                            </div>
                        </fieldset>
                    </form>
                @endforeach
            </div>
        </section>

        <div class="admin-form-grid admin-management-grid">
            <form class="admin-panel admin-editor-form" method="POST" action="{{ route('admin.monetization.invoices') }}">
                @csrf
                <fieldset class="admin-form-section"><legend>Record API invoice</legend>
                    <div class="admin-seo-fields">
                        <label class="admin-field">Customer<select name="user_id" required><option value="">Select customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select></label>
                        <label class="admin-field">Invoice reference<input name="reference" required></label>
                        <x-admin.money-fields />
                        <label class="admin-field">Invoice status<select name="state"><option value="draft">Draft</option><option value="issued">Issued</option></select></label>
                        <button class="button button-primary">Save invoice</button>
                    </div>
                </fieldset>
            </form>

            <form class="admin-panel admin-editor-form" method="POST" action="{{ route('admin.monetization.payments') }}">
                @csrf
                <fieldset class="admin-form-section"><legend>Record payment received</legend>
                    <div class="admin-seo-fields">
                        <label class="admin-field">Issued invoice<select name="api_invoice_id" required><option value="">Select invoice</option>@foreach($invoices->where('state', 'issued') as $invoice)<option value="{{ $invoice->id }}">{{ $invoice->reference }} ({{ $invoice->currency }})</option>@endforeach</select></label>
                        <label class="admin-field">Payment reference<input name="reference" required></label>
                        <label class="admin-field">Amount in invoice currency<input name="amount" type="number" min="0.01" step="0.01" required></label>
                        <button class="button button-primary">Record payment</button>
                    </div>
                </fieldset>
            </form>
        </div>

        <section class="admin-panel admin-management-grid">
            <header class="admin-panel-heading"><h2>Recent invoices and payments</h2></header>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead><tr><th scope="col">Invoice</th><th scope="col">Amount</th><th scope="col">Recorded payments</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            <th scope="row">{{ $invoice->reference }}</th>
                            <td>{{ $invoice->currency }} {{ number_format($invoice->amount_minor / 100, 2) }}</td>
                            <td>
                                @forelse($payments->where('api_invoice_id', $invoice->id) as $payment)
                                    <p>{{ $payment->reference }} · {{ number_format($payment->amount_minor / 100, 2) }}</p>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>
                                {{ ucfirst($invoice->state) }}
                                @if($invoice->state === 'draft')
                                    <form method="POST" action="{{ route('admin.monetization.invoices.issue', $invoice->id) }}">
                                        @csrf @method('PATCH')<button class="admin-row-action">Issue invoice</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="admin-table-empty" colspan="4">No invoices recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-panel admin-editor-form admin-management-grid">
            <form method="POST" action="{{ route('admin.monetization.revenue') }}">
                @csrf
                <fieldset class="admin-form-section"><legend>Record campaign revenue</legend>
                    <div class="admin-form-grid">
                        <label class="admin-field">Channel<select name="channel"><option value="advertising">Advertising</option><option value="affiliate">Affiliate commission</option><option value="sponsorship">Sponsorship</option></select></label>
                        <label class="admin-field">Campaign<select name="campaign_id"><option value="">General entry</option>@foreach($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }} ({{ $campaign->channel }})</option>@endforeach</select></label>
                        <label class="admin-field">Description<input name="description" required></label>
                        <label class="admin-field">Stage<select name="state"><option value="estimated">Estimated</option><option value="confirmed">Confirmed</option><option value="received">Payment received</option></select></label>
                        <x-admin.money-fields />
                    </div>
                </fieldset>
                <div class="admin-form-actions"><button class="button button-primary">Record revenue</button></div>
            </form>
            @if($entries->isNotEmpty())
                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead><tr><th scope="col">Description</th><th scope="col">Stage</th><th scope="col">Amount</th></tr></thead>
                        <tbody>@foreach($entries as $entry)<tr><td>{{ $entry->description }}</td><td>{{ ucfirst($entry->state) }}</td><td>{{ $entry->currency }} {{ number_format($entry->amount_minor / 100, 2) }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            @endif
        </section>
    @endcan
@endsection
