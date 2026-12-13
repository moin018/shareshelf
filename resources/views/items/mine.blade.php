@extends('layouts.app')

@section('title', 'My items')

@section('content')
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <h1>My items</h1>
            <p>Everything you have listed, and who is asking for it.</p>
        </div>
        <a href="{{ route('items.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>List an item</a>
    </div>

    @include('partials.account-nav')

    @if($items->isEmpty())
        <div class="empty">
            <i class="bi bi-collection"></i>
            <h3>You have not listed anything yet</h3>
            <p>Think of something you rarely use: a drill, a tent, a textbook. Someone nearby probably needs it this week.</p>
            <a href="{{ route('items.create') }}" class="btn btn-primary mt-2">List your first item</a>
        </div>
    @else
        <div class="panel panel-flush">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Category</th>
                            <th scope="col">Status</th>
                            <th scope="col">Requests</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="loan-thumb" style="--cat: {{ $item->category->color }}; width:52px; height:52px; font-size:1.3rem; border-radius:10px">
                                            @if($item->photo_url)<img src="{{ $item->photo_url }}" alt="">@else<i class="bi {{ $item->category->icon }}"></i>@endif
                                        </div>
                                        <div>
                                            <a href="{{ route('items.show', $item) }}" class="fw-semibold text-decoration-none">{{ $item->title }}</a>
                                            <div class="small text-muted">{{ $item->condition_label }} · listed {{ $item->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->category->name }}</td>
                                <td>
                                    @if($item->is_hidden)
                                        <span class="tag tag-no"><i class="bi bi-eye-slash"></i>Hidden by admin</span>
                                    @elseif($item->activeLoan)
                                        <span class="tag tag-loan"><i class="bi bi-arrow-left-right"></i>On loan until {{ $item->activeLoan->return_date->format('j M') }}</span>
                                    @elseif($item->is_available)
                                        <span class="tag tag-yes"><i class="bi bi-check-circle"></i>Available</span>
                                    @else
                                        <span class="tag tag-no"><i class="bi bi-pause-circle"></i>Paused</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->pending_count > 0)
                                        <a href="{{ route('requests.received', ['status' => 'pending']) }}" class="badge-count text-decoration-none">{{ $item->pending_count }} pending</a>
                                    @else
                                        <span class="text-muted">None</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <form method="POST" action="{{ route('items.availability', $item) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-ghost btn-sm" title="{{ $item->is_available ? 'Pause this item' : 'Make available' }}">
                                            <i class="bi {{ $item->is_available ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            <span class="visually-hidden">{{ $item->is_available ? 'Pause' : 'Make available' }}</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('items.edit', $item) }}" class="btn btn-ghost btn-sm" title="Edit"><i class="bi bi-pencil"></i><span class="visually-hidden">Edit</span></a>
                                    <form method="POST" action="{{ route('items.destroy', $item) }}" class="d-inline" data-confirm="Delete “{{ $item->title }}”? This cannot be undone.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete"><i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $items->links() }}</div>
    @endif
</div>
@endsection
