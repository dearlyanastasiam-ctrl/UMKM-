@extends('layouts.app')

@php
    $editing = (bool) $sale;
    $existingItems = old('items', $sale ? $sale->items->map(fn ($i) => [
        'product_id' => $i->product_id,
        'quantity' => $i->quantity,
        'unit_price' => $i->unit_price,
    ])->toArray() : [['product_id' => '', 'quantity' => 1, 'unit_price' => '']]);
@endphp

@section('title', $editing ? 'Ubah Penjualan' : 'Catat Penjualan')
@section('page-title', $editing ? 'Ubah Pencatatan Penjualan' : 'Catat Penjualan Baru')
@section('page-subtitle', 'Pilih produk, jumlah terjual, dan harga jual — total dihitung otomatis')

@section('page-actions')
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('content')
@if ($products->isEmpty())
    <div class="alert alert-warning border-0 shadow-sm mb-3">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Belum ada produk aktif. <a href="{{ route('products.create') }}" class="alert-link">Tambahkan produk terlebih dahulu</a> sebelum mencatat penjualan.
    </div>
@endif

<form method="POST" action="{{ $editing ? route('sales.update', $sale) : route('sales.store') }}" class="umkm-card p-4">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Penjualan <span class="text-danger">*</span></label>
            <input type="date" name="date" value="{{ old('date', $sale?->date?->format('Y-m-d') ?? now()->toDateString()) }}" class="form-control" required>
        </div>
        <div class="col-md-8">
            <label class="form-label small fw-semibold">Nama Pembeli / Catatan (Opsional)</label>
            <input type="text" name="buyer" value="{{ old('buyer', $sale?->buyer) }}" class="form-control" placeholder="Contoh: Pelanggan Dine-In, GoFood, atau Acara Kantor">
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 fw-bold mb-0">Daftar Produk Terjual</h2>
        <button type="button" id="addSaleRowBtn" class="btn btn-outline-success btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Tambah Baris Produk
        </button>
    </div>

    <div id="saleItemsContainer" class="d-flex flex-column gap-2 mb-4">
        @foreach ($existingItems as $idx => $item)
            <div class="sale-row border rounded-3 p-3 bg-light">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small text-muted mb-1">Nama Produk</label>
                        <select name="items[{{ $idx }}][product_id]" class="form-select form-select-sm product-select" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-cost="{{ $p->cost_price }}" data-unit="{{ $p->unit }}" @selected(($item['product_id'] ?? '') == $p->id)>
                                    {{ $p->name }} (Rp {{ number_format($p->price, 0, ',', '.') }} / {{ $p->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small text-muted mb-1">Jumlah Terjual</label>
                        <input type="number" min="1" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="form-control form-control-sm qty-input" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small text-muted mb-1">Harga Jual (Rp)</label>
                        <input type="number" min="1" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}" class="form-control form-control-sm price-input" required>
                    </div>
                    <div class="col-md-2 text-end">
                        <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn w-100">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </div>
                </div>
                <div class="mt-2 small text-muted row-summary">
                    Subtotal: <strong class="text-dark subtotal-label">Rp 0</strong>
                    <span class="ms-2 cost-info"></span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="p-3 rounded-3 bg-green-soft border border-green-soft d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Total Pemasukan Penjualan</span>
                <span id="grandTotalSales" class="h4 fw-bold text-success mb-0">Rp 0</span>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                <span class="small text-muted">Estimasi Modal &amp; Untung Produk:</span>
                <span id="grandProfitSales" class="fw-bold text-dark">Rp 0</span>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-umkm px-4">
            <i class="bi bi-check-circle me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Penjualan' }}
        </button>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<template id="saleRowTemplate">
    <div class="sale-row border rounded-3 p-3 bg-light">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Nama Produk</label>
                <select name="items[__INDEX__][product_id]" class="form-select form-select-sm product-select" required>
                    <option value="">-- Pilih Produk --</option>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-cost="{{ $p->cost_price }}" data-unit="{{ $p->unit }}">
                            {{ $p->name }} (Rp {{ number_format($p->price, 0, ',', '.') }} / {{ $p->unit }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Jumlah Terjual</label>
                <input type="number" min="1" name="items[__INDEX__][quantity]" value="1" class="form-control form-control-sm qty-input" required>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Harga Jual (Rp)</label>
                <input type="number" min="1" name="items[__INDEX__][unit_price]" value="" class="form-control form-control-sm price-input" required>
            </div>
            <div class="col-md-2 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn w-100">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>
        </div>
        <div class="mt-2 small text-muted row-summary">
            Subtotal: <strong class="text-dark subtotal-label">Rp 0</strong>
            <span class="ms-2 cost-info"></span>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('saleItemsContainer');
    const template = document.getElementById('saleRowTemplate').innerHTML;
    let nextIndex = container.querySelectorAll('.sale-row').length;

    function recalcAll() {
        let total = 0;
        let totalCost = 0;

        const rows = container.querySelectorAll('.sale-row');
        rows.forEach(function (row) {
            const select = row.querySelector('.product-select');
            const selected = select.options[select.selectedIndex];
            const qty = Number(row.querySelector('.qty-input').value) || 0;
            const price = Number(row.querySelector('.price-input').value) || 0;
            const costUnit = Number(selected?.dataset.cost || 0);
            const sub = qty * price;
            const subCost = qty * costUnit;

            total += sub;
            totalCost += subCost;

            row.querySelector('.subtotal-label').textContent = window.formatRupiah(sub);
            const costInfo = row.querySelector('.cost-info');
            if (costUnit > 0) {
                const prof = sub - subCost;
                costInfo.innerHTML = '· Modal: ' + window.formatRupiah(subCost) + ' · Untung: <strong class="' + (prof >= 0 ? 'text-success' : 'text-danger') + '">' + window.formatRupiah(prof) + '</strong>';
            } else {
                costInfo.textContent = '';
            }

            row.querySelector('.remove-row-btn').disabled = rows.length === 1;
        });

        document.getElementById('grandTotalSales').textContent = window.formatRupiah(total);
        const netProd = total - totalCost;
        document.getElementById('grandProfitSales').innerHTML = totalCost > 0
            ? 'Modal ' + window.formatRupiah(totalCost) + ' · Untung <span class="' + (netProd >= 0 ? 'text-success' : 'text-danger') + '">' + window.formatRupiah(netProd) + '</span>'
            : window.formatRupiah(total);
    }

    function bindRow(row) {
        const select = row.querySelector('.product-select');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const removeBtn = row.querySelector('.remove-row-btn');

        select.addEventListener('change', function () {
            const selected = select.options[select.selectedIndex];
            if (selected && selected.dataset.price) {
                priceInput.value = selected.dataset.price;
            }
            recalcAll();
        });
        qtyInput.addEventListener('input', recalcAll);
        priceInput.addEventListener('input', recalcAll);
        removeBtn.addEventListener('click', function () {
            if (container.querySelectorAll('.sale-row').length > 1) {
                row.remove();
                recalcAll();
            }
        });
    }

    container.querySelectorAll('.sale-row').forEach(bindRow);
    document.getElementById('addSaleRowBtn').addEventListener('click', function () {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = template.replaceAll('__INDEX__', nextIndex++);
        const newRow = wrapper.firstElementChild;
        container.appendChild(newRow);
        bindRow(newRow);
        recalcAll();
    });

    recalcAll();
});
</script>
@endpush
