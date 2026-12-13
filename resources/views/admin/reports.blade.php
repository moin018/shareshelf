@extends('layouts.app')

@section('title', 'Reported listings')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Reports</h1>
        <p>Review what members have flagged. Resolve a report, optionally hiding the listing, or dismiss it.</p>
    </div>

    @include('partials.admin-nav')

    <div class="pill-tabs">
        @foreach(['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.reports.index', ['status' => $key]) }}" class="{{ $status === $key ? 'active' : '' }}">
                {{ $label }} @if($key !== 'all')<small>{{ $counts[$key] ?? 0 }}</small>@else<small>{{ collect($counts)->sum() }}</small>@endif
            </a>
        @endforeach
    </div>

    @forelse($reports as $report)
        <article class="loan" style="grid-template-columns: 1fr auto">
            <div>
                <h3>
                    <a href="{{ route('items.show', $report->item) }}">{{ $report->item->title }}</a>
                    @if($report->item->is_hidden)<span class="tag tag-no ms-1"><i class="bi bi-eye-slash"></i>Hidden</span>@endif
                </h3>
                <div class="text-muted small">
                    {{ $report->reason_label }} · reported by <strong>{{ $report->reporter->name }}</strong> {{ $report->created_at->diffForHumans() }}
                    · listing owner: {{ $report->item->owner->name }}
                </div>
                @if($report->details)
                    <div class="loan-note">{{ $report->details }}</div>
                @endif
                @if($report->status !== 'open')
                    <div class="small text-muted mt-2">
                        {{ ucfirst($report->status) }} {{ $report->resolved_at?->diffForHumans() }}
                        @if($report->resolver) by {{ $report->resolver->name }} @endif
                    </div>
                @endif
            </div>
            <div class="loan-actions">
                @include('partials.status-chip-plain', ['class' => 'is-'.$report->status, 'label' => ucfirst($report->status)])
                @if($report->status === 'open')
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="w-100" style="min-width:210px">
                        @csrf @method('PATCH')
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="hide_item" value="1" id="hide-{{ $report->id }}" @checked(! $report->item->is_hidden)>
                            <label class="form-check-label small" for="hide-{{ $report->id }}">Hide the listing</label>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">Resolve</button>
                            <button type="submit" class="btn btn-ghost btn-sm flex-fill" formaction="{{ route('admin.reports.dismiss', $report) }}">Dismiss</button>
                        </div>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty">
            <i class="bi bi-flag"></i>
            <h3>No {{ $status === 'all' ? '' : $status }} reports</h3>
            <p>Reports from members will appear here.</p>
        </div>
    @endforelse

    <div class="mt-4 d-flex justify-content-center">{{ $reports->links() }}</div>
</div>
@endsection
