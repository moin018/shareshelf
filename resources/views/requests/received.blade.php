@extends('layouts.app')

@section('title', 'Requests received')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Requests received</h1>
        <p>Approve or decline requests, then confirm the pickup and return so everyone has a clear record.</p>
    </div>

    @include('partials.account-nav')
    @include('partials.status-tabs', ['route' => 'requests.received'])

    @forelse($requests as $r)
        @include('partials.request-card', ['r' => $r, 'mode' => 'owner'])
    @empty
        <div class="empty">
            <i class="bi bi-inbox"></i>
            <h3>{{ $status ? 'No '.$status.' requests' : 'No requests yet' }}</h3>
            <p>When someone asks to borrow one of your items, you will see it here.</p>
            <a href="{{ route('items.mine') }}" class="btn btn-ghost mt-2">View my items</a>
        </div>
    @endforelse

    <div class="mt-4 d-flex justify-content-center">{{ $requests->links() }}</div>
</div>
@endsection
