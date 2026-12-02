@extends('layouts.app')

@php
    $editing = (bool) $transaction;
    $activeType = old('type', $transaction?->category?->type ?? $defaultType ?? 'expense');
    $existingItems = old('items', $transaction && $transaction->expenseItems->isNotEmpty()
        ? $transaction->expenseItems->map(fn ($i) => [
            'name' => $i->name,
            'quantity' => (float) $i->quantity,
            'unit' => $i->unit,
            'unit_price' => $i->unit_price,
        ])->toArray()
        : []);
@endphp

@section('title', $editing ? 'Ubah Transaksi' : 'Catat Transaksi')
@section('page-title', $editing ? 'Ubah Transaksi' : ($activeType === 'expense' ? 'Catat Belanja & Biaya' : 'Catat Pemasukan'))
@section('page-subtitle', 'Catat rincian bahan baku (cabai, bawang, dll), gas, listrik, gaji, sewa tempat, atau pemasukan lainnya')

@section('page-actions')
    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Riwayat Uang Masuk & Keluar
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <form method="POST" action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}" class="umkm-card p-4" id="txForm">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <input type="hidden" name="type" id="txTypeInput" value="{{ $activeType }}">

            <!-- Jenis Transaksi Switch -->
            <div class="btn-group w-100 mb-4" role="group">
                <button type="button" class="btn {{ $activeType === 'expense' ? 'btn-umkm' : 'btn-outline-secondary' }} type-toggle-btn" data-type="expense">
                    <i class="bi bi-arrow-up-right-circle me-1"></i> Pengeluaran (Bahan Baku, Gas, Listrik, Gaji, Sewa)
                </button>
                <button type="button" class="btn {{ $activeType === 'income' ? 'btn-umkm' : 'btn-outline-secondary' }} type-toggle-btn" data-type="income">
                    <i class="bi bi-arrow-down-left-circle me-1"></i> Pemasukan Lainnya
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kategori Transaksi <span class="text-danger">*</span></label>
                    <select name="category_id" id="categorySelect" class="form-select @error('category_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" data-type="{{ $c->type }}" data-name="{{ $c->name }}" @selected(old('category_id', $transaction?->category_id) == $c->id)>
                                {{ $c->name }}{{ $c->is_hpp ? ' (Modal Bahan)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="date" value="{{ old('date', $transaction?->date?->format('Y-m-d') ?? now()->toDateString()) }}" class="form-control @error('date') is-invalid @enderror" required>
                    @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <!-- Rincian Pengeluaran (khusus expense) -->
            <div id="expenseDetailsSection" class="border rounded-3 p-3 bg-light mb-4" style="{{ $activeType === 'expense' ? '' : 'display:none;' }}">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Rincian Item Pengeluaran (Sangat Disarankan)</h2>
                        <small class="text-muted">Contoh: Cabai merah · 2 kg · Rp 45.000/kg, atau Gaji karyawan · 2 orang · Rp 1.500.000. Satu transaksi untuk satu kategori, dan rincian ini otomatis tampil di Laporan Untung Rugi.</small>
                    </div>
                    <button type="button" id="addExpenseItemBtn" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Item
                    </button>
                </div>

                @unless ($editing)
                    @php
                        $bahanBaku = $categories->first(fn ($c) => $c->type === 'expense' && $c->name === 'Bahan Baku');
                    @endphp
                    <div class="mb-3">
                        <div class="small fw-semibold mb-1">
                            Isi cepat
                            <span class="text-muted fw-normal">— klik, lalu isi nominalnya. Tanda centang berarti sudah dicatat bulan ini.</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @if ($bahanBaku)
                                @php
                                    $bahanItems = [
                                        ['name' => 'Cabai merah', 'quantity' => 2, 'unit' => 'kg', 'unit_price' => 45000],
                                        ['name' => 'Bawang merah', 'quantity' => 1.5, 'unit' => 'kg', 'unit_price' => 32000],
                                        ['name' => 'Mie basah', 'quantity' => 7, 'unit' => 'kg', 'unit_price' => 12000],
                                        ['name' => 'Ayam fillet', 'quantity' => 4, 'unit' => 'kg', 'unit_price' => 42000],
                                    ];
                                    $bahanDone = $monthTotals[$bahanBaku->id] ?? 0;
                                @endphp
                                <button type="button"
                                        class="btn btn-sm quick-preset {{ $bahanDone > 0 ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                        data-category="{{ $bahanBaku->id }}"
                                        data-category-name="{{ $bahanBaku->name }}"
                                        data-items="{{ json_encode($bahanItems) }}"
                                        @if ($bahanDone > 0) title="Bulan ini sudah dicatat Rp {{ number_format($bahanDone, 0, ',', '.') }}" @endif>
                                    @if ($bahanDone > 0)<i class="bi bi-check-circle-fill me-1"></i>@endif Bahan Baku (contoh mie ayam)
                                </button>
                            @endif

                            @foreach (($routinePresets ?? []) as $preset)
                                @php $done = $monthTotals[$preset['category_id']] ?? 0; @endphp
                                <button type="button"
                                        class="btn btn-sm quick-preset {{ $done > 0 ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                        data-category="{{ $preset['category_id'] }}"
                                        data-category-name="{{ $preset['label'] }}"
                                        data-items="{{ json_encode([$preset['item']]) }}"
                                        @if ($done > 0) title="Bulan ini sudah dicatat Rp {{ number_format($done, 0, ',', '.') }}" @endif>
                                    @if ($done > 0)<i class="bi bi-check-circle-fill me-1"></i>@endif {{ $preset['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endunless

                <div id="expenseItemsContainer" class="d-flex flex-column gap-2">
                    @foreach ($existingItems as $idx => $item)
                        <div class="expense-row bg-white border rounded-3 p-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">Nama Item / Bahan</label>
                                    <input type="text" name="items[{{ $idx }}][name]" value="{{ $item['name'] ?? '' }}" class="form-control form-control-sm item-name" placeholder="Contoh: Cabai merah">
                                </div>
                                <div class="col-4 col-md-2">
                                    <label class="form-label small text-muted mb-1">Jumlah</label>
                                    <input type="number" step="0.001" min="0.001" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="form-control form-control-sm item-qty">
                                </div>
                                <div class="col-4 col-md-2">
                                    <label class="form-label small text-muted mb-1">Satuan</label>
                                    <select name="items[{{ $idx }}][unit]" class="form-select form-select-sm item-unit">
                                        @foreach (['kg', 'gram', 'liter', 'ml', 'pcs', 'ikat', 'bungkus', 'pack', 'tabung', 'orang', 'hari', 'minggu', 'bulan', 'tahun', 'paket', 'kali'] as $u)
                                            <option value="{{ $u }}" @selected(($item['unit'] ?? 'kg') === $u)>{{ $u }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4 col-md-3">
                                    <label class="form-label small text-muted mb-1">Harga / Satuan (Rp)</label>
                                    <input type="number" min="0" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? 0 }}" class="form-control form-control-sm item-price">
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-expense-row w-100"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="mt-2 small text-muted">Subtotal item: <strong class="text-dark item-subtotal">Rp 0</strong></div>
                        </div>
                    @endforeach
                </div>

                <div id="emptyExpenseHint" class="text-center text-muted small py-3 border border-dashed rounded bg-white" style="{{ count($existingItems) ? 'display:none;' : '' }}">
                    Belum ada rincian item. Klik <strong>"+ Tambah Item"</strong> atau tombol isi cepat di atas agar biaya tercatat rinci di laporan untung rugi.
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Total Nominal Transaksi (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" id="amountInput" min="1" value="{{ old('amount', $transaction?->amount) }}" class="form-control @error('amount') is-invalid @enderror" placeholder="Contoh: 250000" required>
                    <small id="amountHint" class="text-muted">Jika rincian item diisi, total dihitung otomatis dari jumlah subtotal item.</small>
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Keterangan Tambahan</label>
                    <input type="text" name="description" value="{{ old('description', $transaction?->description) }}" class="form-control" placeholder="Contoh: Belanja bahan baku pasar pagi">
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-umkm px-4">
                    <i class="bi bi-save me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                </button>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<template id="expenseRowTemplate">
    <div class="expense-row bg-white border rounded-3 p-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Nama Item / Bahan</label>
                <input type="text" name="items[__INDEX__][name]" class="form-control form-control-sm item-name" placeholder="Contoh: Cabai merah">
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small text-muted mb-1">Jumlah</label>
                <input type="number" step="0.001" min="0.001" name="items[__INDEX__][quantity]" value="1" class="form-control form-control-sm item-qty">
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small text-muted mb-1">Satuan</label>
                <select name="items[__INDEX__][unit]" class="form-select form-select-sm item-unit">
                    @foreach (['kg', 'gram', 'liter', 'ml', 'pcs', 'ikat', 'bungkus', 'pack', 'tabung', 'orang', 'hari', 'minggu', 'bulan', 'tahun', 'paket', 'kali'] as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-3">
                <label class="form-label small text-muted mb-1">Harga / Satuan (Rp)</label>
                <input type="number" min="0" name="items[__INDEX__][unit_price]" value="0" class="form-control form-control-sm item-price">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm remove-expense-row w-100"><i class="bi bi-trash"></i></button>
            </div>
        </div>
        <div class="mt-2 small text-muted">Subtotal item: <strong class="text-dark item-subtotal">Rp 0</strong></div>
    </div>
</template>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeInput = document.getElementById('txTypeInput');
    const categorySelect = document.getElementById('categorySelect');
    const expenseSection = document.getElementById('expenseDetailsSection');
    const itemsContainer = document.getElementById('expenseItemsContainer');
    const emptyHint = document.getElementById('emptyExpenseHint');
    const amountInput = document.getElementById('amountInput');
    const amountHint = document.getElementById('amountHint');
    const templateHtml = document.getElementById('expenseRowTemplate').innerHTML;
    let nextIndex = itemsContainer.querySelectorAll('.expense-row').length;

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

    function recalcExpenseItems() {
        const rows = itemsContainer.querySelectorAll('.expense-row');
        emptyHint.style.display = rows.length === 0 ? 'block' : 'none';

        let total = 0;
        let activeCount = 0;

        rows.forEach(function (row) {
            const name = row.querySelector('.item-name').value.trim();
            const qty = Number(row.querySelector('.item-qty').value) || 0;
            const price = Number(row.querySelector('.item-price').value) || 0;
            const sub = Math.round(qty * price);
            row.querySelector('.item-subtotal').textContent = window.formatRupiah(sub);

            if (name !== '' && qty > 0) {
                total += sub;
                activeCount++;
            }
        });

        if (typeInput.value === 'expense' && activeCount > 0) {
            amountInput.value = total;
            amountInput.readOnly = true;
            amountInput.classList.add('bg-light');
            amountHint.textContent = 'Total otomatis dari ' + activeCount + ' rincian item: ' + window.formatRupiah(total);
        } else {
            amountInput.readOnly = false;
            amountInput.classList.remove('bg-light');
            amountHint.textContent = 'Isi nominal transaksi langsung atau tambahkan rincian item pengeluaran di atas.';
        }
    }

    function bindRow(row) {
        row.querySelector('.item-name').addEventListener('input', recalcExpenseItems);
        row.querySelector('.item-qty').addEventListener('input', recalcExpenseItems);
        row.querySelector('.item-price').addEventListener('input', recalcExpenseItems);
        row.querySelector('.remove-expense-row').addEventListener('click', function () {
            row.remove();
            recalcExpenseItems();
        });
    }

    function addRow(preset) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = templateHtml.replaceAll('__INDEX__', nextIndex++);
        const row = wrapper.firstElementChild;
        if (preset) {
            row.querySelector('.item-name').value = preset.name || '';
            row.querySelector('.item-qty').value = preset.quantity || 1;
            row.querySelector('.item-unit').value = preset.unit || 'pcs';
            row.querySelector('.item-price').value = preset.unit_price || 0;
        }
        itemsContainer.appendChild(row);
        bindRow(row);
        recalcExpenseItems();
        return row;
    }

    document.querySelectorAll('.type-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const newType = btn.dataset.type;
            typeInput.value = newType;
            document.querySelectorAll('.type-toggle-btn').forEach(function (b) {
                b.classList.toggle('btn-umkm', b.dataset.type === newType);
                b.classList.toggle('btn-outline-secondary', b.dataset.type !== newType);
            });
            expenseSection.style.display = newType === 'expense' ? 'block' : 'none';
            filterCategories(newType);
            recalcExpenseItems();
        });
    });

    document.getElementById('addExpenseItemBtn').addEventListener('click', function () {
        addRow();
    });

    document.querySelectorAll('.quick-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const items = JSON.parse(btn.dataset.items || '[]');
            const categoryId = btn.dataset.category;
            const hasRows = itemsContainer.querySelectorAll('.expense-row').length > 0;

            // Satu transaksi hanya untuk satu kategori, jadi rincian kategori lain tidak boleh tercampur.
            if (categoryId && hasRows && categorySelect.value && categorySelect.value !== categoryId) {
                const ok = window.confirm('Beralih ke kategori "' + btn.dataset.categoryName + '"? Rincian yang sudah diisi akan dihapus, karena satu transaksi hanya untuk satu kategori.');
                if (!ok) return;
                itemsContainer.innerHTML = '';
            }

            if (categoryId) categorySelect.value = categoryId;

            let lastRow = null;
            items.forEach(function (item) { lastRow = addRow(item); });

            // Arahkan ke kolom harga supaya pemilik langsung mengetik nominal.
            if (lastRow && !Number(items[items.length - 1].unit_price)) {
                const price = lastRow.querySelector('.item-price');
                price.focus();
                price.select();
            }
        });
    });

    itemsContainer.querySelectorAll('.expense-row').forEach(bindRow);
    filterCategories(typeInput.value);
    recalcExpenseItems();
});
</script>
@endpush
