@extends('layouts.app')

@section('content')
{{-- ===== Hero ===== --}}
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h1>Borrow what you need. Lend what you don’t.</h1>
                <p class="lead">ShareShelf connects neighbours, students and families, so a drill, a camera or a textbook can do more than sit on a shelf.</p>

                <form action="{{ route('items.index') }}" method="GET" class="hero-search" role="search">
                    <label for="hero-q" class="visually-hidden">Search items</label>
                    <input id="hero-q" type="search" name="q" class="form-control form-control-lg" placeholder="Search for a projector, tent, novel…" autocomplete="off">
                    <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                </form>

                @if($categories->isNotEmpty())
                    <div class="hero-hints">
                        <span>Popular:</span>
                        @foreach($categories->take(4) as $c)
                            <a class="chip" href="{{ route('items.index', ['category' => $c->slug]) }}"><i class="bi {{ $c->icon }}"></i>{{ $c->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-6">
                <div class="shelf" role="img" aria-label="Illustration of a shelf holding books, a camera, a toolbox and a ball, with a due-back slip hanging from the camera">
                    <div class="slip">
                        <strong>Due back Friday</strong>
                        <div class="slip-rule"></div>
                        Camera kit<br>borrowed by Zubia
                    </div>
                    <div class="shelf-row">
                        <div class="obj book w1 b-spruce"></div>
                        <div class="obj book w2 b-slip"></div>
                        <div class="obj book w3 b-ink"></div>
                        <div class="obj book w1 b-coral"></div>
                        <div class="obj book w2 b-sky"></div>
                        <div class="obj book w3 b-plum lean"></div>
                        <div class="obj camera"></div>
                    </div>
                    <div class="shelf-row">
                        <div class="obj toolbox"></div>
                        <div class="obj ball"></div>
                        <div class="obj mug"></div>
                        <div class="obj book w2 b-ink"></div>
                        <div class="obj book w1 b-coral"></div>
                        <div class="obj book w3 b-spruce"></div>
                        <div class="obj book w2 b-slip"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Community numbers ===== --}}
<div class="strip">
    <div class="container">
        <div class="row row-cols-1 row-cols-sm-3">
            <div class="col"><div class="stat"><b>{{ number_format($stats['items']) }}</b><span>items on the shelf</span></div></div>
            <div class="col"><div class="stat"><b>{{ number_format($stats['members']) }}</b><span>community members</span></div></div>
            <div class="col"><div class="stat"><b>{{ number_format($stats['loans']) }}</b><span>loans completed</span></div></div>
        </div>
    </div>
</div>

{{-- ===== Categories ===== --}}
@if($categories->isNotEmpty())
<section class="section" id="categories">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>What can you borrow?</h2>
                <p>Pick a category to see what your community is sharing.</p>
            </div>
            <a href="{{ route('items.index') }}" class="btn btn-ghost">See everything</a>
        </div>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            @foreach($categories as $c)
                <div class="col">
                    <a class="cat-tile" style="--cat: {{ $c->color }}" href="{{ route('items.index', ['category' => $c->slug]) }}">
                        <span class="cat-ico"><i class="bi {{ $c->icon }}"></i></span>
                        <span><b>{{ $c->name }}</b><small>{{ $c->items_count }} {{ \Illuminate\Support\Str::plural('item', $c->items_count) }}</small></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== Latest ===== --}}
<section class="section pt-0">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Just added</h2>
                <p>The newest things neighbours are happy to lend.</p>
            </div>
            <a href="{{ route('items.index') }}" class="btn btn-ghost">Browse all items</a>
        </div>

        @if($latest->isEmpty())
            <div class="empty">
                <i class="bi bi-collection"></i>
                <h3>The shelf is empty for now</h3>
                <p>Be the first to list something. A book, a toolkit or a camera is a great start.</p>
                <a class="btn btn-primary mt-2" href="{{ auth()->check() ? route('items.create') : route('register') }}">List the first item</a>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                @foreach($latest as $item)
                    <div class="col">@include('partials.item-card', ['item' => $item])</div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- ===== How it works ===== --}}
<section class="section pt-0" id="how">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>How ShareShelf works</h2>
                <p>Four steps from “I need that once” to “thanks, it’s back”.</p>
            </div>
        </div>
        <ol class="how p-0 m-0">
            <li><h3>List what you own</h3><p>Add a photo, a short description and its condition. Switch it off whenever you need it yourself.</p></li>
            <li><h3>Find what you need</h3><p>Search by name or category and see at a glance what is free and what is out on loan.</p></li>
            <li><h3>Send a request</h3><p>Suggest pickup and return dates. The owner approves or declines, and you see the answer in your dashboard.</p></li>
            <li><h3>Meet and return</h3><p>Arrange the handover, then the owner marks it picked up and returned so everyone has a clear record.</p></li>
        </ol>
    </div>
</section>

{{-- ===== Call to action ===== --}}
<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div>
                @auth
                    <h2>Got something gathering dust?</h2>
                    <p>List it in a minute and let someone nearby put it to use.</p>
                @else
                    <h2>Join your community’s shelf</h2>
                    <p>Create a free account to borrow, lend and keep track of every loan.</p>
                @endauth
            </div>
            @auth
                <a class="btn btn-slip btn-lg" href="{{ route('items.create') }}">List an item</a>
            @else
                <a class="btn btn-slip btn-lg" href="{{ route('register') }}">Create a free account</a>
            @endauth
        </div>
    </div>
</section>
@endsection
