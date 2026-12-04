@extends('layouts.app')

@section('title', 'Produk & Harga')
@section('page-title', 'Produk & Harga')
@section('page-subtitle', 'Kelola daftar produk/menu usaha, harga jual, dan modal per porsi/satuan')

@section('page-actions')
    <a href="{{ route('products.create') }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Produk
    </a>
@endsection

@section('content')
<div class="umkm-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Cari Produk / Kode SKU</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Contoh: Mie Ayam Special atau MIE-01">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-umkm btn-sm flex-grow-1"><i class="bi bi-search me-1"></i> Cari</button>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="umkm-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Produk</th>
                    <th>Kode SKU</th>
                    <th>Satuan</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-end">Modal / HPP</th>
                    <th class="text-end">Untung / Satuan</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php
                        $profit = $p->price - $p->cost_price;
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold text-dark">{{ $p->name }}</div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                @if ($p->category)
                                    <span class="badge bg-green-soft">{{ $p->category }}</span>
                                @endif
                                @if ($p->description)
                                    <small class="text-muted">{{ $p->description }}</small>
                                @endif
                            </div>
                        </td>
                        <td class="text-muted">{{ $p->sku ?: '–' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $p->unit ?: 'porsi' }}</span></td>
                        <td class="text-end fw-semibold text-success">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                        <td class="text-end text-muted">
                            @if ($p->cost_price > 0)
                                Rp {{ number_format($p->cost_price, 0, ',', '.') }}
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">Belum diisi</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">
                            @if ($p->cost_price > 0)
                                Rp {{ number_format($profit, 0, ',', '.') }}
                            @else
                                –
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $p->is_active ? 'bg-green-soft' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            <a href="{{ route('products.edit', $p) }}" class="btn btn-outline-success btn-sm py-0 px-2">Ubah</a>
                            <form method="POST" action="{{ route('products.destroy', $p) }}" class="d-inline" data-confirm="Hapus produk {{ $p->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">Belum ada produk. Klik "Tambah Produk" untuk mulai menambahkan produk usaha Anda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($products->hasPages())
    <div class="mt-3">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection
