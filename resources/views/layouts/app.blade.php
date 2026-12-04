<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Keuangan UMKM')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/umkm.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name ?? 'U'))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<!-- Sidebar Desktop -->
<aside class="umkm-sidebar umkm-sidebar-desktop d-none d-lg-flex flex-column no-print">
    <div class="p-3 border-bottom d-flex align-items-center gap-2">
        <span class="umkm-brand-badge"><i class="bi bi-cash-coin"></i></span>
        <div class="min-w-0">
            <div class="fw-bold text-success lh-sm">KeuanganUMKM</div>
            <small class="text-muted d-block text-truncate" style="font-size: 0.74rem;">{{ $user->business_name ?: 'Manajemen Keuangan' }}</small>
        </div>
    </div>

    <div class="p-3 flex-grow-1 overflow-auto">
        <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Ringkasan</div>
        <nav class="d-flex flex-column gap-1 mb-3">
            <a href="{{ route('dashboard') }}" class="umkm-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Beranda
            </a>
            <a href="{{ route('reports.profit-loss') }}" class="umkm-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan Untung Rugi
            </a>
        </nav>

        <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Catat Harian</div>
        <nav class="d-flex flex-column gap-1 mb-3">
            <a href="{{ route('sales.index') }}" class="umkm-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <i class="bi bi-cart-check"></i> Catat Jualan
            </a>
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="umkm-nav-link {{ request()->routeIs('transactions.create') && request('type', 'expense') === 'expense' ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i> Catat Belanja &amp; Biaya
            </a>
            <a href="{{ route('transactions.index') }}" class="umkm-nav-link {{ request()->routeIs('transactions.index', 'transactions.edit') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Riwayat Kas Masuk &amp; Keluar
            </a>
        </nav>

        <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Data Usaha</div>
        <nav class="d-flex flex-column gap-1 mb-3">
            <a href="{{ route('products.index') }}" class="umkm-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Produk &amp; Harga
            </a>
            <a href="{{ route('categories.index') }}" class="umkm-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Kelompok Catatan
            </a>
        </nav>

        @if ($user->isAdmin())
            <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Administrasi</div>
            <nav class="d-flex flex-column gap-1">
                <a href="{{ route('users.index') }}" class="umkm-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Kelola Pengguna
                </a>
            </nav>
        @endif
    </div>

    <div class="p-3 border-top bg-light">
        <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark mb-2">
            <span class="rounded-circle bg-success text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; font-size: 0.82rem;">
                {{ $initials }}
            </span>
            <div class="min-w-0">
                <div class="fw-semibold text-truncate" style="font-size: 0.86rem;">{{ $user->name }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">{{ $user->isAdmin() ? 'Administrator' : 'Pemilik UMKM' }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </button>
        </form>
    </div>
</aside>

<!-- Sidebar Mobile Offcanvas -->
<div class="offcanvas offcanvas-start d-lg-none no-print" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header border-bottom">
        <div class="d-flex align-items-center gap-2">
            <span class="umkm-brand-badge"><i class="bi bi-cash-coin"></i></span>
            <div>
                <div class="fw-bold text-success lh-sm">KeuanganUMKM</div>
                <small class="text-muted" style="font-size: 0.74rem;">{{ $user->business_name ?: 'Manajemen Keuangan' }}</small>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <div>
            <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Ringkasan</div>
            <nav class="d-flex flex-column gap-1 mb-3">
                <a href="{{ route('dashboard') }}" class="umkm-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Beranda</a>
                <a href="{{ route('reports.profit-loss') }}" class="umkm-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Untung Rugi</a>
            </nav>

            <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Catat Harian</div>
            <nav class="d-flex flex-column gap-1 mb-3">
                <a href="{{ route('sales.index') }}" class="umkm-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}"><i class="bi bi-cart-check"></i> Catat Jualan</a>
                <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="umkm-nav-link {{ request()->routeIs('transactions.create') && request('type', 'expense') === 'expense' ? 'active' : '' }}"><i class="bi bi-receipt-cutoff"></i> Catat Belanja &amp; Biaya</a>
                <a href="{{ route('transactions.index') }}" class="umkm-nav-link {{ request()->routeIs('transactions.index', 'transactions.edit') ? 'active' : '' }}"><i class="bi bi-clock-history"></i> Riwayat Kas Masuk &amp; Keluar</a>
            </nav>

            <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Data Usaha</div>
            <nav class="d-flex flex-column gap-1 mb-3">
                <a href="{{ route('products.index') }}" class="umkm-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Produk &amp; Harga</a>
                <a href="{{ route('categories.index') }}" class="umkm-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}"><i class="bi bi-tags"></i> Kelompok Catatan</a>
            </nav>

            @if ($user->isAdmin())
                <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: .08em;">Administrasi</div>
                <nav class="d-flex flex-column gap-1">
                    <a href="{{ route('users.index') }}" class="umkm-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"><i class="bi bi-people"></i> Kelola Pengguna</a>
                </nav>
            @endif
        </div>
        <div class="pt-3 border-top">
            <a href="{{ route('profile.edit') }}" class="btn btn-outline-success btn-sm w-100 mb-2">Profil Usaha</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Keluar</button>
            </form>
        </div>
    </div>
</div>

<!-- Main Area -->
<div class="umkm-main min-vh-100 d-flex flex-column">
    <header class="umkm-topbar px-3 px-lg-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 no-print">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div>
                <h1 class="h5 mb-0 fw-bold text-dark">@yield('page-title', 'Beranda')</h1>
                @hasSection('page-subtitle')
                    <small class="text-muted">@yield('page-subtitle')</small>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @yield('page-actions')
        </div>
    </header>

    <main class="p-3 p-lg-4 flex-grow-1">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm no-print" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Periksa kembali input Anda:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between gap-2 no-print">
        <span>Sistem Informasi Keuangan UMKM · {{ $user->business_name ?: $user->name }}</span>
        <span>Pencatatan harian rapi, laporan untung rugi otomatis</span>
    </footer>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade no-print" id="umkmConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 48px; height: 48px;">
                    <i class="bi bi-exclamation-triangle fs-4"></i>
                </div>
                <h2 class="h6 fw-bold mb-2">Konfirmasi Tindakan</h2>
                <p class="small text-muted mb-4" id="umkmConfirmMessage">Yakin ingin melanjutkan?</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm flex-grow-1" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger btn-sm flex-grow-1" id="umkmConfirmOk">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/umkm.js') }}"></script>
@stack('scripts')
</body>
</html>
