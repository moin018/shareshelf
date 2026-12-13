<nav class="subnav" aria-label="Your account">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i>Overview</a>
    <a href="{{ route('items.mine') }}" class="{{ request()->routeIs('items.mine') ? 'active' : '' }}"><i class="bi bi-collection"></i>My items</a>
    <a href="{{ route('borrowings.index') }}" class="{{ request()->routeIs('borrowings.index') ? 'active' : '' }}"><i class="bi bi-bag"></i>My borrowings</a>
    <a href="{{ route('requests.received') }}" class="{{ request()->routeIs('requests.received') ? 'active' : '' }}">
        <i class="bi bi-inbox"></i>Requests received
        @if(($navPending ?? 0) > 0)<span class="badge-count">{{ $navPending }}</span>@endif
    </a>
    <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.edit') ? 'active' : '' }}"><i class="bi bi-person"></i>Profile</a>
</nav>
