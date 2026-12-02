@extends('layouts.guest')
@section('title', 'Konfirmasi Kata Sandi')
@section('content')
    <h2 class="h5 fw-bold mb-1">Konfirmasi Kata Sandi</h2>
    <p class="text-muted small mb-4">Masukkan kata sandi Anda untuk melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Kata Sandi</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-umkm w-100 fw-semibold">Konfirmasi</button>
    </form>
@endsection
