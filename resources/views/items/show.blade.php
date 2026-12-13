@extends('layouts.app')

@section('title', $item->title)

@section('content')
@php
    $cat = $item->category;
    $user = auth()->user();
@endphp
<div class="container">
    <nav aria-label="breadcrumb" class="pt-4">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('items.index') }}">Browse</a></li>
            <li class="breadcrumb-item"><a href="{{ route('items.index', ['category' => $cat->slug]) }}">{{ $cat->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $item->title }}</li>
        </ol>
    </nav>

    @if($item->is_hidden)
        <div class="alert alert-warning mt-3 mb-0"><i class="bi bi-eye-slash me-1"></i>This listing is hidden from the public by an administrator. Only you and administrators can see it.</div>
    @endif

    <div class="row g-4 py-4">
        <div class="col-lg-7">
            <div class="detail-visual" style="--cat: {{ $cat->color }}">
                @if($item->photo_url)
                    <img src="{{ $item->photo_url }}" alt="Photo of {{ $item->title }}">
                @else
                    <i class="bi {{ $cat->icon }} ph-icon" aria-hidden="true"></i>
                    <span class="ph-shelf"></span>
                @endif
            </div>

            <div class="mt-4">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                    @if($item->activeLoan)
                        <span class="tag tag-loan"><i class="bi bi-arrow-left-right"></i>On loan until {{ $item->activeLoan->return_date->format('D j M') }}</span>
                    @elseif($item->is_available)
                        <span class="tag tag-yes"><i class="bi bi-check-circle"></i>Available</span>
                    @else
                        <span class="tag tag-no"><i class="bi bi-pause-circle"></i>Not available right now</span>
                    @endif
                    <span class="tag"><i class="bi {{ $cat->icon }}"></i>{{ $cat->name }}</span>
                </div>
                <h1 style="font-size:clamp(1.8rem,1.3rem + 1.6vw,2.5rem)">{{ $item->title }}</h1>

                <div class="facts">
                    <div class="fact"><small>Condition</small><b>{{ $item->condition_label }}</b></div>
                    <div class="fact"><small>Listed</small><b>{{ $item->created_at->format('j M Y') }}</b></div>
                    <div class="fact"><small>Pickup area</small><b>{{ $item->owner->neighbourhood ?: 'Ask the owner' }}</b></div>
                </div>

                <h2 class="h5 mt-4">About this item</h2>
                <p style="white-space: pre-line">{{ $item->description }}</p>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="sticky-side d-grid gap-3">
                {{-- Owner --}}
                <div class="panel">
                    <div class="d-flex align-items-center gap-3">
                        <span class="avatar avatar-lg" style="background: {{ $item->owner->avatar_color }}">{{ $item->owner->initials }}</span>
                        <div>
                            <div class="text-muted small">Shared by</div>
                            <div class="fw-bold fs-5 lh-sm">{{ $item->owner->name }}</div>
                            <div class="text-muted small">
                                Member since {{ $item->owner->created_at->format('M Y') }} · {{ $ownerItemCount }} {{ \Illuminate\Support\Str::plural('item', $ownerItemCount) }}
                            </div>
                        </div>
                    </div>
                    @if($item->owner->bio)
                        <p class="mt-3 mb-0 small text-muted">{{ $item->owner->bio }}</p>
                    @endif
                </div>

                {{-- Action panel --}}
                @if($isOwner)
                    <div class="panel">
                        <h2 class="panel-title">This is your item</h2>
                        @if($pendingCount > 0)
                            <a href="{{ route('requests.received', ['status' => 'pending']) }}" class="btn btn-slip w-100 mb-2">
                                <i class="bi bi-inbox me-1"></i>{{ $pendingCount }} pending {{ \Illuminate\Support\Str::plural('request', $pendingCount) }}
                            </a>
                        @endif
                        <div class="d-flex gap-2">
                            <a href="{{ route('items.edit', $item) }}" class="btn btn-primary flex-fill"><i class="bi bi-pencil me-1"></i>Edit</a>
                            <form method="POST" action="{{ route('items.availability', $item) }}" class="flex-fill">
                                @csrf @method('PATCH')
                                <button class="btn btn-ghost w-100" type="submit">{{ $item->is_available ? 'Pause' : 'Make available' }}</button>
                            </form>
                        </div>
                    </div>
                @elseif(! $user)
                    <div class="panel">
                        <h2 class="panel-title">Want to borrow this?</h2>
                        <p class="text-muted small">Sign in to send a request with your preferred pickup and return dates.</p>
                        <div class="d-grid gap-2">
                            <a href="{{ route('login') }}" class="btn btn-primary">Sign in to request</a>
                            <a href="{{ route('register') }}" class="btn btn-ghost">Create an account</a>
                        </div>
                    </div>
                @elseif($existing)
                    <div class="panel">
                        <h2 class="panel-title">Your request</h2>
                        <div class="mb-2">@include('partials.status-chip', ['status' => $existing->status])</div>
                        <p class="mb-3 small text-muted">
                            {{ $existing->pickup_date->format('D j M') }} to {{ $existing->return_date->format('D j M') }}
                            · {{ $existing->days }} {{ \Illuminate\Support\Str::plural('day', $existing->days) }}
                        </p>
                        <a href="{{ route('borrowings.index') }}" class="btn btn-ghost w-100">Go to my borrowings</a>
                    </div>
                @elseif($item->isBorrowable())
                    <div class="panel">
                        <h2 class="panel-title">Request to borrow</h2>
                        <form method="POST" action="{{ route('requests.store', $item) }}" novalidate>
                            @csrf
                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="pickup_date" class="form-label">Pickup</label>
                                    <input id="pickup_date" type="date" name="pickup_date" data-pickup min="{{ now()->toDateString() }}" value="{{ old('pickup_date') }}" class="form-control @error('pickup_date') is-invalid @enderror" required>
                                    @error('pickup_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-6">
                                    <label for="return_date" class="form-label">Return</label>
                                    <input id="return_date" type="date" name="return_date" data-return min="{{ now()->toDateString() }}" value="{{ old('return_date') }}" class="form-control @error('return_date') is-invalid @enderror" required>
                                    @error('return_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <div class="small fw-semibold d-none" data-loan-summary></div>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Message to {{ \Illuminate\Support\Str::before($item->owner->name, ' ') }} <span class="text-muted fw-normal">(optional)</span></label>
                                    <textarea id="message" name="message" maxlength="500" class="form-control @error('message') is-invalid @enderror" placeholder="What do you need it for?">{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg mt-3">Send request</button>
                            <p class="form-text mt-2 mb-0">Up to {{ \App\Services\BorrowingService::MAX_LOAN_DAYS }} days per loan. You will see the answer in My borrowings.</p>
                        </form>

                        @if($booked->isNotEmpty())
                            <div class="divider"></div>
                            <div class="fw-semibold small">Already booked</div>
                            <ul class="booked-list">
                                @foreach($booked as $b)
                                    <li><i class="bi bi-calendar-x text-muted"></i>{{ $b->pickup_date->format('D j M') }} to {{ $b->return_date->format('D j M') }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @else
                    <div class="panel">
                        <h2 class="panel-title">Not available right now</h2>
                        <p class="text-muted small mb-0">The owner has paused this item. Check back soon, or browse similar items below.</p>
                    </div>
                @endif

                {{-- Report --}}
                @if($user && ! $isOwner)
                    <div class="text-center">
                        @if($alreadyReported)
                            <span class="text-muted small"><i class="bi bi-flag-fill me-1"></i>You reported this listing. Thanks, we’ll take a look.</span>
                        @else
                            <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none" data-bs-toggle="modal" data-bs-target="#reportModal">
                                <i class="bi bi-flag me-1"></i>Report this listing
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($related->isNotEmpty())
        <section class="pb-4">
            <h2 class="h4 mb-3">More in {{ $cat->name }}</h2>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                @foreach($related as $rel)
                    <div class="col">@include('partials.item-card', ['item' => $rel])</div>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if($user && ! $isOwner && ! $alreadyReported)
    <div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('items.report', $item) }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="reportTitle">Report this listing</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="reason" class="form-label">What is wrong?</label>
                        <select id="reason" name="reason" class="form-select @error('reason') is-invalid @enderror" required>
                            <option value="" disabled @selected(! old('reason'))>Choose a reason</option>
                            @foreach(\App\Models\Report::REASONS as $key => $label)
                                <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="details" class="form-label">Details <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="details" name="details" maxlength="500" class="form-control" placeholder="Anything that helps an administrator review this"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send report</button>
                </div>
            </form>
        </div>
    </div>
@endif
@if($errors->has('reason'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('reportModal');
                if (el && window.bootstrap) { new bootstrap.Modal(el).show(); }
            });
        </script>
    @endpush
@endif
@endsection
