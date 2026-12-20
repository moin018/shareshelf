
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · ShareShelf @else ShareShelf · Borrow and lend in your community @endif</title>

    <meta name="description" content="ShareShelf helps neighbours, students and families lend and borrow things they only need occasionally.">

    <script>
        try {
            var t = localStorage.getItem('ss-theme') ||
                (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            document.documentElement.setAttribute('data-bs-theme', t);
        } catch (e) {}
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=DM+Sans:opsz,wght@9..40,400..700&display=swap" rel="stylesheet">

    <!-- LOCAL BOOTSTRAP CSS -->
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">

    <!-- LOCAL BOOTSTRAP ICONS -->
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">

    <!-- CUSTOM SHARESHELF CSS -->
    <link href="{{ asset('css/shareshelf.css') }}" rel="stylesheet">

    @stack('head')
</head>

<body>

    <!-- NAVIGATION -->
    <nav class="navbar navbar-expand-lg ss-nav" aria-label="Main">
        <div class="container">

            <a class="ss-brand" href="{{ route('home') }}" aria-label="ShareShelf home">
                <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
                    <rect x="5" y="9" width="5" height="15" rx="1" style="fill:var(--ss-brand)"/>
                    <rect x="11.5" y="5" width="5" height="19" rx="1" fill="#ffc93c"/>
                    <rect x="18" y="11" width="5" height="13" rx="1" fill="#d9573f"/>
                    <rect x="24" y="8" width="4" height="16" rx="1" fill="#3b82c4"/>
                    <rect x="2" y="24" width="28" height="3.5" rx="1.5" fill="#c79a5e"/>
                </svg>
                ShareShelf
            </a>

            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNav"
                    aria-controls="mainNav"
                    aria-expanded="false"
                    aria-label="Toggle navigation">

                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">

                <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('items.index', 'items.show') ? 'active' : '' }}"
                           href="{{ route('items.index') }}">
                            Browse items
                        </a>
                    </li>

                    @auth

                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                               href="{{ route('dashboard') }}">
                                Dashboard
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('requests.received') ? 'active' : '' }}"
                               href="{{ route('requests.received') }}">

                                Requests

                                @if(($navPending ?? 0) > 0)
                                    <span class="badge-count ms-1">{{ $navPending }}</span>
                                @endif

                            </a>
                        </li>

                    @else

                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('home') }}#how">
                                How it works
                            </a>
                        </li>

                    @endauth

                </ul>

                <div class="d-flex align-items-center gap-2 flex-wrap mt-3 mt-lg-0">

                    <button type="button"
                            class="theme-toggle"
                            data-theme-toggle
                            aria-label="Switch between light and dark theme">

                        <i class="bi bi-moon-stars" data-theme-icon></i>
                    </button>

                    @auth

                        <a href="{{ route('items.create') }}" class="btn btn-slip">
                            <i class="bi bi-plus-lg me-1"></i>
                            List an item
                        </a>

                        <div class="dropdown">

                            <button class="btn btn-ghost d-flex align-items-center gap-2 py-1 ps-1"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false">

                                <span class="avatar"
                                      style="background: {{ auth()->user()->avatar_color }}">
                                    {{ auth()->user()->initials }}
                                </span>

                                <span class="d-none d-md-inline">
                                    {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
                                </span>

                                <i class="bi bi-chevron-down small"></i>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end">

                                <li>
                                    <a class="dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                    </a>
                                </li>

                                <li>
                                    <a class="dropdown-item" href="{{ route('items.mine') }}">
                                        <i class="bi bi-collection me-2"></i>My items
                                    </a>
                                </li>

                                <li>
                                    <a class="dropdown-item" href="{{ route('borrowings.index') }}">
                                        <i class="bi bi-bag me-2"></i>My borrowings
                                    </a>
                                </li>

                                <li>
                                    <a class="dropdown-item" href="{{ route('requests.received') }}">
                                        <i class="bi bi-inbox me-2"></i>Requests received
                                    </a>
                                </li>

                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person me-2"></i>Profile
                                    </a>
                                </li>

                                @if(auth()->user()->isAdmin())

                                    <li><hr class="dropdown-divider"></li>

                                    <li>
                                        <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                            <i class="bi bi-shield-check me-2"></i>Administration
                                        </a>
                                    </li>

                                @endif

                                <li><hr class="dropdown-divider"></li>

                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf

                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-box-arrow-right me-2"></i>
                                            Sign out
                                        </button>
                                    </form>
                                </li>

                            </ul>
                        </div>

                    @else

                        <a href="{{ route('login') }}" class="btn btn-ghost">
                            Sign in
                        </a>

                        <a href="{{ route('register') }}" class="btn btn-primary">
                            Create account
                        </a>

                    @endauth

                </div>
            </div>
        </div>
    </nav>

    <!-- FLASH MESSAGES -->
    @include('partials.flash')

    <!-- MAIN CONTENT -->
    <main>
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="site-footer">

        <div class="container">

            <div class="row g-4 align-items-start">

                <div class="col-md-5">

                    <div class="ss-brand mb-2" style="font-size:1.15rem">
                        ShareShelf
                    </div>

                    <p class="mb-0">
                        A community platform for lending and borrowing things people only need now and then.
                        Less buying, less waste, more neighbours helping neighbours.
                    </p>

                </div>

                <div class="col-6 col-md-3 offset-md-1">

                    <div class="fw-semibold mb-2" style="color:var(--ss-ink)">
                        Explore
                    </div>

                    <div class="d-grid gap-1">

                        <a href="{{ route('items.index') }}">Browse items</a>

                        <a href="{{ route('home') }}#how">How it works</a>

                        @auth
                            <a href="{{ route('items.create') }}">List an item</a>
                        @else
                            <a href="{{ route('register') }}">Join ShareShelf</a>
                        @endauth

                    </div>
                </div>

                <div class="col-6 col-md-3">

                    <div class="fw-semibold mb-2" style="color:var(--ss-ink)">
                        Your account
                    </div>

                    <div class="d-grid gap-1">

                        @auth

                            <a href="{{ route('dashboard') }}">Dashboard</a>
                            <a href="{{ route('profile.edit') }}">Profile</a>

                        @else

                            <a href="{{ route('login') }}">Sign in</a>
                            <a href="{{ route('register') }}">Create account</a>

                        @endauth

                    </div>
                </div>

            </div>

            <div class="divider"></div>

            <div class="d-flex justify-content-between flex-wrap gap-2">

                <span>
                    &copy; {{ date('Y') }} ShareShelf. Web Engineering semester project.
                </span>

                <span>
                    Built with Laravel &amp; Bootstrap
                </span>

            </div>

        </div>
    </footer>

    <!-- LOCAL BOOTSTRAP JAVASCRIPT -->
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>

    <!-- CUSTOM SHARESHELF JAVASCRIPT -->
    <script src="{{ asset('js/shareshelf.js') }}"></script>

    @stack('scripts')

</body>
</html>
