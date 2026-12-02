@extends('layouts.app')

@section('title', 'Kelompok Catatan')
@section('page-title', 'Kelompok Catatan')
@section('page-subtitle', 'Kelola kategori pemasukan dan pengeluaran agar laporan laba rugi terpisah rapi per pos')

@section('content')
@php
    $incomeCats = $categories->where('type', 'income');
    $expenseCats = $categories->where('type', 'expense');
@endphp

<div class="umkm-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3" id="catFormTitle">Tambah Kategori Baru</h2>
    <form method="POST" action="{{ route('categories.store') }}" id="categoryForm" class="row g-3 align-items-end">
        @csrf
        <input type="hidden" name="_method" id="catMethod" value="POST">

        <div class="col-md-5">
            <label class="form-label small fw-semibold">Nama Kategori</label>
            <input type="text" name="name" id="catName" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Bahan Baku, Gas, Listrik, Sewa Tempat" required>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Jenis Transaksi</label>
            <select name="type" id="catType" class="form-select" required>
                <option value="expense">Pengeluaran</option>
                <option value="income">Pemasukan</option>
            </select>
        </div>

        <div class="col-md-2" id="hppWrapper">
            <div class="form-check mb-2">
                <input type="hidden" name="is_hpp" value="0">
                <input type="checkbox" name="is_hpp" value="1" id="catHpp" class="form-check-input">
                <label class="form-check-label small" for="catHpp">Ini modal bahan (bukan biaya usaha)</label>
            </div>
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-umkm flex-grow-1" id="catSubmitBtn">Tambah</button>
            <button type="button" class="btn btn-outline-secondary d-none" id="catCancelBtn">Batal</button>
        </div>
    </form>
</div>

<div class="row g-4">
    @foreach ([['Pemasukan', $incomeCats, 'bg-green-soft'], ['Pengeluaran', $expenseCats, 'bg-light text-dark border']] as [$title, $items, $badgeClass])
        <div class="col-md-6">
            <div class="umkm-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h3 class="h6 fw-bold mb-0">Kategori {{ $title }}</h3>
                    <span class="badge {{ $badgeClass }}">{{ $items->count() }} kategori</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <tbody>
                            @forelse ($items as $c)
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-semibold">{{ $c->name }}</span>
                                        @if ($c->is_hpp)
                                            <span class="badge bg-success-subtle text-success-emphasis ms-1">Modal</span>
                                        @endif
                                        <small class="text-muted ms-1">({{ $c->transactions_count }} transaksi)</small>
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 edit-cat-btn"
                                                data-id="{{ $c->id }}"
                                                data-name="{{ $c->name }}"
                                                data-type="{{ $c->type }}"
                                                data-hpp="{{ $c->is_hpp ? '1' : '0' }}"
                                                data-url="{{ route('categories.update', $c) }}">
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('categories.destroy', $c) }}" class="d-inline" data-confirm="Hapus kategori {{ $c->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('categoryForm');
    const methodInput = document.getElementById('catMethod');
    const title = document.getElementById('catFormTitle');
    const nameInput = document.getElementById('catName');
    const typeSelect = document.getElementById('catType');
    const hppCheck = document.getElementById('catHpp');
    const hppWrapper = document.getElementById('hppWrapper');
    const submitBtn = document.getElementById('catSubmitBtn');
    const cancelBtn = document.getElementById('catCancelBtn');
    const storeUrl = @json(route('categories.store'));

    function syncHpp() {
        hppWrapper.style.visibility = typeSelect.value === 'expense' ? 'visible' : 'hidden';
        if (typeSelect.value !== 'expense') hppCheck.checked = false;
    }

    typeSelect.addEventListener('change', syncHpp);
    syncHpp();

    document.querySelectorAll('.edit-cat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.dataset.url;
            methodInput.value = 'PUT';
            title.textContent = 'Ubah Kategori: ' + btn.dataset.name;
            nameInput.value = btn.dataset.name;
            typeSelect.value = btn.dataset.type;
            hppCheck.checked = btn.dataset.hpp === '1';
            submitBtn.textContent = 'Simpan';
            cancelBtn.classList.remove('d-none');
            syncHpp();
            nameInput.focus();
        });
    });

    cancelBtn.addEventListener('click', function () {
        form.action = storeUrl;
        methodInput.value = 'POST';
        title.textContent = 'Tambah Kategori Baru';
        nameInput.value = '';
        typeSelect.value = 'expense';
        hppCheck.checked = false;
        submitBtn.textContent = 'Tambah';
        cancelBtn.classList.add('d-none');
        syncHpp();
    });
});
</script>
@endpush
