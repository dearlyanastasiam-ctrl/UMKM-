<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('umkm.name'))</title>
    <meta name="description" content="{{ config('umkm.tagline') }}">
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark navbar-glass sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <img src="{{ asset('images/logo.svg') }}" alt="Logo {{ config('umkm.name') }}">
            <span class="brand-font fw-bold">{{ config('umkm.short') }}</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-1 mt-2 mt-md-0">
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('home')]) href="{{ route('home') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#tentang">Tentang Kami</a></li>
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('products.*')]) href="{{ route('products.index') }}">Produk</a></li>
                <li class="nav-item ms-md-2">
                    @auth
                        <a class="btn btn-sm btn-light rounded-pill px-3" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Panel Admin</a>
                    @else
                        <a class="btn btn-sm btn-outline-light rounded-pill px-3" href="{{ route('login') }}"><i class="bi bi-person"></i> Login Admin</a>
                    @endauth
                </li>
            </ul>
        </div>
    </div>
</nav>

<main>@yield('content')</main>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="{{ asset('images/logo.svg') }}" alt="Logo" style="height:44px">
                    <strong class="brand-font fs-5 text-white">{{ config('umkm.name') }}</strong>
                </div>
                <p class="small mb-0">{{ config('umkm.tagline') }}.</p>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="text-white">Menu</h6>
                <ul class="list-unstyled small mb-0">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('home') }}#tentang">Tentang Kami</a></li>
                    <li><a href="{{ route('products.index') }}">Produk</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h6 class="text-white">Kontak</h6>
                <ul class="list-unstyled small mb-0">
                    <li><i class="bi bi-geo-alt"></i> {{ config('umkm.address') }}</li>
                    <li><i class="bi bi-envelope"></i> <a href="mailto:{{ config('umkm.email') }}">{{ config('umkm.email') }}</a></li>
                    <li><i class="bi bi-whatsapp"></i> <a href="https://wa.me/{{ config('umkm.phone') }}" target="_blank" rel="noopener">+{{ config('umkm.phone') }}</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary mt-4">
        <p class="small text-center mb-0">&copy; {{ date('Y') }} {{ config('umkm.name') }}. Semua hak dilindungi.</p>
    </div>
</footer>

<a class="wa-float" href="https://wa.me/{{ config('umkm.phone') }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp"><i class="bi bi-whatsapp"></i></a>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
