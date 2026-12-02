@extends('layouts.guest')
@section('title', 'Verifikasi Email')
@section('content')
    <h2 class="h5 fw-bold mb-2">Verifikasi Email</h2>
    <p class="text-muted small mb-3">Silakan periksa email Anda untuk memverifikasi akun.</p>
    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success small">Tautan verifikasi baru telah dikirim ke email Anda.</div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-umkm btn-sm">Kirim Ulang Verifikasi</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="d-inline ms-2">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm">Keluar</button>
    </form>
@endsection
