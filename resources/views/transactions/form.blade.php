@extends('layouts.app')

@php
    $editing = (bool) $transaction;
    $activeType = old('type', $transaction?->category?->type ?? $defaultType ?? 'expense');
    $isExpense = $activeType === 'expense';

    $selectedCategoryId = old('category_id', $transaction?->category_id);
    $selectedCategory = $categories->firstWhere('id', $selectedCategoryId);
    $isProduction = $isExpense && $selectedCategory?->name === 'Bahan Baku';

    $existingItems = old('items', $transaction && $transaction->expenseItems->isNotEmpty()
        ? $transaction->expenseItems->map(fn ($i) => [
            'name' => $i->name,
            'quantity' => (float) $i->quantity,
            'unit' => $i->unit,
            'unit_price' => $i->unit_price,
        ])->toArray()
        : []);
    $existingItems = is_array($existingItems) ? array_values($existingItems) : [];

    // Rincian bersifat opsional untuk pengeluaran biasa; pada alur produksi
    // (kategori Bahan Baku) rincian langsung terbuka karena menjadi inti form.
    $detailOpen = $isProduction || count($existingItems) > 0 || (isset($errors) && $errors->any());

    // Pemasukan memakai daftar kategori tersendiri agar tidak tercampur dengan
    // kategori pengeluaran. Kategori lama tetap ditampilkan saat mengubah data lama.
    $incomeCategoryNames = ['Penjualan Produk', 'Uang Muka (DP)', 'Pelunasan Pesanan', 'Pendapatan Tambahan', 'Pendapatan Lainnya'];
    $visibleCategories = $categories->filter(function ($c) use ($incomeCategoryNames, $selectedCategoryId) {
        if ($c->type !== 'income') {
            return true;
        }

        return in_array($c->name, $incomeCategoryNames, true)
            || (string) $c->id === (string) $selectedCategoryId;
    });

    $productCategories = $productCategories ?? \App\Models\Product::PRODUCTION_CATEGORIES;
    $ingredientSuggestions = $ingredientSuggestions ?? [];
    $selectedProductName = old('product_name', $transaction?->product_name);

    $itemUnits = ['kg', 'gram', 'liter', 'ml', 'pcs', 'butir', 'sdm', 'sdt', 'ons', 'ikat', 'bungkus', 'pack', 'tabung', 'orang', 'hari', 'minggu', 'bulan', 'tahun', 'paket', 'kali'];
    foreach ($existingItems as $item) {
        $unit = $item['unit'] ?? null;
        if ($unit && ! in_array($unit, $itemUnits, true)) {
            $itemUnits[] = $unit;
        }
    }
@endphp

@section('title', $editing ? 'Ubah Transaksi' : 'Catat Transaksi')
@section('page-title', $editing ? 'Ubah Transaksi' : ($isExpense ? 'Catat Belanja & Biaya' : 'Catat Pemasukan'))
@section('page-subtitle', 'Catat pengeluaran bahan/produksi atau biaya operasional, dan pemasukan usaha dengan kategori terpisah.')

@section('page-actions')
    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-clock-history me-1"></i> Riwayat Kas
    </a>
@endsection

@section('content')
<div class="tx-wrap">
    <form method="POST"
          action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}"
          class="umkm-card tx-card {{ $isProduction ? 'is-production' : '' }}"
          id="txForm">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <input type="hidden" name="type" id="txTypeInput" value="{{ $activeType }}">

        <div class="tx-hero">
            <div class="d-flex align-items-start gap-3">
                <span class="tx-hero-icon"><i class="bi bi-receipt-cutoff"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="tx-eyebrow">{{ $editing ? 'Perbarui Catatan Kas' : 'Catatan Kas Baru' }}</div>
                    <h2 class="tx-title">{{ $editing ? 'Perbarui transaksi' : ($isExpense ? 'Catat belanja & biaya' : 'Catat pemasukan') }}</h2>
                    <p class="tx-subtitle mb-0">Pilih jenis dan kategori terlebih dahulu, lalu isi detail transaksi. Untuk bahan baku, hitung HPP langsung dari rincian bahan.</p>
                </div>
                <span class="tx-badge d-none d-md-inline-flex">
                    <i class="bi bi-calculator"></i> HPP otomatis
                </span>
            </div>
        </div>

        <div class="tx-content">
            {{-- 1. Jenis catatan --}}
            <section class="tx-section">
                <div class="tx-section-head">
                    <span class="tx-step">1</span>
                    <div>
                        <h3>Jenis Catatan</h3>
                        <p>Uang keluar untuk belanja/biaya, atau uang masuk.</p>
                    </div>
                </div>

                <div class="row g-2 g-md-3">
                    <div class="col-12 col-sm-6">
                        <button type="button"
                                class="tx-type-choice {{ $isExpense ? 'is-active' : '' }}"
                                data-type="expense"
                                aria-pressed="{{ $isExpense ? 'true' : 'false' }}">
                            <span class="tx-type-icon"><i class="bi bi-cart-dash"></i></span>
                            <span class="min-w-0">
                                <span class="tx-type-label">Pengeluaran</span>
                                <span class="tx-type-desc">Belanja bahan &amp; biaya operasional</span>
                            </span>
                        </button>
                    </div>
                    <div class="col-12 col-sm-6">
                        <button type="button"
                                class="tx-type-choice {{ $isExpense ? '' : 'is-active' }}"
                                data-type="income"
                                aria-pressed="{{ $isExpense ? 'false' : 'true' }}">
                            <span class="tx-type-icon"><i class="bi bi-cash-stack"></i></span>
                            <span class="min-w-0">
                                <span class="tx-type-label">Pemasukan</span>
                                <span class="tx-type-desc">Uang masuk selain penjualan</span>
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            {{-- 2. Kategori & detail --}}
            <section class="tx-section" id="categorySection">
                <div class="tx-section-head">
                    <span class="tx-step">2</span>
                    <div>
                        <h3>Kategori &amp; Detail</h3>
                        <p id="categorySectionHint">{{ $isExpense ? 'Pilih kategori pengeluaran. Kategori Bahan Baku menampilkan form produksi.' : 'Pilih kategori pemasukan yang sesuai.' }}</p>
                    </div>
                </div>

                <div id="categorySelectPrompt" class="small text-muted mb-3" style="{{ $selectedCategoryId ? 'display:none;' : '' }}">
                    <i class="bi bi-info-circle me-1"></i>Pilih kategori terlebih dahulu untuk menampilkan form pencatatan.
                </div>
                <div class="row g-3 g-md-4">
                    <div class="col-12">
                        <label for="categorySelect" class="form-label small fw-semibold">
                            <span id="categoryLabel">{{ $isExpense ? 'Kategori Pengeluaran' : 'Kategori Pemasukan' }}</span> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group tx-input-group">
                            <span class="input-group-text"><i class="bi bi-tag"></i></span>
                            <select name="category_id" id="categorySelect"
                                    class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($visibleCategories as $c)
                                    <option value="{{ $c->id }}"
                                            data-type="{{ $c->type }}"
                                            data-name="{{ $c->name }}"
                                            data-production="{{ $c->type === 'expense' && $c->name === 'Bahan Baku' ? '1' : '0' }}"
                                            @selected((string) old('category_id', $transaction?->category_id) === (string) $c->id)>
                                        {{ $c->name }}{{ $c->is_hpp ? ' (Modal Bahan)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('category_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        <div class="form-text">{{ $isExpense ? 'Bahan Baku untuk produksi; kategori lain untuk biaya operasional.' : 'Kategori pemasukan terpisah dari kategori pengeluaran.' }}</div>

                        @unless ($editing)
                            @php
                                $bahanBaku = $categories->first(fn ($c) => $c->type === 'expense' && $c->name === 'Bahan Baku');
                            @endphp
                            <div id="quickPresetGroup" class="mt-3" style="{{ $isExpense ? '' : 'display:none;' }}">
                                <div class="tx-preset-label">Pilih cepat:</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @if ($bahanBaku)
                                        @php $bahanDone = $monthTotals[$bahanBaku->id] ?? 0; @endphp
                                        <button type="button"
                                                class="tx-preset {{ $bahanDone > 0 ? 'is-done' : '' }}"
                                                data-category="{{ $bahanBaku->id }}"
                                                data-category-name="{{ $bahanBaku->name }}"
                                                @if ($bahanDone > 0) title="Bulan ini sudah dicatat Rp {{ number_format($bahanDone, 0, ',', '.') }}" @endif>
                                            @if ($bahanDone > 0)<i class="bi bi-check-circle-fill"></i>@endif Bahan Baku
                                        </button>
                                    @endif

                                    @foreach (($routinePresets ?? []) as $preset)
                                        @php $done = $monthTotals[$preset['category_id']] ?? 0; @endphp
                                        <button type="button"
                                                class="tx-preset {{ $done > 0 ? 'is-done' : '' }}"
                                                data-category="{{ $preset['category_id'] }}"
                                                data-category-name="{{ $preset['label'] }}"
                                                @if ($done > 0) title="Bulan ini sudah dicatat Rp {{ number_format($done, 0, ',', '.') }}" @endif>
                                            @if ($done > 0)<i class="bi bi-check-circle-fill"></i>@endif {{ $preset['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endunless
                    </div>

                    {{-- Field dinamis untuk kategori pengeluaran non-Bahan Baku --}}
                    <div class="col-12" id="expenseCategoryFields" style="{{ ($isExpense && !$isProduction && $selectedCategoryId) ? '' : 'display:none;' }}">
                        <div class="tx-dynamic-fields" id="expenseDynamicPanel">
                            <div class="tx-dynamic-head">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="tx-dynamic-icon"><i class="bi bi-sliders2" id="expenseDynamicIcon"></i></span>
                                    <div>
                                        <div class="fw-semibold" id="expenseDynamicTitle">Detail Pengeluaran</div>
                                        <small class="text-muted" id="expenseDynamicSubtitle">Isi informasi yang sesuai dengan kategori pengeluaran.</small>
                                    </div>
                                </div>
                                <span class="badge text-bg-light border" id="expenseDynamicBadge">Disesuaikan</span>
                            </div>

                            {{-- Gaji Karyawan (multi-karyawan, 1 tanggal pembayaran, total 1 transaksi) --}}
                            <div class="tx-cat-fields" data-cat="Gaji Karyawan">
                                <div class="tx-payroll" id="payrollSection">
                                    <div class="tx-payroll-head">
                                        <div>
                                            <div class="fw-semibold small">Daftar Karyawan yang Dibayar</div>
                                            <div class="text-muted" style="font-size:.76rem;">Satu tanggal pembayaran berlaku untuk seluruh karyawan pada transaksi ini.</div>
                                        </div>
                                        <button type="button" class="btn btn-outline-success btn-sm" id="addPayrollRowBtn">
                                            <i class="bi bi-plus-lg me-1"></i>Tambah Karyawan
                                        </button>
                                    </div>

                                    <div class="table-responsive tx-payroll-table-wrap">
                                        <table class="table align-middle mb-0 tx-payroll-table">
                                            <thead>
                                                <tr>
                                                    <th style="min-width:170px;">Nama Karyawan <span class="text-danger">*</span></th>
                                                    <th style="min-width:170px;">Posisi/Jabatan <span class="text-danger">*</span></th>
                                                    <th style="min-width:170px;">Nominal Gaji (Rp) <span class="text-danger">*</span></th>
                                                    <th class="text-end" style="width:70px;">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="payrollRowsBody">
                                                <!-- rows rendered by JS -->
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="tx-payroll-empty d-none" id="payrollEmptyHint">
                                        <i class="bi bi-people me-1"></i>Belum ada karyawan. Klik <strong>Tambah Karyawan</strong>.
                                    </div>
                                    <div class="tx-payroll-foot">
                                        <div class="text-muted small" id="payrollCountLabel">0 karyawan</div>
                                        <div class="fw-semibold">Total Gaji: <span class="text-success" id="payrollTotalLabel">Rp 0</span></div>
                                    </div>
                                    <div class="form-text mt-2">
                                        <i class="bi bi-info-circle me-1"></i>Total nominal gaji dihitung otomatis dan disimpan sebagai <strong>satu transaksi pengeluaran</strong> (tanggal pembayaran yang dipilih di form).
                                    </div>
                                </div>
                            </div>

                            {{-- Sewa Tempat --}}
                            <div class="tx-cat-fields" data-cat="Sewa Tempat">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Periode Sewa <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: April 2026 / 1 Tahun">
                                        <div class="form-text">Periode sewa yang dibayar.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Lokasi / Catatan</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: Kios Blok A">
                                        <div class="form-text">Opsional, untuk memperjelas lokasi atau catatan sewa.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Listrik --}}
                            <div class="tx-cat-fields" data-cat="Listrik">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Periode / Keterangan Tagihan <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Token listrik April 2026">
                                        <div class="form-text">Periode atau jenis pembayaran listrik.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">No. Meter / ID Pelanggan</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: 1234567890">
                                        <div class="form-text">Opsional, membantu pencatatan lebih rapi.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Air --}}
                            <div class="tx-cat-fields" data-cat="Air">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Periode / Keterangan Tagihan <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Tagihan air April 2026">
                                        <div class="form-text">Periode atau keterangan pembayaran air.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">No. Pelanggan / Referensi</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: 01234567">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Gas --}}
                            <div class="tx-cat-fields" data-cat="Gas">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Jenis / Keperluan Gas <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Isi ulang gas LPG 3 kg">
                                        <div class="form-text">Tuliskan jenis gas atau keperluannya.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Jumlah / Catatan</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: 2 tabung">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Internet & Pulsa --}}
                            <div class="tx-cat-fields" data-cat="Internet & Pulsa">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Layanan / Paket <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Paket internet WiFi / Pulsa operasional">
                                        <div class="form-text">Nama layanan atau paket yang dibayar.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Nomor / Periode</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: 0812xxxx / April 2026">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Transportasi --}}
                            <div class="tx-cat-fields" data-cat="Transportasi">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Tujuan / Keperluan <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Kirim pesanan ke pelanggan">
                                        <div class="form-text">Untuk apa biaya transportasi digunakan.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Catatan Tambahan</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: PP, bensin motor">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Promosi & Iklan --}}
                            <div class="tx-cat-fields" data-cat="Promosi & Iklan">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Media / Platform <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Instagram Ads / Cetak brosur">
                                        <div class="form-text">Media promosi yang digunakan.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Nama Kampanye / Periode</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: Promo April 2026">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Perawatan & Perbaikan --}}
                            <div class="tx-cat-fields" data-cat="Perawatan & Perbaikan">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Aset / Barang yang Dirawat <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Mesin kasir / Kulkas">
                                        <div class="form-text">Barang atau fasilitas yang diperbaiki/dirawat.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold">Detail Perawatan</label>
                                        <input type="text" class="form-control tx-dyn" data-role="secondary" placeholder="Contoh: Ganti sparepart / servis rutin">
                                        <div class="form-text">Opsional.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Pengeluaran Lainnya / default --}}
                            <div class="tx-cat-fields" data-cat="__default">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Keterangan Pengeluaran <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control tx-dyn" data-role="primary" placeholder="Contoh: Beli perlengkapan usaha">
                                        <div class="form-text">Jelaskan pengeluaran ini secara singkat.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Khusus kategori Bahan Baku: produk yang sedang dibuat --}}
                    <div class="col-12" id="productFields" style="{{ $isProduction ? '' : 'display:none;' }}">
                        <div class="tx-product-box">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="tx-product-icon"><i class="bi bi-box-seam"></i></span>
                                <div>
                                    <div class="fw-semibold">Produk yang Dihasilkan</div>
                                    <small class="text-muted">Tandai bahan baku ini untuk produk apa.</small>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="productName" class="form-label small fw-semibold">Nama Produk</label>
                                    <input type="text" name="product_name" id="productName"
                                           value="{{ $selectedProductName }}"
                                           class="form-control @error('product_name') is-invalid @enderror"
                                           placeholder="Contoh: Nama produk yang dibuat">
                                    @error('product_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">Nama produk yang bahan bakunya sedang dicatat.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Input total manual hanya untuk pengeluaran biasa/pemasukan.
                         Pembelian bahan produksi memakai total otomatis dari rincian. --}}
                    @unless ($isProduction)
                        <div id="amountMount" style="{{ $selectedCategoryId ? '' : 'display:none;' }}">
                            @include('transactions.partials.amount-field')
                        </div>
                    @endunless

                    <div class="col-12 d-none" id="expenseExtraNoteWrap">
                        <label for="expenseExtraNote" class="form-label small fw-semibold">Catatan tambahan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" id="expenseExtraNote" class="form-control" placeholder="Tambahkan detail tambahan jika perlu">
                    </div>

                    <div class="col-12 col-md-6" id="dateField" style="{{ $selectedCategoryId ? '' : 'display:none;' }}">
                        <label for="dateInput" class="form-label small fw-semibold">
                            <span id="dateLabel">Tanggal</span> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group tx-input-group">
                            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                            <input type="date" name="date" id="dateInput"
                                   value="{{ old('date', $transaction?->date?->format('Y-m-d') ?? now()->toDateString()) }}"
                                   class="form-control @error('date') is-invalid @enderror" required>
                        </div>
                        @error('date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    @unless ($isProduction)
                        <div id="descriptionFieldWrapper" style="{{ (!$isExpense && $selectedCategoryId) ? '' : 'display:none;' }}">
                            @include('transactions.partials.description-field')
                        </div>
                    @endunless
                </div>
            </section>

            {{-- 3. Rincian bahan / pos (KHUSUS Bahan Baku) --}}
            <section id="expenseDetailsWrapper" class="tx-section" style="{{ $isProduction ? '' : 'display:none;' }}">
                <div class="tx-section-head">
                    <span class="tx-step">3</span>
                    <div>
                        <h3>
                            <span id="detailsSectionTitle">{{ $isProduction ? 'Rincian Bahan' : 'Rincian Bahan / Pos' }}</span>
                            <span id="detailsOptionalBadge" class="tx-optional {{ $isProduction ? 'd-none' : '' }}">Opsional</span>
                        </h3>
                        <p id="detailsSectionSubtitle">{{ $isProduction ? 'Masukkan bahan yang dibeli. Total biaya bahan menjadi HPP produk.' : 'Tambahkan bahan bila ingin laporan lebih rinci. Tanpa rincian pun transaksi tetap bisa disimpan.' }}</p>
                    </div>
                </div>

                <div id="detailsToggleWrapper" class="{{ $isProduction ? 'd-none' : '' }}">
                    <button type="button"
                            class="tx-details-toggle"
                            data-bs-toggle="collapse"
                            data-bs-target="#expenseDetailsSection"
                            aria-expanded="{{ $detailOpen ? 'true' : 'false' }}"
                            aria-controls="expenseDetailsSection">
                        <span class="d-flex align-items-center gap-2">
                            <i class="bi bi-list-ul"></i>
                            <span class="fw-semibold">Tambah Rincian Bahan / Pos</span>
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <span class="tx-optional">Opsional</span>
                            <i class="bi bi-chevron-down tx-chevron"></i>
                        </span>
                    </button>
                </div>

                <div class="collapse {{ $detailOpen ? 'show' : '' }}" id="expenseDetailsSection">
                    <div class="tx-table-card {{ $isProduction ? 'mt-0' : 'mt-3' }}">
                        <div class="tx-table-head">
                            <div>
                                <div class="fw-semibold" id="tableTitle">{{ $isProduction ? 'Bahan Baku Produk' : 'Bahan / Pos Belanja' }}</div>
                                <small class="text-muted" id="tableSubtitle">{{ $isProduction ? 'Pilih bahan tersedia atau ketik bahan baru.' : 'Subtotal dan total rincian dihitung otomatis.' }}</small>
                            </div>
                            <button type="button" id="addExpenseItemBtn" class="btn btn-umkm btn-sm tx-add-btn">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Bahan
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-middle tx-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Nama Bahan</th>
                                        <th>Jumlah</th>
                                        <th>Satuan</th>
                                        <th>Harga Satuan</th>
                                        <th class="text-end">Total Biaya</th>
                                        <th class="text-center pe-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="expenseItemsBody">
                                    @foreach ($existingItems as $idx => $item)
                                        <tr class="tx-item-row" data-index="{{ $idx }}">
                                            <td data-label="Nama Bahan" class="ps-3">
                                                <input type="text" name="items[{{ $idx }}][name]"
                                                       value="{{ old("items.{$idx}.name", $item['name'] ?? '') }}"
                                                       list="ingredientOptions"
                                                       class="form-control form-control-sm item-name @error("items.{$idx}.name") is-invalid @enderror"
                                                       placeholder="Contoh: Telur" autocomplete="off">
                                                @error("items.{$idx}.name")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                            </td>
                                            <td data-label="Jumlah">
                                                <input type="number" step="0.001" min="0.001"
                                                       name="items[{{ $idx }}][quantity]"
                                                       value="{{ old("items.{$idx}.quantity", $item['quantity'] ?? 1) }}"
                                                       class="form-control form-control-sm item-qty @error("items.{$idx}.quantity") is-invalid @enderror"
                                                       placeholder="0">
                                                @error("items.{$idx}.quantity")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                            </td>
                                            <td data-label="Satuan">
                                                <select name="items[{{ $idx }}][unit]" class="form-select form-select-sm item-unit">
                                                    @foreach ($itemUnits as $u)
                                                        <option value="{{ $u }}" @selected(old("items.{$idx}.unit", $item['unit'] ?? 'kg') === $u)>{{ $u }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td data-label="Harga Satuan">
                                                <div class="input-group input-group-sm tx-price-group">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" min="0" name="items[{{ $idx }}][unit_price]"
                                                           value="{{ old("items.{$idx}.unit_price", $item['unit_price'] ?? 0) }}"
                                                           class="form-control item-price @error("items.{$idx}.unit_price") is-invalid @enderror"
                                                           placeholder="0">
                                                </div>
                                                @error("items.{$idx}.unit_price")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                            </td>
                                            <td data-label="Total Biaya" class="text-end tx-subtotal-cell">
                                                <span class="tx-line-total item-subtotal">Rp 0</span>
                                            </td>
                                            <td data-label="Aksi" class="text-center pe-3 tx-td-actions">
                                                <button type="button" class="btn btn-outline-danger btn-sm tx-delete-btn remove-item" title="Hapus bahan">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div id="emptyExpenseHint" class="tx-empty {{ count($existingItems) ? 'd-none' : '' }}">
                            <i class="bi bi-basket"></i>
                            <span id="emptyHintText">{{ $isProduction ? 'Belum ada bahan. Klik Tambah Bahan untuk mulai menghitung HPP.' : 'Belum ada rincian. Tidak apa-apa â€” total di atas sudah cukup.' }}</span>
                        </div>

                        <div class="tx-table-foot">
                            <div class="text-muted small" id="detailsCount">Belum ada bahan terisi</div>
                            <div class="tx-details-total">
                                <span>Total Rincian</span>
                                <strong id="detailsTotal">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <p class="tx-hint mb-0">
                        <i class="bi bi-info-circle"></i>
                        Baris dengan nama bahan kosong tidak akan disimpan. Ketik nama bahan untuk melihat saran bahan yang pernah dipakai.
                    </p>

                    @error('items')
                        <div class="alert alert-danger py-2 px-3 small mt-2 mb-0">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $message }}
                        </div>
                    @enderror

                    {{-- Ringkasan HPP khusus alur produksi --}}
                    <div id="productionSummary" class="tx-hpp-panel {{ $isProduction ? '' : 'd-none' }}">
                        <div class="tx-hpp-copy">
                            <span class="tx-hpp-eyebrow"><i class="bi bi-calculator"></i> HPP Produk</span>
                            <h3 id="hppProductTitle">HPP per Produk</h3>
                            <p class="mb-1">Total biaya seluruh bahan menjadi HPP per produk.</p>
                            <div class="tx-hpp-meta" id="hppProductMeta">Belum ada produk dipilih</div>
                        </div>
                        <div class="tx-hpp-stats">
                            <div class="tx-hpp-stat">
                                <span>Total Biaya Bahan</span>
                                <strong id="totalIngredientCost">Rp 0</strong>
                                <small id="ingredientCount">0 bahan</small>
                            </div>
                            <div class="tx-hpp-stat primary">
                                <span>HPP per Produk</span>
                                <strong id="hppValue">Rp 0</strong>
                                <small>Otomatis dari bahan</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Saran bahan dari resep produk & rincian belanja sebelumnya --}}
                <datalist id="ingredientOptions">
                    @foreach ($ingredientSuggestions as $name => $info)
                        <option value="{{ $name }}" label="{{ $info['unit'] }} Â· Rp {{ number_format($info['unit_price'], 0, ',', '.') }}"></option>
                    @endforeach
                </datalist>
            </section>

            {{-- 4. Ringkasan (muncul setelah kategori dipilih) --}}
            <section class="tx-section tx-summary-section" id="summarySection" style="{{ $selectedCategoryId ? '' : 'display:none;' }}">
                <div class="tx-summary">
                    <div class="tx-summary-copy">
                        <span class="tx-summary-eyebrow"><i class="bi bi-clipboard-check"></i> Ringkasan Transaksi</span>
                        <h3 id="summaryText">Pengeluaran Â· Belum pilih kategori</h3>
                        <p id="summaryDate" class="mb-1">Tanggal: -</p>
                        <div class="tx-summary-details" id="summaryDetails">Tanpa rincian bahan</div>
                    </div>
                    <div class="tx-summary-stats">
                        <div class="tx-stat">
                            <span>Rincian</span>
                            <strong id="summaryItemCount">0 bahan</strong>
                            <small>Opsional</small>
                        </div>
                        <div class="tx-stat tx-stat-primary">
                            <span>Total</span>
                            <strong id="summaryAmount">Rp 0</strong>
                            <small id="summaryType">Pengeluaran</small>
                        </div>
                    </div>
                </div>
            </section>

            <div class="tx-actions" id="formActions">
                <button type="submit" class="btn btn-umkm px-4">
                    <i class="bi bi-check2-circle me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                </button>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-x-lg me-1"></i> Batal
                </a>
            </div>
        </div>
    </form>
</div>

{{-- Cadangan field pengeluaran biasa/pemasukan. Dipasang kembali oleh JS saat
     pengguna beralih dari pembelian bahan produksi ke kategori lain. --}}
<template id="regularFieldsTemplate">
    @include('transactions.partials.amount-field')
    @include('transactions.partials.description-field')
</template>

<template id="expenseRowTemplate">
    <tr class="tx-item-row" data-index="__INDEX__">
        <td data-label="Nama Bahan" class="ps-3">
            <input type="text" name="items[__INDEX__][name]" list="ingredientOptions" class="form-control form-control-sm item-name" placeholder="Contoh: Telur" autocomplete="off">
        </td>
        <td data-label="Jumlah">
            <input type="number" step="0.001" min="0.001" name="items[__INDEX__][quantity]" value="1" class="form-control form-control-sm item-qty" placeholder="0">
        </td>
        <td data-label="Satuan">
            <select name="items[__INDEX__][unit]" class="form-select form-select-sm item-unit">
                @foreach ($itemUnits as $u)
                    <option value="{{ $u }}">{{ $u }}</option>
                @endforeach
            </select>
        </td>
        <td data-label="Harga Satuan">
            <div class="input-group input-group-sm tx-price-group">
                <span class="input-group-text">Rp</span>
                <input type="number" min="0" name="items[__INDEX__][unit_price]" value="0" class="form-control item-price" placeholder="0">
            </div>
        </td>
        <td data-label="Total Biaya" class="text-end tx-subtotal-cell">
            <span class="tx-line-total item-subtotal">Rp 0</span>
        </td>
        <td data-label="Aksi" class="text-center pe-3 tx-td-actions">
            <button type="button" class="btn btn-outline-danger btn-sm tx-delete-btn remove-item" title="Hapus bahan">
                <i class="bi bi-trash3"></i>
            </button>
        </td>
    </tr>
</template>
@endsection

@push('styles')
<style>
    .tx-wrap {
        max-width: 1120px;
        margin: 0 auto;
    }

    .tx-card {
        overflow: hidden;
    }

    /* Pada pembelian bahan produksi, hanya tanggal yang memenuhi lebar form. */
    .tx-card.is-production #dateField {
        flex: 0 0 100%;
        max-width: 100%;
    }

    .tx-hero {
        background: linear-gradient(135deg, #f1faf5 0%, #ffffff 55%, #eaf7f0 100%);
        border-bottom: 1px solid var(--umkm-border);
        padding: 1.5rem 1.75rem;
    }

    .tx-hero-icon {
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

    .tx-eyebrow {
        color: var(--umkm-primary);
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.2rem;
    }

    .tx-title {
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--umkm-ink);
        margin-bottom: 0.25rem;
    }

    .tx-subtitle {
        color: var(--umkm-muted);
        font-size: 0.87rem;
        max-width: 720px;
    }

    .tx-badge {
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

    .tx-content {
        padding: 1.5rem 1.75rem 1.75rem;
    }

    .tx-section {
        padding-bottom: 1.5rem;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid var(--umkm-border);
    }

    .tx-section:last-of-type {
        border-bottom: 0;
        padding-bottom: 0;
        margin-bottom: 0;
    }

    .tx-section-head {
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        margin-bottom: 1.1rem;
    }

    .tx-section-head h3 {
        font-size: 1rem;
        font-weight: 800;
        margin-bottom: 0.15rem;
        color: var(--umkm-ink);
    }

    .tx-section-head p {
        font-size: 0.8rem;
        color: var(--umkm-muted);
        margin-bottom: 0;
    }

    .tx-step {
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

    .tx-optional {
        display: inline-flex;
        align-items: center;
        padding: 0.1rem 0.45rem;
        border-radius: 999px;
        background: #eef3f0;
        color: var(--umkm-muted);
        border: 1px solid var(--umkm-border);
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        vertical-align: middle;
    }

    .tx-type-choice {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.9rem 1rem;
        border-radius: 0.85rem;
        border: 1.5px solid var(--umkm-border);
        background: #ffffff;
        text-align: left;
        transition: border-color 0.16s ease, background 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .tx-type-choice:hover {
        border-color: var(--umkm-primary-border);
        background: #fbfdfc;
        transform: translateY(-1px);
    }

    /* Dynamic expense-category fields (only selected category shown) */
    .tx-dynamic-fields {
        border: 1px solid #dbe8e1;
        background: linear-gradient(180deg, #fbfefd 0%, #f6faf8 100%);
        border-radius: 0.9rem;
        padding: 1rem 1rem 0.35rem;
    }
    .tx-dynamic-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
        padding-bottom: 0.85rem;
        border-bottom: 1px dashed #dbe8e1;
        flex-wrap: wrap;
    }
    .tx-dynamic-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eaf4ee;
        color: var(--umkm-primary);
        flex-shrink: 0;
        font-size: 1rem;
    }
    .tx-cat-fields { display: none; }
    .tx-cat-fields.is-active { display: block; }
    @media (max-width: 767.98px) {
        .tx-dynamic-head { flex-direction: column; align-items: flex-start; }
    }

    /* Payroll (Gaji Karyawan) */
    .tx-payroll { border: 1px solid #e6ece9; border-radius: 10px; background: #fff; overflow: hidden; }
    .tx-payroll-head { display:flex; justify-content:space-between; gap:1rem; align-items:flex-start; padding:0.9rem 1rem; border-bottom:1px solid #eef2f0; background:#fafcfb; flex-wrap:wrap; }
    .tx-payroll-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:#64756d; font-weight:700; background:#fbfcfb; border-bottom:1px solid #e9eeec; white-space:nowrap; }
    .tx-payroll-table td { vertical-align:middle; }
    .tx-payroll-foot { display:flex; justify-content:space-between; gap:1rem; align-items:center; padding:0.8rem 1rem; border-top:1px solid #eef2f0; background:#fafcfb; flex-wrap:wrap; }
    .tx-payroll-empty { padding:1rem; text-align:center; color:#6b7c74; font-size:.84rem; background:#fcfefd; }
    .tx-payroll-role-other { margin-top:.45rem; }
    @media (max-width: 767.98px){
        .tx-payroll-table thead { display:none; }
        .tx-payroll-table, .tx-payroll-table tbody, .tx-payroll-table tr, .tx-payroll-table td { display:block; width:100%; }
        .tx-payroll-table tr { border-bottom:1px solid #edf1ef; padding:.5rem .75rem; }
        .tx-payroll-table td { border:0; padding:.35rem 0; }
        .tx-payroll-table td::before { content: attr(data-label); display:block; font-size:.7rem; font-weight:700; color:#6b7c74; margin-bottom:.2rem; text-transform:uppercase; letter-spacing:.03em; }
        .tx-payroll-table td.td-action { padding-top:.5rem; }
        .tx-payroll-table td.td-action::before { display:none; }
    }



    .tx-type-choice.is-active {
        border-color: var(--umkm-primary);
        background: linear-gradient(135deg, #eef9f2 0%, #ffffff 70%);
        box-shadow: 0 8px 18px rgba(21, 115, 71, 0.12);
    }

    .tx-type-icon {
        width: 44px;
        height: 44px;
        border-radius: 0.8rem;
        background: #f1f6f3;
        color: var(--umkm-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
        transition: background 0.16s ease, color 0.16s ease;
    }

    .tx-type-choice.is-active .tx-type-icon {
        background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
        color: #ffffff;
        box-shadow: 0 6px 14px rgba(21, 115, 71, 0.2);
    }

    .tx-type-label {
        display: block;
        font-size: 0.92rem;
        font-weight: 800;
        color: var(--umkm-ink);
        line-height: 1.2;
    }

    .tx-type-desc {
        display: block;
        font-size: 0.75rem;
        color: var(--umkm-muted);
        margin-top: 0.15rem;
    }

    .tx-type-choice.is-active .tx-type-desc {
        color: var(--umkm-primary-dark);
    }

    .tx-input-group .input-group-text,
    .tx-price-group .input-group-text {
        background: #f7faf8;
        border-color: #d6e0da;
        color: var(--umkm-muted);
        font-size: 0.82rem;
    }

    .tx-input-group .input-group-text i {
        font-size: 0.9rem;
    }

    .tx-amount-input {
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--umkm-ink);
    }

    .tx-preset-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--umkm-muted);
        margin-bottom: 0.4rem;
    }

    .tx-preset {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.38rem 0.8rem;
        border-radius: 999px;
        border: 1px solid var(--umkm-border);
        background: #ffffff;
        color: #36453e;
        font-size: 0.78rem;
        font-weight: 600;
        transition: all 0.14s ease;
    }

    .tx-preset:hover {
        border-color: var(--umkm-primary);
        background: var(--umkm-primary-soft);
        color: var(--umkm-primary-dark);
    }

    .tx-preset.is-done {
        border-color: var(--umkm-primary-border);
        background: var(--umkm-primary-soft);
        color: var(--umkm-primary-dark);
    }

    .tx-product-box {
        background: linear-gradient(135deg, #f7fcf9 0%, #ffffff 65%, #eff9f3 100%);
        border: 1px solid var(--umkm-primary-border);
        border-radius: 0.9rem;
        padding: 1rem 1.15rem;
    }

    .tx-product-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.7rem;
        background: var(--umkm-primary-soft);
        color: var(--umkm-primary-dark);
        border: 1px solid var(--umkm-primary-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .tx-details-toggle {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.8rem 1rem;
        border-radius: 0.8rem;
        border: 1px solid var(--umkm-border);
        background: #ffffff;
        color: var(--umkm-ink);
        font-size: 0.86rem;
        transition: border-color 0.15s ease, background 0.15s ease;
    }

    .tx-details-toggle:hover {
        border-color: var(--umkm-primary-border);
        background: #fbfdfc;
    }

    .tx-chevron {
        transition: transform 0.2s ease;
        color: var(--umkm-muted);
        font-size: 0.85rem;
    }

    .tx-details-toggle[aria-expanded="true"] .tx-chevron {
        transform: rotate(180deg);
    }

    .tx-table-card {
        border: 1px solid var(--umkm-border);
        border-radius: 0.9rem;
        overflow: hidden;
        background: #fff;
    }

    .tx-table-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
        padding: 0.9rem 1rem;
        border-bottom: 1px solid var(--umkm-border);
        background: #fbfdfc;
    }

    .tx-table-head small {
        font-size: 0.75rem;
    }

    .tx-add-btn {
        border-radius: 0.6rem;
        white-space: nowrap;
    }

    .tx-table thead th {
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

    .tx-table tbody td {
        padding: 0.65rem;
        border-color: #edf2ef;
        vertical-align: top;
    }

    .tx-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .tx-table .form-control,
    .tx-table .form-select {
        min-width: 90px;
    }

    .tx-table .item-name {
        min-width: 190px;
    }

    .tx-table .tx-price-group {
        min-width: 150px;
    }

    .tx-line-total {
        display: inline-block;
        padding-top: 0.35rem;
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--umkm-primary-dark);
        white-space: nowrap;
    }

    .tx-delete-btn {
        border-radius: 0.55rem;
        padding: 0.32rem 0.5rem;
    }

    .tx-empty {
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

    .tx-empty i {
        font-size: 1.2rem;
        color: var(--umkm-primary);
    }

    .tx-table-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1rem;
        background: #fbfdfc;
        border-top: 1px solid var(--umkm-border);
    }

    .tx-details-total {
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
        font-size: 0.8rem;
        color: var(--umkm-muted);
    }

    .tx-details-total strong {
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--umkm-primary-dark);
    }

    .tx-hint {
        display: flex;
        gap: 0.4rem;
        align-items: flex-start;
        color: var(--umkm-muted);
        font-size: 0.76rem;
        margin-top: 0.65rem;
    }

    .tx-hpp-panel {
        display: flex;
        gap: 1.25rem;
        justify-content: space-between;
        align-items: center;
        padding: 1.15rem;
        margin-top: 1rem;
        border: 1px solid var(--umkm-primary-border);
        border-radius: 1rem;
        background: linear-gradient(135deg, #f4fbf7 0%, #ffffff 55%, #eaf7f0 100%);
    }

    .tx-hpp-eyebrow {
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

    .tx-hpp-copy h3 {
        font-size: 1.05rem;
        font-weight: 800;
        margin-bottom: 0.15rem;
        color: var(--umkm-ink);
    }

    .tx-hpp-copy p {
        color: var(--umkm-muted);
        font-size: 0.8rem;
    }

    .tx-hpp-meta {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid var(--umkm-primary-border);
        color: var(--umkm-primary-dark);
        font-size: 0.74rem;
        font-weight: 700;
    }

    .tx-hpp-stats {
        display: flex;
        gap: 0.65rem;
        flex-shrink: 0;
    }

    .tx-hpp-stat {
        min-width: 155px;
        padding: 0.8rem 0.95rem;
        border-radius: 0.8rem;
        background: #ffffff;
        border: 1px solid var(--umkm-border);
    }

    .tx-hpp-stat span {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--umkm-muted);
        margin-bottom: 0.2rem;
    }

    .tx-hpp-stat strong {
        display: block;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--umkm-ink);
        white-space: nowrap;
    }

    .tx-hpp-stat small {
        display: block;
        font-size: 0.68rem;
        color: var(--umkm-muted);
        margin-top: 0.15rem;
    }

    .tx-hpp-stat.primary {
        background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
        border-color: var(--umkm-primary);
        color: #fff;
        box-shadow: 0 8px 18px rgba(21, 115, 71, 0.18);
    }

    .tx-hpp-stat.primary span,
    .tx-hpp-stat.primary small {
        color: rgba(255, 255, 255, 0.78);
    }

    .tx-hpp-stat.primary strong {
        color: #fff;
    }

    .tx-summary {
        display: flex;
        gap: 1.25rem;
        justify-content: space-between;
        align-items: center;
        padding: 1.15rem;
        border: 1px solid var(--umkm-primary-border);
        border-radius: 1rem;
        background: linear-gradient(135deg, #f4fbf7 0%, #ffffff 55%, #eaf7f0 100%);
    }

    .tx-summary-copy {
        min-width: 0;
    }

    .tx-summary-eyebrow {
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

    .tx-summary-copy h3 {
        font-size: 1.05rem;
        font-weight: 800;
        margin-bottom: 0.2rem;
        color: var(--umkm-ink);
    }

    .tx-summary-copy p {
        color: var(--umkm-muted);
        font-size: 0.8rem;
    }

    .tx-summary-details {
        color: var(--umkm-muted);
        font-size: 0.78rem;
    }

    .tx-summary-stats {
        display: flex;
        gap: 0.65rem;
        flex-shrink: 0;
    }

    .tx-stat {
        min-width: 145px;
        padding: 0.8rem 0.95rem;
        border-radius: 0.8rem;
        background: #ffffff;
        border: 1px solid var(--umkm-border);
    }

    .tx-stat span {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--umkm-muted);
        margin-bottom: 0.2rem;
    }

    .tx-stat strong {
        display: block;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--umkm-ink);
        white-space: nowrap;
    }

    .tx-stat small {
        display: block;
        font-size: 0.68rem;
        color: var(--umkm-muted);
        margin-top: 0.15rem;
    }

    .tx-stat-primary {
        background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
        border-color: var(--umkm-primary);
        color: #fff;
        box-shadow: 0 8px 18px rgba(21, 115, 71, 0.18);
    }

    .tx-stat-primary span,
    .tx-stat-primary small {
        color: rgba(255, 255, 255, 0.78);
    }

    .tx-stat-primary strong {
        color: #fff;
    }

    .tx-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        padding-top: 1.35rem;
        margin-top: 1.5rem;
        border-top: 1px solid var(--umkm-border);
    }

    @media (max-width: 767.98px) {
        .tx-hero {
            padding: 1.15rem;
        }

        .tx-content {
            padding: 1.15rem;
        }

        .tx-title {
            font-size: 1.15rem;
        }

        .tx-hpp-panel {
            flex-direction: column;
            align-items: stretch;
        }

        .tx-hpp-stats {
            flex-direction: column;
            width: 100%;
        }

        .tx-hpp-stat {
            width: 100%;
        }

        .tx-summary {
            flex-direction: column;
            align-items: stretch;
        }

        .tx-summary-stats {
            flex-direction: column;
            width: 100%;
        }

        .tx-stat {
            width: 100%;
        }

        .tx-table-head {
            flex-direction: column;
            align-items: stretch;
        }

        .tx-table-head .tx-add-btn {
            width: 100%;
        }

        .tx-table thead {
            display: none;
        }

        .tx-table,
        .tx-table tbody,
        .tx-table tr,
        .tx-table td {
            display: block;
            width: 100%;
        }

        .tx-table tbody {
            padding: 0.65rem;
        }

        .tx-table tr {
            border: 1px solid var(--umkm-border);
            border-radius: 0.85rem;
            padding: 0.35rem 0.8rem 0.7rem;
            margin-bottom: 0.65rem;
            background: #fff;
        }

        .tx-table tr:last-child {
            margin-bottom: 0;
        }

        .tx-table tbody td,
        .tx-table tbody td.ps-3,
        .tx-table tbody td.pe-3 {
            border: 0;
            padding: 0.4rem 0;
        }

        .tx-table tbody td::before {
            content: attr(data-label);
            display: block;
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--umkm-muted);
            margin-bottom: 0.25rem;
        }

        .tx-table .item-name,
        .tx-table .tx-price-group {
            min-width: 0;
        }

        .tx-table .tx-subtotal-cell {
            text-align: left !important;
        }

        .tx-table .tx-td-actions {
            text-align: left !important;
            padding-top: 0.5rem !important;
        }

        .tx-actions .btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('txForm');
    const typeInput = document.getElementById('txTypeInput');
    const typeButtons = document.querySelectorAll('.tx-type-choice');
    const categorySelect = document.getElementById('categorySelect');
    const categoryLabel = document.getElementById('categoryLabel');
    const quickPresetGroup = document.getElementById('quickPresetGroup');
    const productFields = document.getElementById('productFields');
    const productNameInput = document.getElementById('productName');
    const expenseCategoryFields = document.getElementById('expenseCategoryFields');
    const expenseDynamicIcon = document.getElementById('expenseDynamicIcon');
    const expenseDynamicTitle = document.getElementById('expenseDynamicTitle');
    const expenseDynamicSubtitle = document.getElementById('expenseDynamicSubtitle');
    const expenseDynamicBadge = document.getElementById('expenseDynamicBadge');
    const expenseExtraNoteWrap = document.getElementById('expenseExtraNoteWrap');
    const expenseExtraNote = document.getElementById('expenseExtraNote');
    const payrollRowsBody = document.getElementById('payrollRowsBody');
    const addPayrollRowBtn = document.getElementById('addPayrollRowBtn');
    const payrollTotalLabel = document.getElementById('payrollTotalLabel');
    const payrollCountLabel = document.getElementById('payrollCountLabel');
    const payrollEmptyHint = document.getElementById('payrollEmptyHint');
    const payrollSection = document.getElementById('payrollSection');
    const payrollPositions = ['Chef','Kasir','Waiters','Admin','Produksi','Lainnya'];

    const amountMount = document.getElementById('amountMount');
    const summarySection = document.getElementById('summarySection');
    const descriptionFieldWrapper = document.getElementById('descriptionFieldWrapper');
    const categorySection = document.getElementById('categorySection');
    const categorySelectPrompt = document.getElementById('categorySelectPrompt');
    const formActions = document.getElementById('formActions');

    const expenseWrapper = document.getElementById('expenseDetailsWrapper');
    const detailsToggleWrapper = document.getElementById('detailsToggleWrapper');
    const detailsSection = document.getElementById('expenseDetailsSection');
    const detailsOptionalBadge = document.getElementById('detailsOptionalBadge');
    const detailsSectionTitle = document.getElementById('detailsSectionTitle');
    const detailsSectionSubtitle = document.getElementById('detailsSectionSubtitle');
    const tableTitle = document.getElementById('tableTitle');
    const tableSubtitle = document.getElementById('tableSubtitle');
    const emptyHintText = document.getElementById('emptyHintText');
    const itemsBody = document.getElementById('expenseItemsBody');
    const emptyHint = document.getElementById('emptyExpenseHint');
    const detailsTotalEl = document.getElementById('detailsTotal');
    const detailsCountEl = document.getElementById('detailsCount');
    const productionSummary = document.getElementById('productionSummary');
    const totalIngredientCostEl = document.getElementById('totalIngredientCost');
    const hppValueEl = document.getElementById('hppValue');
    const ingredientCountEl = document.getElementById('ingredientCount');
    const hppProductTitle = document.getElementById('hppProductTitle');
    const hppProductMeta = document.getElementById('hppProductMeta');
    const dateField = document.getElementById('dateField');
    const dateInput = document.getElementById('dateInput');
    const regularFieldsTemplate = document.getElementById('regularFieldsTemplate');

    // Field total & keterangan tidak dirender pada alur pembelian bahan produksi.
    // Jika pengguna beralih ke kategori pengeluaran biasa/pemasukan, field
    // dipasang kembali dari template â€” bukan sekadar disembunyikan dengan CSS.
    let amountField = document.getElementById('amountField');
    let descriptionField = document.getElementById('descriptionField');

    if (!amountField && regularFieldsTemplate) {
        const regularFragment = regularFieldsTemplate.content.cloneNode(true);
        amountField = regularFragment.querySelector('#amountField');
        descriptionField = regularFragment.querySelector('#descriptionField');
    }

    const amountInput = amountField ? amountField.querySelector('#amountInput') : null;
    const amountLabel = amountField ? amountField.querySelector('#amountLabel') : null;
    const amountHint = amountField ? amountField.querySelector('#amountHint') : null;
    const descriptionInput = descriptionField ? descriptionField.querySelector('#descriptionInput') : null;
    const summaryText = document.getElementById('summaryText');
    const summaryDate = document.getElementById('summaryDate');
    const summaryAmount = document.getElementById('summaryAmount');
    const summaryDetails = document.getElementById('summaryDetails');
    const summaryItemCount = document.getElementById('summaryItemCount');
    const summaryType = document.getElementById('summaryType');
    const templateHtml = document.getElementById('expenseRowTemplate').innerHTML;
    const ingredientData = @json($ingredientSuggestions);

    const ingredientLookup = {};
    Object.keys(ingredientData).forEach(function (key) {
        ingredientLookup[key.trim().toLowerCase()] = ingredientData[key];
    });

    const expenseCategoryConfig = {
        'Gaji Karyawan': {
            icon: 'bi-people',
            title: 'Detail Gaji Karyawan',
            subtitle: 'Catat pembayaran gaji beberapa karyawan dalam satu transaksi. Tanggal pembayaran memakai tanggal transaksi di atas.',
            amountLabel: 'Total Gaji Dibayarkan (Rp)',
            amountHint: 'Total dihitung otomatis dari nominal gaji tiap karyawan.',
            primaryLabel: 'Daftar Karyawan',
            secondaryLabel: '',
            extraLabel: 'Catatan tambahan'
        },
        'Sewa Tempat': {
            icon: 'bi-shop',
            title: 'Detail Sewa Tempat',
            subtitle: 'Catat periode sewa tempat usaha.',
            amountLabel: 'Total Biaya Sewa (Rp)',
            amountHint: 'Isi nominal sewa yang dibayarkan.',
            primaryLabel: 'Periode Sewa',
            secondaryLabel: 'Lokasi / Catatan',
            extraLabel: 'Catatan tambahan'
        },
        'Listrik': {
            icon: 'bi-lightning-charge',
            title: 'Detail Biaya Listrik',
            subtitle: 'Catat periode atau informasi tagihan listrik.',
            amountLabel: 'Total Biaya Listrik (Rp)',
            amountHint: 'Isi nominal pembayaran listrik.',
            primaryLabel: 'Periode / Keterangan Tagihan',
            secondaryLabel: 'No. Meter / ID Pelanggan',
            extraLabel: 'Catatan tambahan'
        },
        'Air': {
            icon: 'bi-droplet',
            title: 'Detail Biaya Air',
            subtitle: 'Catat periode atau informasi tagihan air.',
            amountLabel: 'Total Biaya Air (Rp)',
            amountHint: 'Isi nominal pembayaran air.',
            primaryLabel: 'Periode / Keterangan Tagihan',
            secondaryLabel: 'No. Pelanggan / Referensi',
            extraLabel: 'Catatan tambahan'
        },
        'Gas': {
            icon: 'bi-fire',
            title: 'Detail Biaya Gas',
            subtitle: 'Catat pembelian atau penggunaan gas.',
            amountLabel: 'Total Biaya Gas (Rp)',
            amountHint: 'Isi nominal pembelian gas.',
            primaryLabel: 'Jenis / Keperluan Gas',
            secondaryLabel: 'Jumlah / Catatan',
            extraLabel: 'Catatan tambahan'
        },
        'Internet & Pulsa': {
            icon: 'bi-wifi',
            title: 'Detail Internet & Pulsa',
            subtitle: 'Catat layanan komunikasi yang dibayar.',
            amountLabel: 'Total Biaya Internet & Pulsa (Rp)',
            amountHint: 'Isi nominal pembayaran internet/pulsa.',
            primaryLabel: 'Layanan / Paket',
            secondaryLabel: 'Nomor / Periode',
            extraLabel: 'Catatan tambahan'
        },
        'Transportasi': {
            icon: 'bi-truck',
            title: 'Detail Biaya Transportasi',
            subtitle: 'Catat keperluan transportasi atau pengiriman.',
            amountLabel: 'Total Biaya Transportasi (Rp)',
            amountHint: 'Isi nominal biaya transportasi.',
            primaryLabel: 'Tujuan / Keperluan',
            secondaryLabel: 'Catatan Tambahan',
            extraLabel: 'Catatan tambahan'
        },
        'Promosi & Iklan': {
            icon: 'bi-megaphone',
            title: 'Detail Promosi & Iklan',
            subtitle: 'Catat media dan kebutuhan promosi usaha.',
            amountLabel: 'Total Biaya Promosi (Rp)',
            amountHint: 'Isi nominal biaya promosi/iklan.',
            primaryLabel: 'Media / Platform',
            secondaryLabel: 'Nama Kampanye / Periode',
            extraLabel: 'Catatan tambahan'
        },
        'Perawatan & Perbaikan': {
            icon: 'bi-tools',
            title: 'Detail Perawatan & Perbaikan',
            subtitle: 'Catat aset yang dirawat atau diperbaiki.',
            amountLabel: 'Total Biaya Perawatan (Rp)',
            amountHint: 'Isi nominal biaya perawatan/perbaikan.',
            primaryLabel: 'Aset / Barang yang Dirawat',
            secondaryLabel: 'Detail Perawatan',
            extraLabel: 'Catatan tambahan'
        },
        'Kemasan': {
            icon: 'bi-box2',
            title: 'Detail Biaya Kemasan',
            subtitle: 'Catat pembelian kemasan untuk kebutuhan usaha.',
            amountLabel: 'Total Biaya Kemasan (Rp)',
            amountHint: 'Isi nominal pembelian kemasan.',
            primaryLabel: 'Jenis Kemasan',
            secondaryLabel: 'Jumlah / Catatan',
            extraLabel: 'Catatan tambahan'
        },
        '__default': {
            icon: 'bi-receipt',
            title: 'Detail Pengeluaran',
            subtitle: 'Isi informasi pengeluaran dengan jelas.',
            amountLabel: 'Total Biaya (Rp)',
            amountHint: 'Isi total uang yang dikeluarkan.',
            primaryLabel: 'Keterangan Pengeluaran',
            secondaryLabel: 'Catatan Tambahan',
            extraLabel: 'Catatan tambahan'
        }
    };

    let nextIndex = 0;
    let amountAutoFilled = false;
    let wasProduction = null;

    itemsBody.querySelectorAll('tr[data-index]').forEach(function (row) {
        nextIndex = Math.max(nextIndex, Number(row.dataset.index) + 1);
    });

    const detailsCollapse = (window.bootstrap && detailsSection)
        ? window.bootstrap.Collapse.getOrCreateInstance(detailsSection, { toggle: false })
        : null;

    const rupiah = (value) => 'Rp ' + (Math.round(Number(value) || 0)).toLocaleString('id-ID');

    function mountRegularFields() {
        if (!amountField || !dateField) return;
        const descNode = descriptionFieldWrapper || descriptionField;

        if (amountMount) {
            if (!amountField.isConnected) amountMount.appendChild(amountField);
        } else if (!amountField.isConnected) {
            dateField.parentNode.insertBefore(amountField, dateField);
        }
        if (descNode && !descNode.isConnected) {
            dateField.parentNode.insertBefore(descNode, dateField.nextSibling);
        }

        if (amountInput) {
            amountInput.disabled = false;
            if (amountInput.dataset.bound !== '1') {
                amountInput.dataset.bound = '1';
                amountInput.addEventListener('input', function () {
                    amountAutoFilled = false;
                    const r = computeItems();
                    updateSummary(r.total, r.count);
                });
            }
        }
    }

    function unmountRegularFields() {
        if (amountField && amountField.isConnected) amountField.remove();
        if (amountMount) amountMount.style.display = 'none';
        const descNode = descriptionFieldWrapper || descriptionField;
        if (descNode && descNode.isConnected) descNode.remove();

        if (amountInput) {
            amountInput.disabled = true;
            amountInput.required = false;
        }
    }

    function itemRows() {
        return Array.from(itemsBody.querySelectorAll('tr.tx-item-row'));
    }

    function selectedCategoryName() {
        const opt = categorySelect.options[categorySelect.selectedIndex];
        return opt && opt.value ? (opt.dataset.name || opt.textContent.trim()) : '';
    }

    function isProduction() {
        if (typeInput.value !== 'expense') return false;
        const opt = categorySelect.options[categorySelect.selectedIndex];
        return !!opt && opt.value !== '' && opt.dataset.production === '1';
    }

    function filterCategories(type) {
        let validSelected = false;
        Array.from(categorySelect.options).forEach(function (opt) {
            if (!opt.value) return;
            const match = opt.dataset.type === type;
            opt.hidden = !match;
            opt.disabled = !match;
            if (opt.selected && match) validSelected = true;
        });
        if (!validSelected) {
            categorySelect.value = '';
        }
    }

    function getExpenseConfig(name) {
        return expenseCategoryConfig[name] || expenseCategoryConfig['__default'];
    }

    function activeExpenseFieldBlock() {
        if (!expenseCategoryFields) return null;
        return expenseCategoryFields.querySelector('.tx-cat-fields.is-active');
    }

    function clearDynamicFieldValues() {
        if (!expenseCategoryFields) return;
        expenseCategoryFields.querySelectorAll('.tx-dyn').forEach(function (el) {
            el.value = '';
            el.required = false;
        });
        if (expenseExtraNote) expenseExtraNote.value = '';
        if (payrollRowsBody) payrollRowsBody.innerHTML = '';
        if (payrollTotalLabel) payrollTotalLabel.textContent = 'Rp 0';
        if (payrollCountLabel) payrollCountLabel.textContent = '0 karyawan';
        if (payrollEmptyHint) payrollEmptyHint.classList.add('d-none');
    }

    function parseDescriptionToDynamic(desc) {
        const raw = (desc || '').trim();
        if (!raw) return { primary: '', secondary: '', extra: '' };
        const parts = raw.split(' | ').map(function (p) { return p.trim(); }).filter(Boolean);
        if (parts.length === 0) return { primary: '', secondary: '', extra: '' };
        if (parts.length === 1) return { primary: parts[0], secondary: '', extra: '' };
        if (parts.length === 2) return { primary: parts[0], secondary: parts[1], extra: '' };
        return { primary: parts[0], secondary: parts[1], extra: parts.slice(2).join(' | ') };
    }

    function prefillExpenseDynamicFields() {
        if (!expenseCategoryFields || !descriptionInput) return;
        const block = activeExpenseFieldBlock();
        if (!block) return;
        const parsed = parseDescriptionToDynamic(descriptionInput.value);
        const primary = block.querySelector('[data-role="primary"]');
        const secondary = block.querySelector('[data-role="secondary"]');
        if (primary) primary.value = parsed.primary;
        if (secondary) secondary.value = parsed.secondary;
        if (expenseExtraNote) expenseExtraNote.value = parsed.extra;
    }

    function composeExpenseDescription() {
        if (!descriptionInput) return;
        const expense = typeInput.value === 'expense';
        const production = isProduction();
        if (!expense || production) return;

        const block = activeExpenseFieldBlock();
        if (!block) return;

        const primary = (block.querySelector('[data-role="primary"]')?.value || '').trim();
        const secondary = (block.querySelector('[data-role="secondary"]')?.value || '').trim();
        const extra = (expenseExtraNote?.value || '').trim();

        const parts = [];
        if (primary) parts.push(primary);
        if (secondary) parts.push(secondary);
        if (extra) parts.push(extra);
        descriptionInput.value = parts.join(' | ');
    }

    function payrollRows() {
        return payrollRowsBody ? Array.from(payrollRowsBody.querySelectorAll('.payroll-row')) : [];
    }

    function setPayrollAmountState(isPayroll) {
        if (!amountInput || !amountField) return;
        if (isPayroll) {
            amountInput.readOnly = true;
            amountInput.required = false;
            amountInput.min = '0';
            amountInput.classList.add('bg-light');
            amountInput.placeholder = 'Otomatis dari daftar gaji';
            if (amountHint) amountHint.textContent = 'Total dihitung otomatis dari nominal gaji tiap karyawan.';
        } else {
            amountInput.readOnly = false;
            amountInput.required = true;
            amountInput.min = '1';
            amountInput.classList.remove('bg-light');
            amountInput.placeholder = 'Contoh: 250000';
        }
    }

    function renumberPayrollRows() {
        payrollRows().forEach(function (row, i) {
            row.dataset.index = String(i);
            row.querySelectorAll('[data-field]').forEach(function (el) {
                const field = el.getAttribute('data-field');
                el.name = 'items[' + i + '][' + field + ']';
            });
        });
    }

    function updatePayrollTotal() {
        const rows = payrollRows();
        let total = 0;
        let count = 0;
        rows.forEach(function (row) {
            const name = (row.querySelector('[data-field="name"]')?.value || '').trim();
            const amount = parseInt(row.querySelector('[data-field="unit_price"]')?.value || '0', 10) || 0;
            const roleSelect = row.querySelector('.payroll-role-select');
            const roleOther = row.querySelector('.payroll-role-other');
            const unitHidden = row.querySelector('[data-field="unit"]');
            let role = roleSelect ? roleSelect.value : 'Karyawan';
            if (role === 'Lainnya' && roleOther) {
                const custom = roleOther.value.trim();
                role = custom ? custom : 'Lainnya';
            }
            if (unitHidden) unitHidden.value = role || 'Karyawan';
            const qtyHidden = row.querySelector('[data-field="quantity"]');
            if (qtyHidden) qtyHidden.value = '1';

            if (name) count++;
            if (amount > 0) total += amount;
        });

        if (payrollTotalLabel) payrollTotalLabel.textContent = rupiah(total);
        if (payrollCountLabel) payrollCountLabel.textContent = count + ' karyawan';
        if (payrollEmptyHint) payrollEmptyHint.classList.toggle('d-none', rows.length > 0);

        // set hidden/real amount input as total
        if (amountInput) {
            amountInput.value = total > 0 ? String(total) : '';
        }
        // compose description
        composePayrollDescription();
        return { total: total, count: count };
    }

    function composePayrollDescription() {
        if (!descriptionInput) return;
        if (!(typeInput.value === 'expense' && selectedCategoryName() === 'Gaji Karyawan' && !isProduction())) return;
        const rows = payrollRows();
        const parts = [];
        rows.forEach(function (row) {
            const name = (row.querySelector('[data-field="name"]')?.value || '').trim();
            const amount = parseInt(row.querySelector('[data-field="unit_price"]')?.value || '0', 10) || 0;
            const roleSelect = row.querySelector('.payroll-role-select');
            const roleOther = row.querySelector('.payroll-role-other');
            let role = roleSelect ? roleSelect.value : '';
            if (role === 'Lainnya' && roleOther && roleOther.value.trim()) role = roleOther.value.trim();
            if (name) {
                let label = name;
                if (role) label += ' (' + role + ')';
                if (amount > 0) label += ' ' + rupiah(amount);
                parts.push(label);
            }
        });
        const summary = parts.length ? ('Gaji: ' + parts.join(', ')) : '';
        descriptionInput.value = summary.length > 240 ? summary.slice(0, 237) + '...' : summary;
    }

    function addPayrollRow(data) {
        if (!payrollRowsBody) return;
        const idx = payrollRows().length;
        const name = data?.name || '';
        const unit = data?.unit || 'Karyawan';
        const amount = data?.unit_price ?? '';
        const presetRoles = ['Chef','Kasir','Waiters','Admin','Produksi'];
        const isPreset = presetRoles.includes(unit);
        const roleValue = isPreset ? unit : (unit ? 'Lainnya' : '');
        const otherValue = (!isPreset && unit && unit !== 'Karyawan') ? unit : '';

        const tr = document.createElement('tr');
        tr.className = 'payroll-row';
        tr.dataset.index = String(idx);
        tr.innerHTML = `
            <td data-label="Nama Karyawan">
                <input type="text" class="form-control form-control-sm payroll-name" data-field="name" name="items[${idx}][name]" placeholder="Nama karyawan" value="${escapeHtml(name)}">
            </td>
            <td data-label="Posisi/Jabatan">
                <select class="form-select form-select-sm payroll-role-select">
                    <option value="">Pilih posisi</option>
                    <option value="Chef">Chef</option>
                    <option value="Kasir">Kasir</option>
                    <option value="Waiters">Waiters</option>
                    <option value="Admin">Admin</option>
                    <option value="Produksi">Produksi</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
                <input type="text" class="form-control form-control-sm payroll-role-other mt-2 ${roleValue === 'Lainnya' ? '' : 'd-none'}" placeholder="Tulis posisi/jabatan">
                <input type="hidden" data-field="unit" name="items[${idx}][unit]" value="${escapeHtml(unit || 'Karyawan')}">
                <input type="hidden" data-field="quantity" name="items[${idx}][quantity]" value="1">
            </td>
            <td data-label="Nominal Gaji (Rp)">
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rp</span>
                    <input type="number" min="1" step="1" class="form-control payroll-amount" data-field="unit_price" name="items[${idx}][unit_price]" placeholder="0" value="${amount !== '' ? String(amount) : ''}">
                </div>
            </td>
            <td class="text-end td-action">
                <button type="button" class="btn btn-outline-danger btn-sm payroll-remove" title="Hapus"><i class="bi bi-trash"></i></button>
            </td>
        `;
        payrollRowsBody.appendChild(tr);

        const roleSelect = tr.querySelector('.payroll-role-select');
        const roleOther = tr.querySelector('.payroll-role-other');
        if (roleSelect) roleSelect.value = roleValue;
        if (roleOther) roleOther.value = otherValue;

        function onRoleChange() {
            const v = roleSelect.value;
            roleOther.classList.toggle('d-none', v !== 'Lainnya');
            if (v !== 'Lainnya') roleOther.value = '';
            updatePayrollTotal();
            updateSummary();
        }
        roleSelect.addEventListener('change', onRoleChange);
        roleOther.addEventListener('input', function () { updatePayrollTotal(); updateSummary(); });

        tr.querySelectorAll('.payroll-name, .payroll-amount').forEach(function (el) {
            el.addEventListener('input', function () { updatePayrollTotal(); updateSummary(); });
        });
        tr.querySelector('.payroll-remove').addEventListener('click', function () {
            tr.remove();
            renumberPayrollRows();
            updatePayrollTotal();
            updateSummary();
        });

        renumberPayrollRows();
        updatePayrollTotal();
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function clearPayrollRows() {
        if (payrollRowsBody) payrollRowsBody.innerHTML = '';
        updatePayrollTotal();
    }

    function initPayrollFromExisting() {
        if (!payrollRowsBody) return;
        // Only for Gaji Karyawan category (edit/create old value)
        const isPayroll = (typeInput.value === 'expense' && selectedCategoryName() === 'Gaji Karyawan' && !isProduction());
        payrollRowsBody.innerHTML = '';
        if (!isPayroll) return;

        const existing = @json($existingItems ?? []);
        // For payroll edit: existing items represent employees (name, unit=role, quantity=1, unit_price=salary)
        if (Array.isArray(existing) && existing.length > 0) {
            existing.forEach(function (it) {
                addPayrollRow({
                    name: it.name || '',
                    unit: it.unit || 'Karyawan',
                    unit_price: it.unit_price || 0,
                    quantity: 1
                });
            });
        } else {
            addPayrollRow();
        }
        updatePayrollTotal();
    }

    function syncExpenseCategoryFields() {
        if (!expenseCategoryFields) return;
        const expense = typeInput.value === 'expense';
        const production = isProduction();
        const name = selectedCategoryName();
        const show = expense && !production && !!name;
        const isPayroll = (expense && !production && name === 'Gaji Karyawan');

        // reset all blocks first: only active category block will be shown
        expenseCategoryFields.querySelectorAll('.tx-cat-fields').forEach(function (el) {
            el.classList.remove('is-active');
            el.querySelectorAll('.tx-dyn').forEach(function (inp) {
                inp.required = false;
                inp.disabled = true; // prevent hidden fields from being submitted/validated
            });
        });

        expenseCategoryFields.style.display = show ? '' : 'none';

        // Hide original description for non-production expense (dynamic fields compose description).
        // Show it only for income AFTER category is selected.
        const descNode = descriptionFieldWrapper || document.getElementById('descriptionField');
        const showIncomeDesc = (!expense && !!name);
        if (descNode) descNode.style.display = showIncomeDesc ? '' : 'none';
        if (descriptionInput) {
            descriptionInput.readOnly = (expense && !production);
            descriptionInput.required = false;
            descriptionInput.disabled = !showIncomeDesc;
        }

        // Payroll-specific amount state
        setPayrollAmountState(isPayroll);

        // Disable payroll inputs when not payroll
        if (payrollRowsBody) {
            payrollRowsBody.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                el.disabled = !isPayroll;
            });
        }
        if (addPayrollRowBtn) addPayrollRowBtn.disabled = !isPayroll;

        if (!show) {
            if (expenseExtraNoteWrap) expenseExtraNoteWrap.classList.add('d-none');
            if (expenseExtraNote) { expenseExtraNote.disabled = true; }
            return;
        }

        const config = getExpenseConfig(name);
        const block = expenseCategoryFields.querySelector('.tx-cat-fields[data-cat="' + CSS.escape(name) + '"]')
            || expenseCategoryFields.querySelector('.tx-cat-fields[data-cat="__default"]');

        if (block) {
            block.classList.add('is-active');
            block.querySelectorAll('.tx-dyn').forEach(function (inp) { inp.disabled = false; });
            const primary = block.querySelector('[data-role="primary"]');
            if (primary) primary.required = true;
        }

        if (expenseDynamicIcon) expenseDynamicIcon.className = 'bi ' + (config.icon || 'bi-receipt');
        if (expenseDynamicTitle) expenseDynamicTitle.textContent = config.title || 'Detail Pengeluaran';
        if (expenseDynamicSubtitle) expenseDynamicSubtitle.textContent = config.subtitle || 'Isi informasi pengeluaran dengan jelas.';
        if (expenseDynamicBadge) expenseDynamicBadge.textContent = name || 'Pengeluaran';

        // Extra note not needed for payroll (keep UI clean)
        const showExtra = !isPayroll;
        if (expenseExtraNoteWrap) expenseExtraNoteWrap.classList.toggle('d-none', !showExtra);
        if (expenseExtraNote) {
            expenseExtraNote.disabled = !showExtra;
            expenseExtraNote.placeholder = config.extraLabel ? (config.extraLabel + ' (opsional)') : 'Catatan tambahan (opsional)';
        }

        // Update amount label/hint to match category
        if (amountLabel && amountHint) {
            amountLabel.innerHTML = (config.amountLabel || 'Total Biaya (Rp)') + ' <span class="text-danger">*</span>';
            amountHint.textContent = config.amountHint || 'Isi total uang yang dikeluarkan.';
        }

        // When payroll active, ensure at least one row exists and totals synced
        if (isPayroll) {
            if (payrollRows().length === 0) addPayrollRow();
            updatePayrollTotal();
        }
    }

    function updateAmountLabel() {
        if (!amountLabel || !amountHint) return;

        const name = selectedCategoryName();

        if (typeInput.value !== 'expense') {
            amountLabel.innerHTML = 'Jumlah Pemasukan (Rp) <span class="text-danger">*</span>';
            amountHint.textContent = 'Isi total uang yang diterima.';
            return;
        }

        if (isProduction()) {
            amountLabel.innerHTML = 'Total Biaya (Rp) <span class="text-danger">*</span>';
            amountHint.textContent = 'Isi total uang yang dikeluarkan.';
            return;
        }

        const config = getExpenseConfig(name);
        amountLabel.innerHTML = (config.amountLabel || 'Total Biaya (Rp)') + ' <span class="text-danger">*</span>';
        amountHint.textContent = config.amountHint || 'Isi total uang yang dikeluarkan.';
    }

    function syncProductInfo() {
        const productName = productNameInput ? productNameInput.value.trim() : '';

        if (hppProductTitle) {
            hppProductTitle.textContent = productName || 'HPP per Produk';
        }

        if (hppProductMeta) {
            hppProductMeta.textContent = productName || 'Belum ada produk dipilih';
        }
    }

    function syncMode() {
        const expense = typeInput.value === 'expense';
        const production = isProduction();
        const hasCategory = !!selectedCategoryName();

        // Kategori tetap tampil sejak awal. Detail form baru muncul setelah kategori dipilih.
        if (categorySection) categorySection.style.display = '';
        if (categorySelectPrompt) categorySelectPrompt.style.display = hasCategory ? 'none' : '';
        if (quickPresetGroup) quickPresetGroup.style.display = expense ? '' : 'none';

        // Total biaya produksi dihitung dari rincian, jadi input nominal manual
        // dan keterangan dilepas sepenuhnya dari DOM pada alur ini.
        form.classList.toggle('is-production', production);
        if (production) {
            unmountRegularFields();
        } else {
            mountRegularFields();
        }

        // Sembunyikan field detail sampai kategori dipilih (tampilan awal bersih)
        const showAmount = !production && hasCategory;
        if (amountMount) amountMount.style.display = showAmount ? '' : 'none';
        if (amountField) amountField.style.display = showAmount ? '' : 'none';
        if (amountInput) {
            amountInput.disabled = !showAmount;
            // required is handled by payroll/non-payroll logic below
            amountInput.required = showAmount && !(expense && !production && selectedCategoryName() === 'Gaji Karyawan');
        }
        if (dateField) dateField.style.display = hasCategory ? '' : 'none';
        if (dateInput) {
            dateInput.disabled = !hasCategory;
            dateInput.required = !!hasCategory;
        }
        if (summarySection) summarySection.style.display = hasCategory ? '' : 'none';
        // Tombol aksi tetap tampil; field yang wajib baru aktif setelah kategori dipilih.

        // PENTING: Section "Rincian Bahan / Pos" HANYA untuk kategori Bahan Baku.
        if (expenseWrapper) expenseWrapper.style.display = production ? '' : 'none';

        // Non-aktifkan input rincian saat section disembunyikan agar tidak terkirim/tervalidasi.
        itemRows().forEach(function (row) {
            row.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                if (el.classList.contains('remove-item')) {
                    el.disabled = !production;
                    return;
                }
                el.disabled = !production;
            });
        });

        if (productFields) productFields.style.display = production ? '' : 'none';
        if (productionSummary) productionSummary.classList.toggle('d-none', !production);
        if (detailsToggleWrapper) detailsToggleWrapper.classList.toggle('d-none', !production ? true : false);
        if (detailsOptionalBadge) detailsOptionalBadge.classList.add('d-none'); // section hanya untuk Bahan Baku

        if (categoryLabel) categoryLabel.textContent = expense ? 'Kategori Pengeluaran' : 'Kategori Pemasukan';

        if (detailsSectionTitle) detailsSectionTitle.textContent = 'Rincian Bahan';
        if (detailsSectionSubtitle) detailsSectionSubtitle.textContent = 'Masukkan bahan yang dibeli. Total biaya bahan menjadi HPP produk.';
        if (tableTitle) tableTitle.textContent = 'Bahan Baku Produk';
        if (tableSubtitle) tableSubtitle.textContent = 'Pilih bahan tersedia atau ketik bahan baru.';
        if (emptyHintText) emptyHintText.textContent = 'Belum ada bahan. Klik Tambah Bahan untuk mulai menghitung HPP.';

        if (production && detailsCollapse && wasProduction !== true) {
            detailsCollapse.show();
        }

        wasProduction = production;
        syncProductInfo();
        syncExpenseCategoryFields();
        updateAmountLabel();

        // Re-apply payroll amount state after updateAmountLabel
        if (expense && !production && selectedCategoryName() === 'Gaji Karyawan') {
            setPayrollAmountState(true);
        }
        recalcItems();
    }

    function computeItems() {
        let total = 0;
        let count = 0;

        itemRows().forEach(function (row) {
            const name = row.querySelector('.item-name').value.trim();
            const qty = Number(row.querySelector('.item-qty').value) || 0;
            const price = Number(row.querySelector('.item-price').value) || 0;
            const subtotal = Math.round(qty * price);

            row.querySelector('.item-subtotal').textContent = rupiah(subtotal);

            if (name !== '' && qty > 0) {
                total += subtotal;
                count++;
            }
        });

        return { total: total, count: count };
    }

    function updateSummary(total, count) {
        if (total === undefined || count === undefined) {
            const result = computeItems();
            total = result.total;
            count = result.count;
        }

        const expense = typeInput.value === 'expense';
        const production = isProduction();
        const name = selectedCategoryName();
        const productName = productNameInput ? productNameInput.value.trim() : '';

        summaryText.textContent = (expense ? 'Pengeluaran' : 'Pemasukan') + ' Â· ' + (name || 'Belum pilih kategori');
        summaryType.textContent = expense ? 'Pengeluaran' : 'Pemasukan';

        if (dateInput.value) {
            const d = new Date(dateInput.value + 'T00:00:00');
            summaryDate.textContent = 'Tanggal: ' + (isNaN(d) ? dateInput.value : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));
        } else {
            summaryDate.textContent = 'Tanggal: -';
        }

        // Pada alur produksi, ringkasan memakai total rincian bahan â€” bukan
        // nilai input nominal manual yang memang tidak ada di form.
        summaryAmount.textContent = rupiah(production ? total : (amountInput ? amountInput.value : 0));

                if (!expense) {
            summaryDetails.textContent = 'Rincian bahan hanya untuk pengeluaran';
            summaryItemCount.textContent = '?';
            return;
        }

        // Section rincian disembunyikan total untuk semua kategori selain Bahan Baku.
        if (!production) {
            if (name === 'Gaji Karyawan') {
                const rows = payrollRows();
                const names = [];
                rows.forEach(function (row) {
                    const n = (row.querySelector('[data-field="name"]')?.value || '').trim();
                    const amt = parseInt(row.querySelector('[data-field="unit_price"]')?.value || '0', 10) || 0;
                    const roleSelect = row.querySelector('.payroll-role-select');
                    const roleOther = row.querySelector('.payroll-role-other');
                    let role = roleSelect ? roleSelect.value : '';
                    if (role === 'Lainnya' && roleOther && roleOther.value.trim()) role = roleOther.value.trim();
                    if (n) names.push(n + (role ? ' (' + role + ')' : '') + (amt > 0 ? ' - ' + rupiah(amt) : ''));
                });
                summaryDetails.textContent = names.length ? ('Karyawan: ' + names.join('; ')) : 'Belum ada data karyawan';
                summaryItemCount.textContent = names.length + ' karyawan';
                // ensure amount reflects payroll total
                const pr = updatePayrollTotal();
                summaryAmount.textContent = rupiah(pr.total);
                return;
            }
            summaryDetails.textContent = name ? ('Kategori: ' + name) : 'Pilih kategori pengeluaran';
            summaryItemCount.textContent = '?';
            return;
        }

        const productText = productName ? ('Produk: ' + productName + ' ? ') : '';

        if (count > 0) {
            summaryDetails.textContent = productText + count + ' bahan terisi, total ' + rupiah(total);
            summaryItemCount.textContent = count + ' bahan';
        } else {
            summaryDetails.textContent = productText + 'Belum ada rincian bahan';
            summaryItemCount.textContent = '0 bahan';
        }
    }

    function recalcItems() {
        const rows = itemRows();
        emptyHint.classList.toggle('d-none', rows.length > 0);

        const result = computeItems();
        const production = isProduction();

        detailsTotalEl.textContent = rupiah(result.total);
        detailsCountEl.textContent = result.count > 0
            ? result.count + ' bahan terisi'
            : 'Belum ada bahan terisi';

        if (production) {
            totalIngredientCostEl.textContent = rupiah(result.total);
            hppValueEl.textContent = rupiah(result.total);
            ingredientCountEl.textContent = result.count + ' bahan';
            syncProductInfo();
        }

        if (typeInput.value !== 'expense') {
            updateAmountLabel();
            updateSummary(result.total, result.count);
            return;
        }

        if (production) {
            // Total biaya produksi selalu dihitung ulang dari seluruh rincian bahan.
            if (amountInput) {
                amountInput.value = result.count > 0 ? result.total : '';
            }
            amountAutoFilled = result.count > 0;
        } else if (result.count > 0) {
            // Isi otomatis hanya selama nominal belum diubah manual oleh pengguna.
            if (amountInput && (!Number(amountInput.value) || amountAutoFilled)) {
                amountInput.value = result.total;
                amountAutoFilled = true;
            }
            if (amountHint) {
                amountHint.textContent = 'Total rincian saat ini ' + rupiah(result.total) + '. Nominal total di atas tetap yang disimpan.';
            }
        } else {
            // Nominal yang sebelumnya terisi otomatis dari rincian ikut dibersihkan
            // saat semua rincian dihapus, supaya tidak menyisakan total lama.
            if (amountAutoFilled && amountInput) {
                amountInput.value = '';
                amountAutoFilled = false;
            }
            updateAmountLabel();
        }

        updateSummary(result.total, result.count);
    }

    function applyIngredientSuggestion(row) {
        const nameInput = row.querySelector('.item-name');
        const data = ingredientLookup[nameInput.value.trim().toLowerCase()];
        if (!data) return;

        const unitSelect = row.querySelector('.item-unit');
        if (data.unit) {
            if (!Array.from(unitSelect.options).some((opt) => opt.value === data.unit)) {
                const opt = document.createElement('option');
                opt.value = data.unit;
                opt.textContent = data.unit;
                unitSelect.appendChild(opt);
            }
            unitSelect.value = data.unit;
        }

        const priceInput = row.querySelector('.item-price');
        if (!Number(priceInput.value) && data.unit_price) {
            priceInput.value = data.unit_price;
        }

        recalcItems();
    }

    function bindRow(row) {
        row.querySelector('.item-name').addEventListener('input', recalcItems);
        row.querySelector('.item-name').addEventListener('change', function () {
            applyIngredientSuggestion(row);
        });
        row.querySelector('.item-qty').addEventListener('input', recalcItems);
        row.querySelector('.item-price').addEventListener('input', recalcItems);
        row.querySelector('.remove-item').addEventListener('click', function () {
            row.remove();
            recalcItems();
        });
    }

    function addRow() {
        // Gunakan <tbody> sebagai konteks agar <tr> dari template diparse dengan benar.
        const wrapper = document.createElement('tbody');
        wrapper.innerHTML = templateHtml.replaceAll('__INDEX__', nextIndex++);
        const row = wrapper.firstElementChild;
        itemsBody.appendChild(row);
        bindRow(row);
        recalcItems();
        row.querySelector('.item-name').focus();
        return row;
    }

    function switchType(newType) {
        const prev = typeInput.value;
        typeInput.value = newType;

        typeButtons.forEach(function (btn) {
            const active = btn.dataset.type === newType;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        // Kategori tetap tampil; pastikan section terlihat.

        if (prev !== newType) {
            clearDynamicFieldValues();
            if (descriptionInput) descriptionInput.value = '';
            if (amountInput) amountInput.value = '';
        }

        filterCategories(newType);
        amountAutoFilled = false;
        wasProduction = null;
        syncMode();
        const r = computeItems();
        updateSummary(r.total, r.count);
    }

    typeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            switchType(btn.dataset.type);
        });
    });

    document.getElementById('addExpenseItemBtn').addEventListener('click', addRow);
    if (addPayrollRowBtn) {
        addPayrollRowBtn.addEventListener('click', function () {
            addPayrollRow();
            updatePayrollTotal();
            updateSummary();
        });
    }

    categorySelect.addEventListener('change', function () {
        // reset dynamic values when category changes to avoid mixing categories
        clearDynamicFieldValues();
        if (descriptionInput) descriptionInput.value = '';
        wasProduction = null;
        syncMode();
        if (selectedCategoryName() === 'Gaji Karyawan' && typeInput.value === 'expense' && !isProduction()) {
            // start with one empty row
            if (payrollRows().length === 0) addPayrollRow();
            updatePayrollTotal();
            composePayrollDescription();
        } else {
            composeExpenseDescription();
        }
        const r = computeItems();
        updateSummary(r.total, r.count);
    });

    if (productNameInput) {
        productNameInput.addEventListener('input', function () {
            syncProductInfo();
            const r = computeItems();
            updateSummary(r.total, r.count);
        });
    }

    function bindAmountInput() {
        if (!amountInput || amountInput.dataset.bound === '1') return;
        amountInput.dataset.bound = '1';
        amountInput.addEventListener('input', function () {
            amountAutoFilled = false;
            const r = computeItems();
            updateSummary(r.total, r.count);
        });
    }
    bindAmountInput();

    if (dateInput) {
        dateInput.addEventListener('change', function () {
            const r = computeItems();
            updateSummary(r.total, r.count);
        });
    }

    // Dynamic expense fields -> compose description
    if (expenseCategoryFields) {
        expenseCategoryFields.querySelectorAll('.tx-dyn').forEach(function (el) {
            el.addEventListener('input', function () {
                composeExpenseDescription();
                const r = computeItems();
                updateSummary(r.total, r.count);
            });
        });
    }
    if (expenseExtraNote) {
        expenseExtraNote.addEventListener('input', function () {
            composeExpenseDescription();
            const r = computeItems();
            updateSummary(r.total, r.count);
        });
    }

    // Ensure description is composed before submit (source of truth for non-production expense)
    if (form) {
        form.addEventListener('submit', function () {
            if (typeInput.value === 'expense' && !isProduction()) {
                const name = selectedCategoryName();
                if (name === 'Gaji Karyawan') {
                    updatePayrollTotal(); // sets amountInput value
                    composePayrollDescription();
                } else {
                    composeExpenseDescription();
                }
            }
        });
    }

    if (quickPresetGroup) {
        document.querySelectorAll('.tx-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                // Preset hanya memilih kategori & mengarahkan ke kolom total,
                // supaya pemilik tidak perlu mengisi item satu per satu.
                categorySelect.value = btn.dataset.category;
                if (descriptionInput && !descriptionInput.value.trim()) {
                    descriptionInput.value = btn.dataset.categoryName === 'Bahan Baku'
                        ? 'Belanja bahan baku'
                        : btn.dataset.categoryName;
                }
                wasProduction = null;
                syncMode();
                updateSummary();
                amountInput.focus();
                amountInput.select();
            });
        });
    }

    // Baris rincian yang masih kosong tidak perlu dikirim ke server.
    form.addEventListener('submit', function () {
        if (typeInput.value !== 'expense') {
            itemsBody.innerHTML = '';
        } else {
            itemRows().forEach(function (row) {
                if (row.querySelector('.item-name').value.trim() === '') {
                    row.remove();
                }
            });
        }

        // Rapikan indeks agar data yang dikirim selalu berurutan.
        itemRows().forEach(function (row, index) {
            row.dataset.index = String(index);
            row.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(/items\[\d+\]/, 'items[' + index + ']');
            });
        });

        recalcItems();
    });

    itemsBody.querySelectorAll('tr[data-index]').forEach(bindRow);
    filterCategories(typeInput.value);

    // Saat mengubah transaksi lama yang nominalnya sama dengan total rincian,
    // anggap nominal itu hasil hitung otomatis agar ikut menyesuaikan bila
    // jumlah/harga bahan diubah.
    const initialItems = computeItems();
    if (amountInput
        && typeInput.value === 'expense'
        && initialItems.count > 0
        && Number(amountInput.value) === initialItems.total) {
        amountAutoFilled = true;
    }

    syncMode();
    // Prefill dynamic fields for existing non-production expense (edit mode)
    if (typeInput.value === 'expense' && !isProduction()) {
        if (selectedCategoryName() === 'Gaji Karyawan') {
            initPayrollFromExisting();
            updatePayrollTotal();
        } else {
            prefillExpenseDynamicFields();
            composeExpenseDescription();
        }
    }
    const _r = computeItems();
    updateSummary(_r.total, _r.count);
});
</script>
@endpush

