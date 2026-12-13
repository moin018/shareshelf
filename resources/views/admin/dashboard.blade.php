@extends('layouts.app')

@section('title', 'Administration')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Administration</h1>
        <p>Keep the community safe and the shelf tidy.</p>
    </div>

    @include('partials.admin-nav')

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><a class="tile" href="{{ route('admin.users.index') }}"><span class="ico"><i class="bi bi-people"></i></span><div><b>{{ $stats['users'] }}</b><span>Members</span></div></a></div>
        <div class="col-6 col-lg-3"><a class="tile {{ $stats['suspended'] ? 'is-bad' : '' }}" href="{{ route('admin.users.index', ['status' => 'suspended']) }}"><span class="ico"><i class="bi bi-person-slash"></i></span><div><b>{{ $stats['suspended'] }}</b><span>Suspended</span></div></a></div>
        <div class="col-6 col-lg-3"><a class="tile" href="{{ route('admin.items.index') }}"><span class="ico"><i class="bi bi-collection"></i></span><div><b>{{ $stats['items'] }}</b><span>Listings ({{ $stats['hidden'] }} hidden)</span></div></a></div>
        <div class="col-6 col-lg-3"><a class="tile {{ $stats['open_reports'] ? 'is-hot' : '' }}" href="{{ route('admin.reports.index') }}"><span class="ico"><i class="bi bi-flag"></i></span><div><b>{{ $stats['open_reports'] }}</b><span>Open reports</span></div></a></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel h-100">
                <h2 class="panel-title">Borrowing requests by status</h2>
                @php($max = max(1, $statusRows->max('total')))
                @foreach($statusRows as $row)
                    <div class="bar-row">
                        <span>{{ $row['status']->label() }}</span>
                        <div class="bar-track"><div class="bar-fill is-{{ $row['status']->value }}" style="width: {{ round($row['total'] / $max * 100) }}%; background: var(--c)"></div></div>
                        <strong class="text-end">{{ $row['total'] }}</strong>
                    </div>
                @endforeach
                <div class="text-muted small mt-3">{{ $stats['requests'] }} requests in total</div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="panel-title mb-0">Reports waiting for review</h2>
                    <a href="{{ route('admin.reports.index') }}" class="small">View all</a>
                </div>
                @forelse($openReports as $report)
                    <div class="d-flex justify-content-between gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <a href="{{ route('items.show', $report->item) }}" class="fw-semibold text-decoration-none">{{ $report->item->title }}</a>
                            <div class="small text-muted">{{ $report->reason_label }} · by {{ $report->reporter->name }} · {{ $report->created_at->diffForHumans() }}</div>
                        </div>
                        @include('partials.status-chip-plain', ['class' => 'is-open', 'label' => 'Open'])
                    </div>
                @empty
                    <p class="text-muted mb-0">Nothing to review. Nice and quiet.</p>
                @endforelse
            </div>
        </div>

        <div class="col-12">
            <div class="panel panel-flush">
                <div class="p-3 pb-0"><h2 class="panel-title">Newest members</h2></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Member</th><th>Email</th><th>Neighbourhood</th><th>Joined</th></tr></thead>
                        <tbody>
                            @foreach($recentUsers as $u)
                                <tr>
                                    <td><span class="d-inline-flex align-items-center gap-2"><span class="avatar avatar-sm" style="background: {{ $u->avatar_color }}">{{ $u->initials }}</span>{{ $u->name }}</span></td>
                                    <td>{{ $u->email }}</td>
                                    <td>{{ $u->neighbourhood ?: '—' }}</td>
                                    <td>{{ $u->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
