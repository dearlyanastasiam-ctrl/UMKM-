<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') - {{ config('umkm.short') }}</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    <style>
        body{background:#f6f1ea}
        .thumb{width:56px;height:56px;object-fit:cover;border-radius:8px}
        .thumb-ph{width:56px;height:56px;border-radius:8px;background:var(--brand-soft);display:flex;align-items:center;justify-content:center;color:var(--brand)}
        .stat-card{border:0;border-radius:1rem;box-shadow:0 6px 20px rgba(74,51,36,.08)}
        .card{border:0;border-radius:1rem;box-shadow:0 6px 20px rgba(74,51,36,.06)}
    </style>
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark navbar-glass">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('images/logo.svg') }}" alt="Logo" style="height:36px"> <span class="brand-font">Panel Admin</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto mt-2 mt-md-0">
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('admin.products.*')]) href="{{ route('admin.products.index') }}"><i class="bi bi-box-seam"></i> Produk</a></li>
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('admin.categories.*')]) href="{{ route('admin.categories.index') }}"><i class="bi bi-tags"></i> Kategori</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Lihat Website</a></li>
            </ul>
            <form method="POST" action="{{ route('logout') }}" class="mt-2 mt-md-0">@csrf
                <button class="btn btn-sm btn-outline-light rounded-pill px-3"><i class="bi bi-box-arrow-right"></i> Keluar ({{ auth()->user()->name }})</button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-4">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if ($errors->has('category'))
        <div class="alert alert-danger">{{ $errors->first('category') }}</div>
    @endif
    @yield('content')
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
