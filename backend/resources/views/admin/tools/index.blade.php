@extends('layouts.admin')

@section('title', 'Tools')
@section('section', 'Tools')

@section('content')
    <header class="admin-page-heading">
        <div>
            <h1>Tools</h1>
            <p>Manage document, PDF, image, and code tools in the public catalog.</p>
        </div>
        @can('tools.create')
            <a class="button button-primary" href="{{ route('admin.tools.create') }}"><span aria-hidden="true">+</span> Add tool</a>
        @endcan
    </header>

    <x-admin.alerts />

    <section class="admin-panel" aria-label="Tools">
        <form class="admin-toolbar" method="GET" action="{{ route('admin.tools.index') }}" role="search">
            <label class="admin-search">
                <x-ui-icon name="search" />
                <span class="sr-only">Search tools</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search tools">
            </label>
            <label class="admin-filter">
                <span class="sr-only">Filter by category</span>
                <select name="category_id">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button admin-button-secondary" type="submit">Search</button>
            <a class="button admin-button-quiet" href="{{ route('admin.tools.index') }}">Reset</a>
        </form>

        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Tool records">
            <table class="admin-table admin-table-list admin-tool-table" aria-label="Tool records">
                <thead>
                    <tr>
                        <th scope="col">Tool</th>
                        <th scope="col">Category</th>
                        <th scope="col">Processing</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tools as $tool)
                        <tr>
                            <th scope="row">
                                <div class="admin-row-name" data-tone="{{ $tool->category?->slug }}">
                                    <x-catalog-icon :item="$tool" />
                                    <div>{{ $tool->name }}<small>{{ $tool->slug }}</small></div>
                                </div>
                            </th>
                            <td data-label="Category">{{ $tool->category?->name ?? '—' }}</td>
                            <td data-label="Processing">{{ $tool->processing_type ? ucfirst($tool->processing_type) : '—' }}
                                @if($tool->python_task)
                                    <small><code>{{ $tool->python_task }}</code></small>
                                @endif
                            </td>
                            <td data-label="Order">{{ $tool->sort_order }}</td>
                            <td data-label="Status">
                                <div class="admin-status-group">
                                    <x-admin.status :active="$tool->is_active" />
                                    @if($tool->maintenance_mode)<span class="admin-tag">Maintenance</span>@endif
                                    @if($tool->is_featured)<span class="admin-tag">Featured</span>@endif
                                </div>
                            </td>
                            <td class="admin-actions-cell">
                                <div class="admin-row-actions">
                                    @can('tools.update')
                                        <a class="admin-row-action" href="{{ route('admin.tools.edit', $tool) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.tools.toggle', $tool) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="admin-row-action" type="submit">{{ $tool->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.tools.featured', $tool) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="admin-row-action" type="submit">{{ $tool->is_featured ? 'Unfeature' : 'Feature' }}</button>
                                        </form>
                                    @endcan
                                    @can('tools.delete')
                                        <form method="POST" action="{{ route('admin.tools.destroy', $tool) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this tool?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="admin-row-action admin-row-danger" type="submit">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="admin-table-empty" colspan="6">No tools found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :items="$tools" />
    </section>
@endsection
