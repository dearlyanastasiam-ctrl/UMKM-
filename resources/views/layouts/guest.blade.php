<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk - Keuangan UMKM')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/umkm.css') }}" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-center py-4" style="background: radial-gradient(circle at top left, #dcfce7 0%, #f4f7f5 48%, #e9f2ec 100%);">
<div class="container">
    <div class="row justify-content-center align-items-center g-4">
        <div class="col-md-7 col-lg-5">
            <div class="text-center mb-4">
                <span class="umkm-brand-badge mb-2" style="width: 54px; height: 54px; font-size: 1.5rem;">
                    <i class="bi bi-cash-coin"></i>
                </span>
                <h1 class="h4 fw-bold text-success mb-1">KeuanganUMKM</h1>
                <p class="text-muted small mb-0">Catat jualan, belanja harian, dan laporan untung rugi dengan mudah</p>
            </div>

            <div class="umkm-card p-4 p-md-5">
                @yield('content')
            </div>

            <div class="text-center mt-3 small text-muted">
                <i class="bi bi-shield-check text-success me-1"></i>
                Cocok untuk warung makan, toko, katering, jasa, dan berbagai usaha UMKM
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
