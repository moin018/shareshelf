@php($cat = $item->category)
<a href="{{ route('items.show', $item) }}" class="item-card">
    <div class="item-visual" style="--cat: {{ $cat->color }}">
        @if($item->photo_url)
            <img src="{{ $item->photo_url }}" alt="{{ $item->title }}" loading="lazy">
        @else
            <i class="bi {{ $cat->icon }} ph-icon" aria-hidden="true"></i>
            <span class="ph-shelf"></span>
        @endif

        @if($item->activeLoan)
            <span class="tag tag-loan"><i class="bi bi-arrow-left-right"></i>On loan until {{ $item->activeLoan->return_date->format('j M') }}</span>
        @elseif($item->is_available)
            <span class="tag tag-yes"><i class="bi bi-check-circle"></i>Available</span>
        @else
            <span class="tag tag-no"><i class="bi bi-pause-circle"></i>Not available</span>
        @endif
    </div>
    <div class="item-body">
        <h3>{{ $item->title }}</h3>
        <div class="item-meta">
            <span><i class="bi {{ $cat->icon }} me-1"></i>{{ $cat->name }}</span>
            <span>{{ $item->condition_label }}</span>
        </div>
        <div class="item-foot">
            <span class="d-inline-flex align-items-center gap-2">
                <span class="avatar avatar-sm" style="background: {{ $item->owner->avatar_color }}">{{ $item->owner->initials }}</span>
                {{ $item->owner->name }}
            </span>
            @if($item->owner->neighbourhood)
                <span class="text-truncate" style="max-width:45%"><i class="bi bi-geo-alt me-1"></i>{{ $item->owner->neighbourhood }}</span>
            @endif
        </div>
    </div>
</a>
