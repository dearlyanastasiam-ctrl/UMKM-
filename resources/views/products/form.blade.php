@extends('layouts.app')

@php $editing = (bool) $product; @endphp

@section('title', $editing ? 'Ubah Produk' : 'Tambah Produk')
@section('page-title', $editing ? 'Ubah Produk' : 'Tambah Produk')
@section('page-subtitle', 'Isi informasi produk, harga jual, dan modal per porsi/satuan (tanpa perlu resep)')

@section('page-actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="umkm-card p-4">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $product?->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: Mie Ayam Reguler" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode SKU (Opsional)</label>
                    <input type="text" name="sku" value="{{ old('sku', $product?->sku) }}" class="form-control @error('sku') is-invalid @enderror" placeholder="MIE-01">
                    @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Satuan Produk <span class="text-danger">*</span></label>
                    @php $unitVal = old('unit', $product?->unit ?? 'porsi'); @endphp
                    <select name="unit" class="form-select @error('unit') is-invalid @enderror" required>
                        @foreach (['porsi', 'gelas', 'mangkok', 'pcs', 'bungkus', 'paket', 'kg', 'liter', 'kotak'] as $u)
                            <option value="{{ $u }}" @selected($unitVal === $u)>{{ ucfirst($u) }}</option>
                        @endforeach
                    </select>
                    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Harga Jual / Satuan (Rp) <span class="text-danger">*</span></label>
                    <input type="number" id="priceInput" name="price" min="0" value="{{ old('price', $product?->price) }}" class="form-control @error('price') is-invalid @enderror" placeholder="15000" required>
                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Modal / HPP per Porsi (Rp)</label>
                    <input type="number" id="costInput" name="cost_price" min="0" value="{{ old('cost_price', $product?->cost_price ?? 0) }}" class="form-control @error('cost_price') is-invalid @enderror" placeholder="8500">
                    @error('cost_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <div class="p-3 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                        <span class="text-muted">Simulasi Keuntungan per Porsi/Satuan:</span>
                        <div class="d-flex gap-3">
                            <span>Harga Jual: <strong id="simPrice">Rp 0</strong></span>
                            <span>Modal: <strong id="simCost">Rp 0</strong></span>
                            <span>Untung/Rugi: <strong id="simProfit" class="text-success">Rp 0</strong></span>
                            <span>Margin: <strong id="simMargin">0%</strong></span>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Keterangan (Opsional)</label>
                    <input type="text" name="description" value="{{ old('description', $product?->description) }}" class="form-control" placeholder="Deskripsi singkat produk">
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" id="isActive" class="form-check-input" @checked(old('is_active', $product?->is_active ?? true))>
                        <label for="isActive" class="form-check-label small">Produk aktif (dapat dipilih saat mencatat penjualan)</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-umkm px-4">
                    <i class="bi bi-save me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Produk' }}
                </button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const priceInput = document.getElementById('priceInput');
    const costInput = document.getElementById('costInput');

    function updateSim() {
        const price = Number(priceInput.value) || 0;
        const cost = Number(costInput.value) || 0;
        const profit = price - cost;
        const margin = price > 0 ? ((profit / price) * 100).toFixed(1) : '0';

        document.getElementById('simPrice').textContent = window.formatRupiah(price);
        document.getElementById('simCost').textContent = window.formatRupiah(cost);
        const profitEl = document.getElementById('simProfit');
        profitEl.textContent = window.formatRupiah(profit);
        profitEl.className = profit >= 0 ? 'text-success' : 'text-danger';
        document.getElementById('simMargin').textContent = margin + '%';
    }

    priceInput.addEventListener('input', updateSim);
    costInput.addEventListener('input', updateSim);
    updateSim();
});
</script>
@endpush
