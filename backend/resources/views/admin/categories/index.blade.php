@extends('layouts.admin')

@section('title', 'Categories')
@section('section', 'Categories')

@section('content')
    <header class="admin-page-heading">
        <div>
            <h1>Categories</h1>
            <p>Organize the tools customers see on fileTool.</p>
        </div>
        @can('categories.create')
            <a class="button button-primary" href="{{ route('admin.categories.create') }}"><span aria-hidden="true">+</span> Add category</a>
        @endcan
    </header>

    <x-admin.alerts />

    <section class="admin-panel" aria-label="Categories">
        <form class="admin-toolbar" method="GET" action="{{ route('admin.categories.index') }}" role="search">
            <label class="admin-search">
                <x-ui-icon name="search" />
                <span class="sr-only">Search categories</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search categories">
            </label>
            <button class="button admin-button-secondary" type="submit">Search</button>
            <a class="button admin-button-quiet" href="{{ route('admin.categories.index') }}">Reset</a>
        </form>

        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Category records">
            <table class="admin-table admin-table-list" aria-label="Category records">
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Tools</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <th scope="row">
                                <div class="admin-row-name" data-tone="{{ $category->slug }}">
                                    <x-catalog-icon :item="$category" />
                                    <div>{{ $category->name }}<small>{{ $category->slug }}</small></div>
                                </div>
                            </th>
                            <td data-label="Tools">{{ $category->tools_count }}</td>
                            <td data-label="Order">{{ $category->sort_order }}</td>
                            <td data-label="Status"><x-admin.status :active="$category->is_active" /></td>
                            <td class="admin-actions-cell">
                                <div class="admin-row-actions">
                                    @can('categories.update')
                                        <a class="admin-row-action" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="admin-row-action" type="submit">{{ $category->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    @endcan
                                    @can('categories.delete')
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this category?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="admin-row-action admin-row-danger" type="submit">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="admin-table-empty" colspan="5">No categories found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :items="$categories" />
    </section>
@endsection
