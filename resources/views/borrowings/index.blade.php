@extends('layouts.app')

@section('title', 'My borrowings')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>My borrowings</h1>
        <p>Requests you have sent and the things you currently have on loan.</p>
    </div>

    @include('partials.account-nav')
    @include('partials.status-tabs', ['route' => 'borrowings.index'])

    @forelse($requests as $r)
        @include('partials.request-card', ['r' => $r, 'mode' => 'borrower'])
    @empty
        <div class="empty">
            <i class="bi bi-bag"></i>
            <h3>{{ $status ? 'No '.$status.' requests' : 'You have not borrowed anything yet' }}</h3>
            <p>Browse what your community is sharing and send your first request.</p>
            <a href="{{ route('items.index') }}" class="btn btn-primary mt-2">Browse items</a>
        </div>
    @endforelse

    <div class="mt-4 d-flex justify-content-center">{{ $requests->links() }}</div>
</div>
@endsection
