@extends('layouts.app')

@section('title', 'Manage listings')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Listings</h1>
        <p>Hide listings that need attention, or remove them for good.</p>
    </div>

    @include('partials.admin-nav')

    <form method="GET" action="{{ route('admin.items.index') }}" class="row g-2 mb-3" role="search">
        <div class="col-md-6">
            <label for="q" class="visually-hidden">Search</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name, description or category">
        </div>
        <div class="col-md-4">
            <label for="filter" class="visually-hidden">Filter</label>
            <select id="filter" name="filter" class="form-select">
                <option value="">All listings</option>
                <option value="reported" @selected(request('filter') === 'reported')>With open reports</option>
                <option value="hidden" @selected(request('filter') === 'hidden')>Hidden listings</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Filter</button></div>
    </form>

    <div class="panel panel-flush">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Listing</th><th>Owner</th><th>Category</th><th>State</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>
                                <a href="{{ route('items.show', $item) }}" class="fw-semibold text-decoration-none">{{ $item->title }}</a>
                                <div class="small text-muted">Listed {{ $item->created_at->format('j M Y') }}</div>
                            </td>
                            <td>{{ $item->owner->name }}</td>
                            <td>{{ $item->category->name }}</td>
                            <td>
                                @if($item->is_hidden)<span class="tag tag-no"><i class="bi bi-eye-slash"></i>Hidden</span>@else<span class="tag tag-yes"><i class="bi bi-eye"></i>Public</span>@endif
                                @if($item->open_reports_count > 0)<span class="status-chip is-open ms-1"><i class="bi bi-flag"></i>{{ $item->open_reports_count }}</span>@endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('admin.items.hide', $item) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ $item->is_hidden ? 'Unhide' : 'Hide' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.items.destroy', $item) }}" class="d-inline" data-confirm="Permanently delete “{{ $item->title }}” and its requests?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete"><i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No listings match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $items->links() }}</div>
</div>
@endsection
