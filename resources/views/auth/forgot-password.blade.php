@extends('layouts.guest')
@section('title', 'Lupa Kata Sandi')
@section('content')
    <h2 class="h5 fw-bold mb-1">Reset Kata Sandi</h2>
    <p class="text-muted small mb-4">Masukkan email akun Anda untuk menerima tautan reset kata sandi.</p>
    @if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-umkm w-100 fw-semibold">Kirim Tautan Reset</button>
    </form>
    <div class="text-center mt-3 small"><a href="{{ route('login') }}" class="text-success text-decoration-none">Kembali ke Login</a></div>
@endsection
