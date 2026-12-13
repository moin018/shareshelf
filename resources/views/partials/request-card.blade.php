{{-- Expects: $r (BorrowingRequest with item.category, item.owner, borrower) and $mode ('borrower' | 'owner') --}}
@php
    $item = $r->item;
    $cat = $item->category;
    $isOwnerView = $mode === 'owner';
    $showContact = in_array($r->status, [\App\Enums\RequestStatus::Approved, \App\Enums\RequestStatus::Active], true);
    $other = $isOwnerView ? $r->borrower : $item->owner;
@endphp
<article class="loan">
    <div class="loan-thumb" style="--cat: {{ $cat->color }}">
        @if($item->photo_url)
            <img src="{{ $item->photo_url }}" alt="" loading="lazy">
        @else
            <i class="bi {{ $cat->icon }}" aria-hidden="true"></i>
        @endif
    </div>

    <div>
        <h3><a href="{{ route('items.show', $item) }}">{{ $item->title }}</a></h3>
        <div class="text-muted small">
            {{ $isOwnerView ? 'Requested by' : 'Owner:' }}
            <strong>{{ $other->name }}</strong>
            @if($other->neighbourhood) · {{ $other->neighbourhood }} @endif
            · sent {{ $r->created_at->diffForHumans() }}
        </div>

        <div class="loan-dates">
            <span class="datechip" title="Pickup"><b>{{ $r->pickup_date->format('j') }}</b><small>{{ $r->pickup_date->format('M') }}</small></span>
            <i class="bi bi-arrow-right text-muted" aria-label="to"></i>
            <span class="datechip" title="Return"><b>{{ $r->return_date->format('j') }}</b><small>{{ $r->return_date->format('M') }}</small></span>
            <span class="loan-days">{{ $r->pickup_date->format('D') }} to {{ $r->return_date->format('D') }} · {{ $r->days }} {{ \Illuminate\Support\Str::plural('day', $r->days) }}</span>
        </div>

        @if($r->message)
            <div class="loan-note"><strong>{{ $isOwnerView ? 'Message from borrower' : 'Your message' }}:</strong> {{ $r->message }}</div>
        @endif
        @if($r->owner_response)
            <div class="loan-note"><strong>{{ $isOwnerView ? 'Your note' : 'Note from owner' }}:</strong> {{ $r->owner_response }}</div>
        @endif

        @if($showContact)
            <div class="loan-contact">
                <i class="bi bi-chat-dots me-1"></i>
                Arrange the handover with <strong>{{ $other->name }}</strong>:
                {{ $other->email }}@if($other->phone) · {{ $other->phone }} @endif
            </div>
        @endif
    </div>

    <div class="loan-aside">
        <div class="loan-actions">
            @include('partials.status-chip', ['status' => $r->status])
            @if($r->is_overdue)
                <span class="status-chip is-overdue"><i class="bi bi-alarm"></i>Overdue</span>
            @endif

            @if($isOwnerView)
                @if($r->status === \App\Enums\RequestStatus::Pending)
                    <form method="POST" action="{{ route('requests.approve', $r) }}" class="loan-form w-100" style="min-width:230px">
                        @csrf @method('PATCH')
                        <label for="note-{{ $r->id }}" class="visually-hidden">Note to borrower</label>
                        <textarea id="note-{{ $r->id }}" name="owner_response" class="form-control mb-2" maxlength="300" placeholder="Optional note, e.g. pickup spot or reason"></textarea>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-check2 me-1"></i>Approve</button>
                            <button type="submit" class="btn btn-outline-danger btn-sm flex-fill" formaction="{{ route('requests.reject', $r) }}"><i class="bi bi-x-lg me-1"></i>Reject</button>
                        </div>
                    </form>
                @elseif($r->status === \App\Enums\RequestStatus::Approved)
                    <form method="POST" action="{{ route('requests.picked-up', $r) }}" data-confirm="Confirm that {{ $other->name }} has picked up this item?">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Mark as picked up</button>
                    </form>
                @elseif($r->status === \App\Enums\RequestStatus::Active)
                    <form method="POST" action="{{ route('requests.returned', $r) }}" data-confirm="Confirm that the item is back with you?">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Mark as returned</button>
                    </form>
                @endif
            @else
                @if(in_array($r->status, [\App\Enums\RequestStatus::Pending, \App\Enums\RequestStatus::Approved], true))
                    <form method="POST" action="{{ route('requests.cancel', $r) }}" data-confirm="Cancel this request?">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-ghost btn-sm"><i class="bi bi-x-circle me-1"></i>Cancel request</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</article>
