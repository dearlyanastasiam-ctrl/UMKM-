@extends('layouts.app')

@php
    $editing = (bool) $product;
    $categoryValue = old('category', $product?->category ?? '');
    $productUnits = ['porsi', 'gelas', 'mangkok', 'pcs', 'bungkus', 'paket', 'kg', 'liter', 'kotak', 'buah'];
    $ingredientUnits = ['kg', 'gram', 'liter', 'ml', 'pcs', 'butir', 'sdm', 'sdt', 'ons', 'bungkus', 'pack', 'ikat', 'batang', 'lembar', 'porsi', 'gelas'];
    $existingIngredients = old('ingredients', $product?->ingredients?->map(fn ($i) => [
        'name' => $i->name,
        'quantity' => $i->quantity,
        'unit' => $i->unit,
        'unit_price' => $i->unit_price,
    ])->toArray() ?? []);

    if (! is_array($existingIngredients) || count($existingIngredients) === 0) {
        $existingIngredients = [['name' => '', 'quantity' => '', 'unit' => 'kg', 'unit_price' => '']];
    }

    $fallbackHpp = (int) old('cost_price', $product?->cost_price ?? 0);
    $validInitialRows = collect($existingIngredients)->filter(
        fn ($i) => filled($i['name'] ?? null) && (float) ($i['quantity'] ?? 0) > 0
    );
    $initialTotal = (int) $validInitialRows->sum(
        fn ($i) => round((float) ($i['quantity'] ?? 0) * (int) ($i['unit_price'] ?? 0))
    );
    $hasInitialIngredients = $validInitialRows->isNotEmpty();
    $initialHpp = $hasInitialIngredients ? $initialTotal : $fallbackHpp;
@endphp

@section('title', $editing ? 'Ubah Produk' : 'Tambah Produk')
@section('page-title', $editing ? 'Ubah Produk' : 'Tambah Produk')
@section('page-subtitle', 'Lengkapi kategori, nama produk, dan bahan-bahan untuk menghitung HPP otomatis')

@section('page-actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Produk
    </a>
@endsection

@section('content')
<div class="pf-wrap">
    <form method="POST"
          action="{{ $editing ? route('products.update', $product) : route('products.store') }}"
          class="umkm-card pf-card"
          id="productForm">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <input type="hidden" name="cost_price" id="costPriceInput" value="{{ $initialHpp }}">

        <div class="pf-hero">
            <div class="d-flex align-items-start gap-3">
                <span class="pf-hero-icon"><i class="bi bi-box-seam"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="pf-eyebrow">{{ $editing ? 'Perbarui Data Produk' : 'Produk Baru' }}</div>
                    <h2 class="pf-title">{{ $editing ? 'Perbarui produk & harga' : 'Tambahkan produk baru' }}</h2>
                    <p class="pf-subtitle mb-0">Isi kategori dan nama produk, lalu masukkan bahan-bahan untuk menghitung total biaya dan HPP secara otomatis.</p>
                </div>
                <span class="pf-badge d-none d-md-inline-flex">
                    <i class="bi bi-calculator"></i> HPP otomatis
                </span>
            </div>
        </div>

        <div class="pf-content">
            {{-- 1. Informasi produk --}}
            <section class="pf-section">
                <div class="pf-section-head">
                    <span class="pf-step">1</span>
                    <div>
                        <h3>Informasi Produk</h3>
                        <p>Pilih kategori terlebih dahulu, kemudian isi nama dan detail produk.</p>
                    </div>
                </div>

                <div class="row g-3 g-md-4">
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold">Kategori Produk <span class="text-danger">*</span></label>
                        <div class="input-group pf-input-group">
                            <span class="input-group-text"><i class="bi bi-grid"></i></span>
                            <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($productCategories as $category)
                                    <option value="{{ $category }}" @selected($categoryValue === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('category')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        <div class="form-text">Contoh: Makanan untuk produk Nastar.</div>
                    </div>

                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $product?->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Contoh: Nastar" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold">Kode SKU <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="sku" value="{{ old('sku', $product?->sku) }}"
                               class="form-control @error('sku') is-invalid @enderror"
                               placeholder="Contoh: NSR-01">
                        @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Satuan Produk <span class="text-danger">*</span></label>
                        @php $unitVal = old('unit', $product?->unit ?? 'porsi'); @endphp
                        <select name="unit" class="form-select @error('unit') is-invalid @enderror" required>
                            @foreach ($productUnits as $u)
                                <option value="{{ $u }}" @selected($unitVal === $u)>{{ ucfirst($u) }}</option>
                            @endforeach
                        </select>
                        @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Harga Jual / Satuan (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group pf-input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="priceInput" name="price" min="0" step="1"
                                   value="{{ old('price', $product?->price) }}"
                                   class="form-control @error('price') is-invalid @enderror"
                                   placeholder="Contoh: 75000" required>
                        </div>
                        @error('price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="description" value="{{ old('description', $product?->description) }}"
                               class="form-control @error('description') is-invalid @enderror"
                               placeholder="Contoh: Nastar premium isi selai nanas, kemasan toples 500 gram">
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch pf-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" id="isActive"
                                   class="form-check-input" @checked(old('is_active', $product?->is_active ?? true))>
                            <label for="isActive" class="form-check-label small">
                                Produk aktif — dapat dipilih saat mencatat penjualan
                            </label>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. Bahan-bahan --}}
            <section class="pf-section">
                <div class="pf-section-head pf-section-head-split">
                    <div class="d-flex align-items-start gap-2">
                        <span class="pf-step">2</span>
                        <div>
                            <h3>Bahan-Bahan Produk</h3>
                            <p>Masukkan bahan yang digunakan. Total biaya dihitung otomatis dari jumlah × harga satuan.</p>
                        </div>
                    </div>
                    <button type="button" id="addIngredientBtn" class="btn btn-umkm btn-sm pf-add-btn">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Bahan
                    </button>
                </div>

                <div class="pf-table-card">
                    <div class="table-responsive">
                        <table class="table align-middle pf-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Nama Bahan</th>
                                    <th>Jumlah Kebutuhan</th>
                                    <th>Satuan</th>
                                    <th>Harga Satuan</th>
                                    <th class="text-end">Total Biaya</th>
                                    <th class="text-center pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="ingredientsBody">
                                @foreach ($existingIngredients as $i => $item)
                                    <tr class="pf-ingredient-row" data-index="{{ $i }}">
                                        <td data-label="Nama Bahan" class="ps-3">
                                            <input type="text" name="ingredients[{{ $i }}][name]"
                                                   value="{{ old("ingredients.{$i}.name", $item['name'] ?? '') }}"
                                                   class="form-control form-control-sm ingredient-name @error("ingredients.{$i}.name") is-invalid @enderror"
                                                   placeholder="Contoh: Tepung terigu">
                                            @error("ingredients.{$i}.name")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </td>
                                        <td data-label="Jumlah Kebutuhan">
                                            <input type="number" name="ingredients[{{ $i }}][quantity]"
                                                   value="{{ old("ingredients.{$i}.quantity", $item['quantity'] ?? '') }}"
                                                   min="0" step="0.001"
                                                   class="form-control form-control-sm ingredient-qty @error("ingredients.{$i}.quantity") is-invalid @enderror"
                                                   placeholder="0">
                                            @error("ingredients.{$i}.quantity")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </td>
                                        <td data-label="Satuan">
                                            <select name="ingredients[{{ $i }}][unit]" class="form-select form-select-sm ingredient-unit">
                                                @foreach ($ingredientUnits as $u)
                                                    <option value="{{ $u }}" @selected(old("ingredients.{$i}.unit", $item['unit'] ?? 'kg') === $u)>{{ $u }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td data-label="Harga Satuan">
                                            <div class="input-group input-group-sm pf-price-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" name="ingredients[{{ $i }}][unit_price]"
                                                       value="{{ old("ingredients.{$i}.unit_price", $item['unit_price'] ?? '') }}"
                                                       min="0" step="1"
                                                       class="form-control ingredient-price @error("ingredients.{$i}.unit_price") is-invalid @enderror"
                                                       placeholder="0">
                                            </div>
                                            @error("ingredients.{$i}.unit_price")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </td>
                                        <td data-label="Total Biaya" class="text-end pf-total-cell">
                                            <span class="pf-line-total ingredient-subtotal">Rp 0</span>
                                        </td>
                                        <td data-label="Aksi" class="text-center pe-3 pf-td-actions">
                                            <button type="button" class="btn btn-outline-danger btn-sm pf-delete-btn remove-ingredient" title="Hapus bahan">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div id="ingredientsEmpty" class="pf-empty d-none">
                        <i class="bi bi-basket"></i>
                        <span>Belum ada bahan. Klik <strong>Tambah Bahan</strong> untuk mulai mengisi.</span>
                    </div>
                </div>

                <p class="pf-hint mb-0">
                    <i class="bi bi-info-circle"></i>
                    Baris bahan yang kosong tidak akan disimpan. HPP produk dihitung dari seluruh bahan yang diisi.
                </p>
            </section>

            {{-- 3. Ringkasan biaya --}}
            <section class="pf-section pf-summary-section">
                <div class="pf-summary">
                    <div class="pf-summary-copy">
                        <span class="pf-summary-eyebrow"><i class="bi bi-calculator"></i> Ringkasan Biaya</span>
                        <h3>HPP produk dihitung otomatis</h3>
                        <p id="hppNote">Tambahkan bahan untuk menghitung total biaya dan HPP produk secara otomatis.</p>
                        <div class="pf-profit-line" id="profitPreview">
                            Isi harga jual untuk melihat estimasi laba dan margin.
                        </div>
                    </div>
                    <div class="pf-summary-stats">
                        <div class="pf-stat">
                            <span>Total Biaya Bahan</span>
                            <strong id="totalIngredientCost">Rp {{ number_format($initialTotal, 0, ',', '.') }}</strong>
                            <small>Dari semua bahan</small>
                        </div>
                        <div class="pf-stat pf-stat-primary">
                            <span>HPP Produk</span>
                            <strong id="hppValue">Rp {{ number_format($initialHpp, 0, ',', '.') }}</strong>
                            <small id="hppCaption">{{ $hasInitialIngredients ? 'Otomatis dari bahan' : 'Belum ada bahan' }}</small>
                        </div>
                    </div>
                </div>
            </section>

            <div class="pf-actions">
                <button type="submit" class="btn btn-umkm px-4">
                    <i class="bi bi-check2-circle me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Produk' }}
                </button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-x-lg me-1"></i> Batal
                </a>
            </div>
        </div>
    </form>
</div>

<template id="ingredientRowTemplate">
    <tr class="pf-ingredient-row" data-index="__INDEX__">
        <td data-label="Nama Bahan" class="ps-3">
            <input type="text" name="ingredients[__INDEX__][name]" class="form-control form-control-sm ingredient-name" placeholder="Contoh: Tepung terigu">
        </td>
        <td data-label="Jumlah Kebutuhan">
            <input type="number" name="ingredients[__INDEX__][quantity]" min="0" step="0.001" class="form-control form-control-sm ingredient-qty" placeholder="0">
        </td>
        <td data-label="Satuan">
            <select name="ingredients[__INDEX__][unit]" class="form-select form-select-sm ingredient-unit">
                @foreach ($ingredientUnits as $u)
                    <option value="{{ $u }}">{{ $u }}</option>
                @endforeach
            </select>
        </td>
        <td data-label="Harga Satuan">
            <div class="input-group input-group-sm pf-price-group">
                <span class="input-group-text">Rp</span>
                <input type="number" name="ingredients[__INDEX__][unit_price]" min="0" step="1" class="form-control ingredient-price" placeholder="0">
            </div>
        </td>
        <td data-label="Total Biaya" class="text-end pf-total-cell">
            <span class="pf-line-total ingredient-subtotal">Rp 0</span>
        </td>
        <td data-label="Aksi" class="text-center pe-3 pf-td-actions">
            <button type="button" class="btn btn-outline-danger btn-sm pf-delete-btn remove-ingredient" title="Hapus bahan">
                <i class="bi bi-trash3"></i>
            </button>
        </td>
    </tr>
</template>
@endsection

@push('styles')
<style>
    .pf-wrap {
        max-width: 1120px;
        margin: 0 auto;
    }

    .pf-card {
        overflow: hidden;
    }

    .pf-hero {
        background: linear-gradient(135deg, #f1faf5 0%, #ffffff 55%, #eaf7f0 100%);
        border-bottom: 1px solid var(--umkm-border);
        padding: 1.5rem 1.75rem;
    }

    .pf-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 0.9rem;
        background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        box-shadow: 0 8px 18px rgba(21, 115, 71, 0.2);
        flex-shrink: 0;
    }

    .pf-eyebrow {
        color: var(--umkm-primary);
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.2rem;
    }

    .pf-title {
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--umkm-ink);
        margin-bottom: 0.25rem;
    }

    .pf-subtitle {
        color: var(--umkm-muted);
        font-size: 0.87rem;
        max-width: 680px;
    }

    .pf-badge {
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 0.75rem;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid var(--umkm-primary-border);
        color: var(--umkm-primary-dark);
        font-size: 0.76rem;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 3px 10px rgba(15, 81, 50, 0.06);
    }

    .pf-content {
        padding: 1.5rem 1.75rem 1.75rem;
    }

    .pf-section {
        padding-bottom: 1.5rem;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid var(--umkm-border);
    }

    .pf-section:last-of-type {
        border-bottom: 0;
        padding-bottom: 0;
        margin-bottom: 0;
    }

    .pf-section-head {
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        margin-bottom: 1.1rem;
    }

    .pf-section-head-split {
        justify-content: space-between;
        flex-wrap: wrap;
    }

    .pf-section-head h3 {
        font-size: 1rem;
        font-weight: 800;
        margin-bottom: 0.15rem;
        color: var(--umkm-ink);
    }

    .pf-section-head p {
        font-size: 0.8rem;
        color: var(--umkm-muted);
        margin-bottom: 0;
    }

    .pf-step {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--umkm-primary-soft);
        color: var(--umkm-primary-dark);
        border: 1px solid var(--umkm-primary-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 0.1rem;
    }

    .pf-input-group .input-group-text,
    .pf-price-group .input-group-text {
        background: #f7faf8;
        border-color: #d6e0da;
        color: var(--umkm-muted);
        font-size: 0.82rem;
    }

    .pf-input-group .input-group-text i {
        font-size: 0.9rem;
    }

    .pf-switch .form-check-input:checked {
        background-color: var(--umkm-primary);
        border-color: var(--umkm-primary);
    }

    .pf-add-btn {
        border-radius: 0.6rem;
        white-space: nowrap;
    }

    .pf-table-card {
        border: 1px solid var(--umkm-border);
        border-radius: 0.9rem;
        overflow: hidden;
        background: #fff;
    }

    .pf-table thead th {
        background: #f4faf6;
        color: var(--umkm-muted);
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 0.8rem 0.65rem;
        border-bottom: 1px solid var(--umkm-border);
        white-space: nowrap;
    }

    .pf-table tbody td {
        padding: 0.65rem;
        border-color: #edf2ef;
        vertical-align: top;
    }

    .pf-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .pf-table .form-control,
    .pf-table .form-select {
        min-width: 90px;
    }

    .pf-table .ingredient-name {
        min-width: 190px;
    }

    .pf-table .pf-price-group {
        min-width: 150px;
    }

    .pf-line-total {
        display: inline-block;
        padding-top: 0.35rem;
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--umkm-primary-dark);
        white-space: nowrap;
    }

    .pf-delete-btn {
        border-radius: 0.55rem;
        padding: 0.32rem 0.5rem;
    }

    .pf-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1.5rem 1rem;
        color: var(--umkm-muted);
        font-size: 0.82rem;
        border-top: 1px dashed var(--umkm-border);
        background: #fbfdfc;
    }

    .pf-empty i {
        font-size: 1.2rem;
        color: var(--umkm-primary);
    }

    .pf-hint {
        display: flex;
        gap: 0.4rem;
        align-items: flex-start;
        color: var(--umkm-muted);
        font-size: 0.76rem;
        margin-top: 0.65rem;
    }

    .pf-summary {
        display: flex;
        gap: 1.25rem;
        justify-content: space-between;
        align-items: center;
        padding: 1.15rem;
        border: 1px solid var(--umkm-primary-border);
        border-radius: 1rem;
        background: linear-gradient(135deg, #f4fbf7 0%, #ffffff 55%, #eaf7f0 100%);
    }

    .pf-summary-copy {
        min-width: 0;
    }

    .pf-summary-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        color: var(--umkm-primary);
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        margin-bottom: 0.25rem;
    }

    .pf-summary-copy h3 {
        font-size: 1.05rem;
        font-weight: 800;
        margin-bottom: 0.2rem;
        color: var(--umkm-ink);
    }

    .pf-summary-copy p {
        color: var(--umkm-muted);
        font-size: 0.8rem;
        margin-bottom: 0.35rem;
    }

    .pf-profit-line {
        color: var(--umkm-muted);
        font-size: 0.78rem;
    }

    .pf-summary-stats {
        display: flex;
        gap: 0.65rem;
        flex-shrink: 0;
    }

    .pf-stat {
        min-width: 155px;
        padding: 0.8rem 0.95rem;
        border-radius: 0.8rem;
        background: #ffffff;
        border: 1px solid var(--umkm-border);
    }

    .pf-stat span {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--umkm-muted);
        margin-bottom: 0.2rem;
    }

    .pf-stat strong {
        display: block;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--umkm-ink);
        white-space: nowrap;
    }

    .pf-stat small {
        display: block;
        font-size: 0.68rem;
        color: var(--umkm-muted);
        margin-top: 0.15rem;
    }

    .pf-stat-primary {
        background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
        border-color: var(--umkm-primary);
        color: #fff;
        box-shadow: 0 8px 18px rgba(21, 115, 71, 0.18);
    }

    .pf-stat-primary span,
    .pf-stat-primary small {
        color: rgba(255, 255, 255, 0.78);
    }

    .pf-stat-primary strong {
        color: #fff;
    }

    .pf-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        padding-top: 1.35rem;
        margin-top: 1.5rem;
        border-top: 1px solid var(--umkm-border);
    }

    @media (max-width: 767.98px) {
        .pf-hero {
            padding: 1.15rem;
        }

        .pf-content {
            padding: 1.15rem;
        }

        .pf-title {
            font-size: 1.15rem;
        }

        .pf-summary {
            flex-direction: column;
            align-items: stretch;
        }

        .pf-summary-stats {
            flex-direction: column;
            width: 100%;
        }

        .pf-stat {
            width: 100%;
        }

        .pf-table thead {
            display: none;
        }

        .pf-table,
        .pf-table tbody,
        .pf-table tr,
        .pf-table td {
            display: block;
            width: 100%;
        }

        .pf-table tbody {
            padding: 0.65rem;
        }

        .pf-table tr {
            border: 1px solid var(--umkm-border);
            border-radius: 0.85rem;
            padding: 0.35rem 0.8rem 0.7rem;
            margin-bottom: 0.65rem;
            background: #fff;
        }

        .pf-table tr:last-child {
            margin-bottom: 0;
        }

        .pf-table tbody td,
        .pf-table tbody td.ps-3,
        .pf-table tbody td.pe-3 {
            border: 0;
            padding: 0.4rem 0;
        }

        .pf-table tbody td::before {
            content: attr(data-label);
            display: block;
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--umkm-muted);
            margin-bottom: 0.25rem;
        }

        .pf-table .ingredient-name,
        .pf-table .pf-price-group {
            min-width: 0;
        }

        .pf-table .pf-total-cell {
            text-align: left !important;
        }

        .pf-table .pf-td-actions {
            text-align: left !important;
            padding-top: 0.5rem !important;
        }

        .pf-actions .btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('productForm');
    const body = document.getElementById('ingredientsBody');
    const template = document.getElementById('ingredientRowTemplate').innerHTML;
    const addBtn = document.getElementById('addIngredientBtn');
    const emptyState = document.getElementById('ingredientsEmpty');
    const totalEl = document.getElementById('totalIngredientCost');
    const hppEl = document.getElementById('hppValue');
    const hppCaption = document.getElementById('hppCaption');
    const hppNote = document.getElementById('hppNote');
    const profitPreview = document.getElementById('profitPreview');
    const costInput = document.getElementById('costPriceInput');
    const priceInput = document.getElementById('priceInput');
    const fallbackHpp = Number(costInput.value) || 0;

    let nextIndex = 0;
    body.querySelectorAll('tr[data-index]').forEach(function (row) {
        nextIndex = Math.max(nextIndex, Number(row.dataset.index) + 1);
    });

    const rupiah = (value) => 'Rp ' + (Math.round(Number(value) || 0)).toLocaleString('id-ID');

    function recalc() {
        const rows = body.querySelectorAll('tr[data-index]');
        let total = 0;
        let ingredientCount = 0;

        rows.forEach(function (row) {
            const name = row.querySelector('.ingredient-name').value.trim();
            const qty = Number(row.querySelector('.ingredient-qty').value) || 0;
            const price = Number(row.querySelector('.ingredient-price').value) || 0;
            const subtotal = Math.round(qty * price);

            row.querySelector('.ingredient-subtotal').textContent = rupiah(subtotal);

            if (name !== '' && qty > 0) {
                total += subtotal;
                ingredientCount++;
            }
        });

        const hpp = ingredientCount > 0 ? total : fallbackHpp;
        totalEl.textContent = rupiah(total);
        hppEl.textContent = rupiah(hpp);
        costInput.value = hpp;

        if (ingredientCount > 0) {
            hppCaption.textContent = 'Otomatis dari bahan';
            hppNote.textContent = 'HPP dihitung otomatis dari ' + ingredientCount + ' bahan. Total biaya bahan menjadi HPP produk.';
        } else if (fallbackHpp > 0) {
            hppCaption.textContent = 'Data sebelumnya';
            hppNote.textContent = 'Belum ada bahan. HPP sementara memakai data produk sebelumnya; tambahkan bahan agar dihitung otomatis.';
        } else {
            hppCaption.textContent = 'Belum ada bahan';
            hppNote.textContent = 'Tambahkan bahan untuk menghitung total biaya dan HPP produk secara otomatis.';
        }

        const price = Number(priceInput.value) || 0;
        if (price > 0) {
            const profit = price - hpp;
            const margin = Math.round((profit / price) * 1000) / 10;
            profitPreview.innerHTML = 'Harga jual <strong>' + rupiah(price) + '</strong> · Estimasi laba <strong class="' + (profit >= 0 ? 'text-success' : 'text-danger') + '">' + rupiah(profit) + '</strong> · Margin <strong>' + margin + '%</strong>';
        } else {
            profitPreview.textContent = 'Isi harga jual untuk melihat estimasi laba dan margin.';
        }

        if (emptyState) {
            emptyState.classList.toggle('d-none', rows.length > 0);
        }
    }

    function bindRow(row) {
        row.querySelector('.ingredient-name').addEventListener('input', recalc);
        row.querySelector('.ingredient-qty').addEventListener('input', recalc);
        row.querySelector('.ingredient-price').addEventListener('input', recalc);
        row.querySelector('.ingredient-unit').addEventListener('change', recalc);
        row.querySelector('.remove-ingredient').addEventListener('click', function () {
            row.remove();
            recalc();
        });
    }

    function addRow() {
        // Gunakan <tbody> sebagai konteks agar <tr> dari template diparse dengan benar.
        const wrapper = document.createElement('tbody');
        wrapper.innerHTML = template.replaceAll('__INDEX__', nextIndex++);
        const row = wrapper.firstElementChild;
        body.appendChild(row);
        bindRow(row);
        recalc();
        row.querySelector('.ingredient-name').focus();
    }

    addBtn.addEventListener('click', addRow);
    priceInput.addEventListener('input', recalc);
    body.querySelectorAll('tr[data-index]').forEach(bindRow);

    form.addEventListener('submit', function () {
        const rows = body.querySelectorAll('tr[data-index]');

        rows.forEach(function (row, index) {
            row.querySelectorAll('input[name], select[name]').forEach(function (input) {
                input.name = input.name.replace(/ingredients\[\d+\]/, 'ingredients[' + index + ']');
            });
            row.dataset.index = String(index);
        });
    });

    recalc();
});
</script>
@endpush
