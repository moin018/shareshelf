@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <h1>Hello, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
            <p>Here is what is happening with your shelf.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('items.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>List an item</a>
            <a href="{{ route('items.index') }}" class="btn btn-ghost"><i class="bi bi-search me-1"></i>Find something</a>
        </div>
    </div>

    @include('partials.account-nav')

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <a href="{{ route('items.mine') }}" class="tile">
                <span class="ico"><i class="bi bi-collection"></i></span>
                <div><b>{{ $stats['items'] }}</b><span>Items you listed</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ route('requests.received', ['status' => 'pending']) }}" class="tile {{ $stats['pending'] ? 'is-hot' : '' }}">
                <span class="ico"><i class="bi bi-inbox"></i></span>
                <div><b>{{ $stats['pending'] }}</b><span>Requests waiting for you</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ route('requests.received', ['status' => 'active']) }}" class="tile {{ $stats['overdue'] ? 'is-bad' : '' }}">
                <span class="ico"><i class="bi bi-arrow-up-right-circle"></i></span>
                <div><b>{{ $stats['lent'] }}</b><span>Out on loan{{ $stats['overdue'] ? ' ('.$stats['overdue'].' overdue)' : '' }}</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ route('borrowings.index', ['status' => 'approved']) }}" class="tile">
                <span class="ico"><i class="bi bi-calendar-check"></i></span>
                <div><b>{{ $stats['upcoming'] }}</b><span>Approved, ready to pick up</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ route('borrowings.index', ['status' => 'active']) }}" class="tile">
                <span class="ico"><i class="bi bi-bag-check"></i></span>
                <div><b>{{ $stats['borrowing'] }}</b><span>Items you are borrowing</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ route('profile.edit') }}" class="tile">
                <span class="ico"><i class="bi bi-person-circle"></i></span>
                <div><b style="font-size:1.1rem">{{ auth()->user()->neighbourhood ?: 'Add a location' }}</b><span>Your neighbourhood</span></div>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 style="font-size:1.25rem" class="mb-0">Waiting for your answer</h2>
                <a href="{{ route('requests.received') }}" class="small">All requests</a>
            </div>
            @forelse($incoming as $r)
                @include('partials.request-card', ['r' => $r, 'mode' => 'owner'])
            @empty
                <div class="empty">
                    <i class="bi bi-inbox"></i>
                    <h3>No requests right now</h3>
                    <p>When someone asks to borrow one of your items, it shows up here.</p>
                </div>
            @endforelse
        </div>
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 style="font-size:1.25rem" class="mb-0">Your upcoming borrowings</h2>
                <a href="{{ route('borrowings.index') }}" class="small">All borrowings</a>
            </div>
            @forelse($mine as $r)
                @include('partials.request-card', ['r' => $r, 'mode' => 'borrower'])
            @empty
                <div class="empty">
                    <i class="bi bi-bag"></i>
                    <h3>Nothing borrowed yet</h3>
                    <p>Need something for a few days? See what your neighbours have on their shelves.</p>
                    <a href="{{ route('items.index') }}" class="btn btn-primary btn-sm mt-2">Browse items</a>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
