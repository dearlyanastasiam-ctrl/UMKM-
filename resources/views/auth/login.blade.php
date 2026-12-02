@extends('layouts.guest')

@section('title', 'Login Admin & Pemilik UMKM')

@section('content')
    <h2 class="h5 fw-bold mb-1">Masuk ke Akun Anda</h2>
    <p class="text-muted small mb-4">Kelola pemasukan, pengeluaran, produk, dan laporan laba rugi secara otomatis.</p>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   placeholder="nama@contoh.com" required autofocus autocomplete="username">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   placeholder="••••••••" required autocomplete="current-password">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
            </div>
            @if ($canResetPassword)
                <a href="{{ route('password.request') }}" class="small text-success text-decoration-none">Lupa kata sandi?</a>
            @endif
        </div>

        <button type="submit" class="btn btn-umkm w-100 fw-semibold py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
    </form>

    <div class="text-center mt-3 small text-muted">
        Belum punya akun UMKM?
        <a href="{{ route('register') }}" class="text-success fw-semibold text-decoration-none">Daftar Usaha Baru</a>
    </div>
@endsection
