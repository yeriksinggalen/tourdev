<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TOURDEV — Tourism Product Development Platform')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tourdev.css') }}">
    @stack('styles')
</head>
<body>
<div class="d-flex min-vh-100">
    @auth
        <aside class="td-sidebar d-flex flex-column p-3">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white mb-4 px-1">
                <span class="td-brand-badge">TD</span>
                <div>
                    <div class="fw-bold lh-1" style="letter-spacing: 0.03em;">TOURDEV</div>
                    <small class="text-secondary" style="font-size: 0.72rem;">Product Development</small>
                </div>
            </a>

            <a href="{{ route('profile.show') }}" class="mb-3 px-2 py-2 rounded-3 text-decoration-none text-white d-block" style="background: rgba(255,255,255,0.06);">
                <div class="small fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="badge bg-warning-subtle text-warning-emphasis" style="font-size: 0.7rem;">
                        {{ auth()->user()->role?->name }}
                    </span>
                    <span class="small text-secondary font-monospace">{{ '@' . auth()->user()->username }}</span>
                </div>
            </a>

            <nav class="nav flex-column gap-1 flex-grow-1" aria-label="Menu Utama">
                <a href="{{ route('dashboard') }}" class="td-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('products.index') }}" class="td-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <i class="bi bi-compass-fill"></i>
                    <span>Produk Wisata</span>
                </a>
                <a href="{{ route('respondent.entry') }}" class="td-nav-link {{ request()->routeIs('respondent.*') ? 'active' : '' }}">
                    <i class="bi bi-ui-checks-grid"></i>
                    <span>Portal Responden</span>
                </a>
                <a href="{{ route('profile.show') }}" class="td-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="bi bi-person-gear"></i>
                    <span>Profil &amp; Keamanan</span>
                </a>

                @if(auth()->user()->isAdmin())
                    <div class="text-uppercase text-secondary fw-bold mt-3 mb-1 px-2" style="font-size: 0.7rem; letter-spacing: 0.06em;">
                        Administrasi
                    </div>
                    <a href="{{ route('admin.users') }}" class="td-nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                        <i class="bi bi-people-fill"></i>
                        <span>Akun &amp; Penugasan</span>
                    </a>
                    <a href="{{ route('admin.masters') }}" class="td-nav-link {{ request()->routeIs('admin.masters') ? 'active' : '' }}">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>Master Destinasi</span>
                    </a>
                    <a href="{{ route('admin.parameters') }}" class="td-nav-link {{ request()->routeIs('admin.parameters') ? 'active' : '' }}">
                        <i class="bi bi-sliders"></i>
                        <span>Parameter &amp; Audit</span>
                    </a>
                @endif
            </nav>

            <div class="border-top border-secondary border-opacity-25 pt-3 mt-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>
    @endauth

    <div class="flex-grow-1 d-flex flex-column min-w-0">
        @auth
            <header class="td-topbar bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka Menu">
                        <i class="bi bi-list"></i>
                    </button>
                    <span class="td-sim-pill">
                        <i class="bi bi-shield-check"></i>
                        <span>TOURDEV • Product Lifecycle &amp; Readiness</span>
                    </span>
                </div>
                <div class="d-flex align-items-center gap-3 small text-muted">
                    <a href="{{ route('profile.show') }}" class="d-none d-md-inline text-decoration-none text-muted">
                        <strong class="text-dark">{{ auth()->user()->name }}</strong> ({{ auth()->user()->role?->name }})
                    </a>
                    <a href="{{ route('products.index') }}" class="btn btn-sm btn-td-outline">
                        <i class="bi bi-layers me-1"></i>Katalog Produk
                    </a>
                </div>
            </header>

            <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
                <div class="offcanvas-header border-bottom border-secondary">
                    <h5 class="offcanvas-title fw-bold" id="mobileSidebarLabel">TOURDEV</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column gap-2">
                    <a href="{{ route('dashboard') }}" class="td-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i>Dashboard</a>
                    <a href="{{ route('products.index') }}" class="td-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}"><i class="bi bi-compass-fill"></i>Produk Wisata</a>
                    <a href="{{ route('respondent.entry') }}" class="td-nav-link"><i class="bi bi-ui-checks-grid"></i>Portal Responden</a>
                    <a href="{{ route('profile.show') }}" class="td-nav-link"><i class="bi bi-person-gear"></i>Profil &amp; Keamanan</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.users') }}" class="td-nav-link"><i class="bi bi-people-fill"></i>Akun &amp; Penugasan</a>
                        <a href="{{ route('admin.masters') }}" class="td-nav-link"><i class="bi bi-geo-alt-fill"></i>Master Destinasi</a>
                        <a href="{{ route('admin.parameters') }}" class="td-nav-link"><i class="bi bi-sliders"></i>Parameter &amp; Audit</a>
                    @endif
                </div>
            </div>
        @endauth

        <main class="flex-grow-1 p-3 p-lg-4">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>{{ session('status') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa input atau aturan sistem:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 border-top bg-white small text-muted d-flex flex-wrap justify-content-between gap-2 no-print">
            <span>TOURDEV • Tourism Product Development System</span>
            <span>Sistem Perancangan Produk, Audit Kesiapan &amp; Uji Pasar Wisata</span>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@stack('scripts')
</body>
</html>
