@extends('layouts.admin')

@section('title', 'Business API key')
@section('section', 'Customers')

@section('content')
    <header class="admin-page-heading"><div><h1>Business API key</h1><p>Copy this key now. It is shown once.</p></div></header>
    <section class="admin-panel admin-editor-form">
        <label class="admin-field">{{ $customer->name }}
            <input type="text" value="{{ $key }}" readonly spellcheck="false">
        </label>
        <div class="admin-form-actions"><a class="button admin-button-secondary" href="{{ route('admin.customers.index') }}">Back to customers</a></div>
    </section>
@endsection
