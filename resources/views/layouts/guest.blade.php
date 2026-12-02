<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk - Keuangan UMKM')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/umkm.css') }}" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-center py-4" style="background: linear-gradient(135deg, #e8f5ee 0%, #f4f6f5 55%, #e9ecef 100%);">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="text-center mb-4">
                <span class="umkm-brand-badge mb-2" style="width: 52px; height: 52px; font-size: 1.5rem;">
                    <i class="bi bi-cash-coin"></i>
                </span>
                <h1 class="h4 fw-bold text-success mb-1">KeuanganUMKM</h1>
                <p class="text-muted small mb-0">Sistem Informasi Pengelolaan Keuangan &amp; Laba Rugi UMKM</p>
            </div>

            <div class="umkm-card p-4 p-md-5">
                @yield('content')
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
