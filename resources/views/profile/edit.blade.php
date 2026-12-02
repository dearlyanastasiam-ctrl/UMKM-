@extends('layouts.app')

@section('title', 'Profil Usaha & Akun')
@section('page-title', 'Profil Usaha & Akun')
@section('page-subtitle', 'Kelola identitas pemilik usaha, nama UMKM, dan keamanan akun')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="umkm-card p-4">
            <h2 class="h6 fw-bold mb-3">Informasi Profil &amp; Usaha</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Usaha UMKM</label>
                    <input type="text" name="business_name" value="{{ old('business_name', $user->business_name) }}" class="form-control" placeholder="Contoh: Warung Mie Ayam Sari">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-umkm">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="umkm-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Ubah Kata Sandi</h2>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Baru</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-outline-success">Perbarui Kata Sandi</button>
            </form>
        </div>

        <div class="umkm-card p-4 border-danger-subtle">
            <h2 class="h6 fw-bold text-danger mb-2">Hapus Akun</h2>
            <p class="small text-muted mb-3">Tindakan ini permanen dan akan menghapus seluruh data transaksi serta produk Anda.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" data-confirm="Yakin ingin menghapus akun ini secara permanen?">
                @csrf
                @method('DELETE')
                <div class="input-group">
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Masukkan kata sandi untuk konfirmasi" required>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
