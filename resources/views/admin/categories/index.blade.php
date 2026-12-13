@extends('layouts.app')

@section('title', 'Manage categories')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Categories</h1>
        <p>Categories help members find things. Each one gets an icon and a colour for its placeholder artwork.</p>
    </div>

    @include('partials.admin-nav')

    <div class="row g-4">
        <div class="col-lg-4">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="panel" novalidate>
                @csrf
                <h2 class="panel-title">Add a category</h2>
                @include('admin.categories._fields', ['category' => null])
                <button type="submit" class="btn btn-primary w-100 mt-3">Add category</button>
            </form>
        </div>
        <div class="col-lg-8">
            <div class="panel panel-flush">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Category</th><th>Items</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse($categories as $c)
                                <tr>
                                    <td>
                                        <span class="d-inline-flex align-items-center gap-2" style="--cat: {{ $c->color }}">
                                            <span class="cat-ico" style="width:36px;height:36px;font-size:1.05rem"><i class="bi {{ $c->icon }}"></i></span>
                                            <span class="fw-semibold">{{ $c->name }}</span>
                                        </span>
                                    </td>
                                    <td>{{ $c->items_count }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-ghost btn-sm"><i class="bi bi-pencil"></i><span class="visually-hidden">Edit</span></a>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline" data-confirm="Delete the “{{ $c->name }}” category?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" @disabled($c->items_count > 0) title="{{ $c->items_count > 0 ? 'Move its items first' : 'Delete' }}"><i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-5">No categories yet. Add the first one.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
