@extends('layouts.app')

@section('title', 'Catat Jualan')
@section('page-title', 'Catat Jualan')
@section('page-subtitle', 'Setiap penjualan otomatis tercatat sebagai pemasukan di laporan laba rugi')

@section('page-actions')
    <a href="{{ route('sales.create') }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-cart-plus me-1"></i> Catat Penjualan Baru
    </a>
@endsection

@section('content')
<div class="umkm-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('sales.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Cari Produk / Pembeli</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Contoh: Mie Ayam atau Pelanggan">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-umkm btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="umkm-card p-3 mb-3 d-flex justify-content-between align-items-center bg-green-soft border-green-soft">
    <span class="small fw-semibold">Total Penjualan Sesuai Filter:</span>
    <span class="h6 fw-bold mb-0 text-success">Rp {{ number_format($totalSalesAmount, 0, ',', '.') }}</span>
</div>

<div class="umkm-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Rincian Produk Terjual</th>
                    <th>Pembeli / Catatan</th>
                    @if (auth()->user()->isAdmin())
                        <th>UMKM</th>
                    @endif
                    <th class="text-end">Total Penjualan</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $s)
                    <tr>
                        <td class="ps-4 text-muted text-nowrap">{{ $s->date->format('d M Y') }}</td>
                        <td>
                            @foreach ($s->items as $item)
                                <span class="badge bg-light text-dark border me-1 mb-1">
                                    {{ $item->quantity }}× {{ $item->product_name }} (@ Rp {{ number_format($item->unit_price, 0, ',', '.') }})
                                </span>
                            @endforeach
                        </td>
                        <td class="text-muted">{{ $s->buyer ?: '–' }}</td>
                        @if (auth()->user()->isAdmin())
                            <td class="text-muted">{{ $s->user->business_name ?: $s->user->name }}</td>
                        @endif
                        <td class="text-end fw-bold text-success text-nowrap">Rp {{ number_format($s->total_amount, 0, ',', '.') }}</td>
                        <td class="text-end pe-4 text-nowrap">
                            <a href="{{ route('sales.edit', $s) }}" class="btn btn-outline-success btn-sm py-0 px-2">Ubah</a>
                            <form method="POST" action="{{ route('sales.destroy', $s) }}" class="d-inline" data-confirm="Hapus penjualan ini? Transaksi pemasukannya juga akan terhapus.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-muted py-5">Belum ada penjualan tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($sales->hasPages())
    <div class="mt-3">
        {{ $sales->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection
