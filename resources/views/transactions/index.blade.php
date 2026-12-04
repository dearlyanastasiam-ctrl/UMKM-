@extends('layouts.app')

@section('title', 'Riwayat Uang Masuk & Keluar')
@section('page-title', 'Riwayat Uang Masuk & Keluar')
@section('page-subtitle', 'Catatan seluruh pemasukan dan pengeluaran usaha. Rincian item bersifat opsional.')

@section('page-actions')
    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-receipt-cutoff me-1"></i> Catat Belanja & Biaya
    </a>
    <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-outline-success btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Catat Pemasukan
    </a>
@endsection

@section('content')
<div class="umkm-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('transactions.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Pencarian</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Keterangan, kategori, atau bahan (cabai...)">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Jenis</label>
            <select name="type" class="form-select form-select-sm" id="filterTypeSelect">
                <option value="">Semua Jenis</option>
                <option value="income" @selected(($filters['type'] ?? '') === 'income')>Pemasukan</option>
                <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Pengeluaran</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Kategori</label>
            <div class="d-flex gap-2">
                <select name="category_id" class="form-select form-select-sm" id="filterCategorySelect">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" data-type="{{ $c->type }}" @selected(($filters['category_id'] ?? '') == $c->id)>
                            {{ $c->name }} ({{ $c->type === 'income' ? 'Masuk' : 'Keluar' }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-umkm btn-sm px-3">Filter</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
    </form>
</div>

<!-- Summary Strip -->
@php $diff = $summaryIncome - $summaryExpense; @endphp
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="umkm-card p-3 bg-green-soft border-green-soft">
            <div class="small text-muted">Total Pemasukan (Filter)</div>
            <div class="h6 fw-bold text-success mb-0">Rp {{ number_format($summaryIncome, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="umkm-card p-3 bg-white">
            <div class="small text-muted">Total Pengeluaran (Filter)</div>
            <div class="h6 fw-bold text-dark mb-0">Rp {{ number_format($summaryExpense, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="umkm-card p-3 bg-white">
            <div class="small text-muted">Selisih (Pemasukan − Pengeluaran)</div>
            <div class="h6 fw-bold mb-0 {{ $diff >= 0 ? 'text-success' : 'text-danger' }}">
                Rp {{ number_format($diff, 0, ',', '.') }}
            </div>
        </div>
    </div>
</div>

<div class="umkm-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan &amp; Rincian Item</th>
                    @if (auth()->user()->isAdmin())
                        <th>UMKM</th>
                    @endif
                    <th class="text-end">Nominal</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr>
                        <td class="ps-4 text-muted text-nowrap">{{ $t->date->format('d M Y') }}</td>
                        <td>
                            <span class="badge {{ $t->category->type === 'income' ? 'bg-green-soft' : 'bg-light text-dark border' }}">
                                {{ $t->category->name }}
                            </span>
                            @if ($t->category->is_hpp)
                                <span class="badge bg-success-subtle text-success-emphasis" style="font-size: 0.68rem;">Modal</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium">{{ $t->description ?: '–' }}</div>
                            @if ($t->expenseItems->isNotEmpty())
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    @foreach ($t->expenseItems as $ei)
                                        <span class="badge bg-light text-secondary border fw-normal">
                                            {{ $ei->name }}: {{ rtrim(rtrim(number_format($ei->quantity, 3, ',', '.'), '0'), ',') }} {{ $ei->unit }}
                                            @ Rp {{ number_format($ei->unit_price, 0, ',', '.') }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        @if (auth()->user()->isAdmin())
                            <td class="text-muted">{{ $t->user->business_name ?: $t->user->name }}</td>
                        @endif
                        <td class="text-end fw-bold text-nowrap {{ $t->category->type === 'income' ? 'text-success' : 'text-danger' }}">
                            {{ $t->category->type === 'income' ? '+' : '-' }} Rp {{ number_format($t->amount, 0, ',', '.') }}
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($t->sale_id)
                                <a href="{{ route('sales.edit', $t->sale_id) }}" class="btn btn-outline-success btn-sm py-0 px-2">Edit Penjualan</a>
                            @else
                                <a href="{{ route('transactions.edit', $t) }}" class="btn btn-outline-success btn-sm py-0 px-2">Ubah</a>
                                <form method="POST" action="{{ route('transactions.destroy', $t) }}" class="d-inline" data-confirm="Hapus transaksi ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-muted py-5">Tidak ada transaksi ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($transactions->hasPages())
    <div class="mt-3">
        {{ $transactions->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('filterTypeSelect');
    const catSelect = document.getElementById('filterCategorySelect');
    if (!typeSelect || !catSelect) return;

    function syncCategoryFilter() {
        const selectedType = typeSelect.value;
        Array.from(catSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            const match = !selectedType || opt.dataset.type === selectedType;
            opt.hidden = !match;
            opt.disabled = !match;
        });
        const currentOpt = catSelect.options[catSelect.selectedIndex];
        if (currentOpt && currentOpt.value && currentOpt.disabled) {
            catSelect.value = '';
        }
    }

    typeSelect.addEventListener('change', syncCategoryFilter);
    syncCategoryFilter();
});
</script>
@endpush
