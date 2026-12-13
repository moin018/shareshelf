@extends('layouts.app')

@section('title', 'Browse items')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Browse items</h1>
        <p>Search what your community is sharing and send a request in a couple of clicks.</p>
    </div>

    <div class="row g-4">
        <aside class="col-lg-3">
            <form method="GET" action="{{ route('items.index') }}" class="panel filters" role="search">
                <div class="mb-3">
                    <label for="q" class="form-label">Search</label>
                    <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, description or category">
                </div>
                <div class="mb-3">
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="condition" class="form-label">Condition</label>
                    <select id="condition" name="condition" class="form-select">
                        <option value="">Any condition</option>
                        @foreach(\App\Models\Item::CONDITIONS as $key => $label)
                            <option value="{{ $key }}" @selected(request('condition') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="sort" class="form-label">Sort by</label>
                    <select id="sort" name="sort" class="form-select">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest first</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                        <option value="az" @selected(request('sort') === 'az')>Name A to Z</option>
                    </select>
                </div>
                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" role="switch" id="available" name="available" value="1" @checked(request()->boolean('available'))>
                    <label class="form-check-label" for="available">Only show available items</label>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                    @if(request()->hasAny(['q', 'category', 'condition', 'sort', 'available']))
                        <a href="{{ route('items.index') }}" class="btn btn-ghost">Clear filters</a>
                    @endif
                </div>
            </form>
        </aside>

        <section class="col-lg-9" aria-live="polite">
            <p class="text-muted mb-3">
                @if($items->total() > 0)
                    Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }} {{ \Illuminate\Support\Str::plural('item', $items->total()) }}
                @endif
            </p>

            @if($items->isEmpty())
                <div class="empty">
                    <i class="bi bi-search"></i>
                    <h3>No items match your search</h3>
                    <p>Try a different word, remove a filter, or list the thing you were looking for so others can find you.</p>
                    <a href="{{ route('items.index') }}" class="btn btn-ghost mt-2">Clear filters</a>
                </div>
            @else
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                    @foreach($items as $item)
                        <div class="col">@include('partials.item-card', ['item' => $item])</div>
                    @endforeach
                </div>
                <div class="mt-4 d-flex justify-content-center">{{ $items->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
