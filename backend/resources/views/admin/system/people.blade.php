@extends('layouts.admin')
@section('title', 'Staff access')
@section('section', 'System controls')

@section('content')
    <header class="admin-page-heading"><div><h1>Staff access</h1><p>Assign roles to existing accounts and grant management permissions to Admins.</p></div></header>
    <x-admin.alerts />
    <section class="admin-panel">
        <div class="admin-table-scroll">
            <table class="admin-table" aria-label="Staff permissions">
                <thead><tr><th scope="col">Account</th><th scope="col">Access</th></tr></thead>
                <tbody>
                @forelse($users as $staff)
                    <tr>
                        <th scope="row">{{ $staff->name }}<small>{{ $staff->email }}</small></th>
                        <td>
                            @if($staff->hasRole('Super Admin'))
                                Super Admin
                            @else
                                <form method="POST" class="admin-toolbar" action="{{ route('admin.people.update', $staff) }}">
                                    @csrf @method('PATCH')
                                    <label class="admin-filter"><span class="sr-only">Role</span>
                                        <select name="role">
                                            @if($staff->hasRole('Staff'))<option value="Staff" selected>Staff (legacy)</option>@endif
                                            @foreach($roles as $role)<option value="{{ $role }}" @selected($staff->hasRole($role))>{{ $role }}</option>@endforeach
                                        </select>
                                    </label>
                                    <details>
                                        <summary>Admin permissions</summary>
                                        <div class="admin-toolbar">
                                            @foreach($manageablePermissions as $permission)
                                                <label class="admin-check">
                                                    <input type="checkbox" name="permission_overrides[]" value="{{ $permission }}" @checked($staff->hasDirectPermission($permission))>
                                                    {{ ucfirst(str_replace(['.', '_'], ' ', $permission)) }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </details>
                                    <button class="button admin-button-secondary">Save access</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="admin-table-empty">No other accounts available.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :items="$users" />
    </section>
@endsection
