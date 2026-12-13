{{-- Expects: $route (route name), $counts (status => total), $status (current filter or null) --}}
@php($total = collect($counts)->sum())
<div class="pill-tabs" role="tablist" aria-label="Filter by status">
    <a href="{{ route($route) }}" class="{{ ! $status ? 'active' : '' }}">All <small>{{ $total }}</small></a>
    @foreach(\App\Enums\RequestStatus::cases() as $s)
        <a href="{{ route($route, ['status' => $s->value]) }}" class="{{ $status === $s->value ? 'active' : '' }}">
            {{ $s->label() }} <small>{{ $counts[$s->value] ?? 0 }}</small>
        </a>
    @endforeach
</div>
