@extends('layouts.guest')

@section('title', 'Daftar Akun UMKM')

@section('content')
    <h2 class="h5 fw-bold mb-1">Daftarkan Usaha UMKM</h2>
    <p class="text-muted small mb-4">Sistem dapat digunakan untuk warung makan, mie ayam, toko, jasa, maupun jenis UMKM lainnya.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label small fw-semibold">Nama Pemilik</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="business_name" class="form-label small fw-semibold">Nama Usaha</label>
            <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" class="form-control @error('business_name') is-invalid @enderror" placeholder="Contoh: Warung Mie Ayam Sari">
            @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-umkm w-100 fw-semibold py-2">Daftar Sekarang</button>
    </form>

    <div class="text-center mt-3 small text-muted">
        Sudah punya akun? <a href="{{ route('login') }}" class="text-success fw-semibold text-decoration-none">Masuk di sini</a>
    </div>
@endsection
