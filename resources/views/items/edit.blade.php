@extends('layouts.app')

@section('title', 'Edit '.$item->title)

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Edit item</h1>
        <p>Changes appear on the public listing straight away.</p>
    </div>
    @include('items._form', [
        'action' => route('items.update', $item),
        'method' => 'PUT',
        'submitLabel' => 'Save changes',
    ])

    <div class="panel mt-4 border-danger-subtle">
        <h2 class="panel-title text-danger">Delete this listing</h2>
        <p class="text-muted small">This removes the listing, its photo and all related requests. You cannot delete an item while it has an approved booking or is out on loan.</p>
        <form method="POST" action="{{ route('items.destroy', $item) }}" data-confirm="Delete “{{ $item->title }}”? This cannot be undone.">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete listing</button>
        </form>
    </div>
</div>
@endsection
