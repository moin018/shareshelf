@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Users</h1>
        <p>Search members, suspend accounts that break the rules, or grant administrator access.</p>
    </div>

    @include('partials.admin-nav')

    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 mb-3" role="search">
        <div class="col-md-5">
            <label for="q" class="visually-hidden">Search</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name or email">
        </div>
        <div class="col-md-3">
            <label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All members</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspended only</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="role" class="visually-hidden">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">Any role</option>
                <option value="admin" @selected(request('role') === 'admin')>Admins</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Filter</button></div>
    </form>

    <div class="panel panel-flush">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Member</th><th>Role</th><th>Items</th><th>Borrowings</th><th>Joined</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar" style="background: {{ $u->avatar_color }}">{{ $u->initials }}</span>
                                    <div>
                                        <div class="fw-semibold">{{ $u->name }} @if($u->is_suspended)<span class="status-chip is-rejected ms-1">Suspended</span>@endif</div>
                                        <div class="small text-muted">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $u->isAdmin() ? 'Administrator' : 'Member' }}</td>
                            <td>{{ $u->items_count }}</td>
                            <td>{{ $u->borrowings_count }}</td>
                            <td>{{ $u->created_at->format('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.role', $u) }}" class="d-inline" data-confirm="{{ $u->isAdmin() ? 'Remove administrator access for '.$u->name.'?' : 'Make '.$u->name.' an administrator?' }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-ghost btn-sm" type="submit">{{ $u->isAdmin() ? 'Remove admin' : 'Make admin' }}</button>
                                    </form>
                                    @unless($u->isAdmin())
                                        <form method="POST" action="{{ route('admin.users.suspend', $u) }}" class="d-inline" data-confirm="{{ $u->is_suspended ? 'Reactivate '.$u->name.'?' : 'Suspend '.$u->name.'? They will be signed out and cannot sign in.' }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $u->is_suspended ? 'Reactivate' : 'Suspend' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" data-confirm="Permanently delete {{ $u->name }}, their listings and their requests?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete user"><i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                                        </form>
                                    @endunless
                                @else
                                    <span class="text-muted small">You</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No users match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $users->links() }}</div>
</div>
@endsection
