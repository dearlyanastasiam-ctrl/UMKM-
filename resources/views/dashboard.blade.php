@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')
@section('page-subtitle', 'Ringkasan performa usaha periode ' . $month)

@section('page-actions')
    <a href="{{ route('sales.create') }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-cart-plus me-1"></i> Catat Penjualan
    </a>
    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-outline-success btn-sm">
        <i class="bi bi-receipt me-1"></i> Catat Belanja &amp; Biaya
    </a>
    <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Untung Rugi
    </a>
@endsection

@section('content')
@php
    $prevRevenue = $previous['total_revenue'] ?? 0;
    $revDiffPct = $prevRevenue > 0 ? round((($current['total_revenue'] - $prevRevenue) / $prevRevenue) * 100) : null;

    $prevProfit = $previous['net_profit'] ?? 0;
    $profitDiffPct = $prevProfit != 0 ? round((($current['net_profit'] - $prevProfit) / abs($prevProfit)) * 100) : null;

    $cogsPct = $current['total_revenue'] > 0 ? round(($current['total_cogs'] / $current['total_revenue']) * 100, 1) : 0;
    $opexPct = $current['total_revenue'] > 0 ? round(($current['total_opex'] / $current['total_revenue']) * 100, 1) : 0;

    $topProducts = collect($current['products'] ?? [])->take(5);
    $topExpenses = collect($current['expense_categories'] ?? [])->take(5);
@endphp

@if ($current['net_profit'] < 0)
    <div class="alert alert-danger border-0 shadow-sm mb-3 d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-octagon-fill mt-1"></i>
        <div>
            <strong>Perhatian:</strong> Total pengeluaran bulan ini melebihi pemasukan (rugi bersih <strong>Rp {{ number_format(abs($current['net_profit']), 0, ',', '.') }}</strong>).
            <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="alert-link ms-1">Lihat pos pengeluaran yang paling besar &rarr;</a>
        </div>
    </div>
@elseif ($current['total_revenue'] > 0 && $current['net_margin'] < 10)
    <div class="alert alert-warning border-0 shadow-sm mb-3 d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            Untung bersih bulan ini baru <strong>{{ $current['net_margin'] }}%</strong> dari pemasukan (di bawah 10%). Coba periksa modal bahan atau biaya usaha yang bisa dihemat.
        </div>
    </div>
@endif

<!-- Pulse Aktivitas Hari Ini -->
<div class="umkm-card p-3 px-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-3">
            <div class="d-flex align-items-center gap-2">
                <span class="umkm-kpi-icon bg-green-soft"><i class="bi bi-calendar-check"></i></span>
                <div>
                    <div class="small text-muted fw-semibold">Aktivitas Hari Ini</div>
                    <div class="fw-bold text-dark">{{ $todayLabel }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
            <div class="small text-muted">Uang Masuk</div>
            <div class="fw-bold text-success tabular-nums">Rp {{ number_format($todaySummary['revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
            <div class="small text-muted">Uang Keluar</div>
            <div class="fw-bold text-danger tabular-nums">Rp {{ number_format($todaySummary['expense'], 0, ',', '.') }}</div>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
            <div class="small text-muted">Selisih Hari Ini</div>
            <div class="fw-bold tabular-nums {{ $todaySummary['net'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $todaySummary['net'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($todaySummary['net']), 0, ',', '.') }}
            </div>
        </div>
        <div class="col-6 col-sm-3 col-lg-3 text-lg-end">
            <div class="small text-muted">Produk Terjual Hari Ini</div>
            <div class="fw-bold text-dark">{{ number_format($todaySummary['qty_sold'], 0, ',', '.') }} porsi/item</div>
        </div>
    </div>
</div>

<!-- 4 KPI Utama Bulan Ini -->
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small fw-semibold">
                        Total Pemasukan
                        <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Semua uang masuk dari penjualan produk & pemasukan lainnya pada {{ $month }}.">?</span>
                    </div>
                    <div class="h4 fw-bold text-success mt-1 mb-1 tabular-nums">Rp {{ number_format($current['total_revenue'], 0, ',', '.') }}</div>
                    <small class="text-muted">
                        @if ($revDiffPct !== null)
                            <span class="{{ $revDiffPct >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                                {{ $revDiffPct >= 0 ? '▲' : '▼' }} {{ abs($revDiffPct) }}%
                            </span> vs {{ $prevMonth }}
                        @else
                            Periode {{ $month }}
                        @endif
                    </small>
                </div>
                <span class="umkm-kpi-icon bg-green-soft"><i class="bi bi-arrow-down-left-circle"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small fw-semibold">
                        Modal Bahan (HPP)
                        <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Belanja bahan baku dan kemasan yang langsung dipakai untuk membuat produk jualan.">?</span>
                    </div>
                    <div class="h4 fw-bold text-dark mt-1 mb-1 tabular-nums">Rp {{ number_format($current['total_cogs'], 0, ',', '.') }}</div>
                    <small class="text-muted">{{ $cogsPct }}% dari pemasukan</small>
                </div>
                <span class="umkm-kpi-icon bg-light text-secondary"><i class="bi bi-basket2"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small fw-semibold">
                        Biaya Usaha
                        <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Pengeluaran rutin agar usaha berjalan, seperti gas, listrik, gaji karyawan, sewa tempat.">?</span>
                    </div>
                    <div class="h4 fw-bold text-dark mt-1 mb-1 tabular-nums">Rp {{ number_format($current['total_opex'], 0, ',', '.') }}</div>
                    <small class="text-muted">{{ $opexPct }}% dari pemasukan</small>
                </div>
                <span class="umkm-kpi-icon bg-light text-secondary"><i class="bi bi-lightning-charge"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="umkm-kpi-card p-3 h-100 {{ $current['net_profit'] >= 0 ? 'border-green-soft' : 'border-danger-subtle' }}">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small fw-semibold">
                        {{ $current['net_profit'] >= 0 ? 'Untung Bersih' : 'Rugi Bersih' }}
                        <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Hasil akhir bulan ini: Pemasukan dikurangi Modal Bahan dan Biaya Usaha.">?</span>
                    </div>
                    <div class="h4 fw-bold mt-1 mb-1 tabular-nums {{ $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($current['net_profit'], 0, ',', '.') }}
                    </div>
                    <small class="{{ $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        Margin {{ $current['net_margin'] }}%
                        @if ($profitDiffPct !== null)
                            · {{ $profitDiffPct >= 0 ? '▲' : '▼' }} {{ abs($profitDiffPct) }}% vs lalu
                        @endif
                    </small>
                </div>
                <span class="umkm-kpi-icon {{ $current['net_profit'] >= 0 ? 'bg-green-soft' : 'bg-danger-subtle text-danger' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Alur Hitung Cepat (Mudah Dipahami) -->
<div class="umkm-flow-box mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-light text-dark border">Cara Hitung {{ $month }}:</span>
        <span>Pemasukan <strong class="text-success tabular-nums">Rp {{ number_format($current['total_revenue'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">&minus;</span>
        <span>Modal Bahan <strong class="text-dark tabular-nums">Rp {{ number_format($current['total_cogs'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">&minus;</span>
        <span>Biaya Usaha <strong class="text-dark tabular-nums">Rp {{ number_format($current['total_opex'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">=</span>
        <span>
            {{ $current['net_profit'] >= 0 ? 'Untung Bersih' : 'Rugi Bersih' }}
            <strong class="tabular-nums {{ $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                Rp {{ number_format($current['net_profit'], 0, ',', '.') }}
            </strong>
        </span>
    </div>
    <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="text-success fw-semibold text-decoration-none">
        Buka rincian lengkap <i class="bi bi-arrow-right"></i>
    </a>
</div>

<!-- Target Untung Bulanan (Khusus Pemilik UMKM) -->
@if (!auth()->user()->isAdmin())
    <div class="umkm-card p-3 px-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="flex-grow-1" style="min-width: 240px;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <div class="fw-bold small">
                        <i class="bi bi-bullseye text-success me-1"></i> Target Untung Bulan {{ $month }}
                    </div>
                    @if ($target > 0)
                        <span class="small fw-semibold {{ $targetProgress >= 100 ? 'text-success' : 'text-dark' }}">
                            Tercapai {{ $targetProgress }}% (Rp {{ number_format(max(0, $current['net_profit']), 0, ',', '.') }} / Rp {{ number_format($target, 0, ',', '.') }})
                        </span>
                    @else
                        <span class="small text-muted">Belum ada target. Tetapkan target agar mudah memantau capaian usaha.</span>
                    @endif
                </div>
                @if ($target > 0)
                    <div class="umkm-progress-thin mb-1">
                        <div class="bg-success h-100" style="width: {{ $targetProgress }}%;"></div>
                    </div>
                    @php $gap = max(0, $target - $current['net_profit']); @endphp
                    <small class="text-muted">
                        @if ($gap === 0 && $current['net_profit'] >= $target)
                            <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Selamat! Target untung bulan ini sudah tercapai.</span>
                        @else
                            Kurang <strong>Rp {{ number_format($gap, 0, ',', '.') }}</strong> lagi untuk mencapai target.
                        @endif
                    </small>
                @endif
            </div>

            <form method="POST" action="{{ route('dashboard.target') }}" class="d-flex gap-2 align-items-center">
                @csrf
                @method('PATCH')
                <div class="input-group input-group-sm" style="width: 230px;">
                    <span class="input-group-text bg-light">Rp</span>
                    <input type="number" name="profit_target" min="0" value="{{ $target }}" class="form-control" placeholder="Target untung">
                </div>
                <button type="submit" class="btn btn-outline-success btn-sm text-nowrap">Simpan Target</button>
            </form>
        </div>
    </div>
@endif

<!-- Asisten Analisis Keuangan -->
<section class="umkm-ai-card p-4 mb-4" id="aiAnalysisCard">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3">
            <span class="umkm-ai-icon flex-shrink-0"><i class="bi bi-stars"></i></span>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0">Asisten Analisis Keuangan</h2>
                    <span class="badge rounded-pill text-bg-light border">AI + data usaha</span>
                </div>
                <p class="text-muted small mb-0">
                    Membaca angka pemasukan, modal, biaya terbesar, dan tren bulan lalu untuk memberi saran praktis dalam bahasa sederhana.
                </p>
            </div>
        </div>
        <button type="button" class="btn btn-umkm px-4 flex-shrink-0" id="runAiAnalysis">
            <i class="bi bi-magic me-1"></i> Analisis Usaha Saya
        </button>
    </div>

    <div class="small text-muted mt-2" id="aiAnalysisHint">
        <i class="bi bi-info-circle me-1"></i> Perbandingan dilakukan terhadap tanggal yang sama di bulan sebelumnya agar adil.
    </div>

    <div class="d-none mt-4" id="aiAnalysisLoading" role="status" aria-live="polite">
        <div class="d-flex align-items-center gap-2 text-success small fw-semibold">
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            Sedang membaca laporan dan menyusun saran...
        </div>
    </div>

    <div class="alert alert-danger d-none mt-4 mb-0" id="aiAnalysisError" role="alert"></div>

    <div class="d-none mt-4" id="aiAnalysisResult" aria-live="polite">
        <div class="umkm-ai-summary p-3 p-lg-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <span class="small text-uppercase fw-bold text-success">Ringkasan Kondisi Usaha</span>
                <span class="badge rounded-pill bg-green-soft" id="aiAnalysisFocus"></span>
            </div>
            <p class="mb-2 fw-semibold" id="aiAnalysisSummary"></p>
            <div class="small text-muted" id="aiAnalysisBasis"></div>
        </div>

        <div class="alert alert-warning border-0 shadow-sm d-none mb-3" id="aiWarningsBox">
            <div class="fw-bold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Hal yang Perlu Diwaspadai</div>
            <ul class="mb-0 ps-3 small" id="aiWarningsList"></ul>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="umkm-ai-result-card p-3 p-lg-4 h-100">
                    <h3 class="h6 fw-bold mb-3"><i class="bi bi-search text-success me-1"></i> Temuan &amp; Saran Praktis</h3>
                    <ul class="umkm-ai-list small mb-0" id="aiFindingsAndRecs"></ul>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="umkm-ai-result-card p-3 p-lg-4 h-100">
                    <h3 class="h6 fw-bold mb-3"><i class="bi bi-lightbulb text-warning me-1"></i> 3 Langkah Bulan Depan</h3>
                    <ol class="umkm-ai-list small mb-0" id="aiSuggestions"></ol>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between gap-2 mt-3 small text-muted">
            <span id="aiAnalysisSource"></span>
            <span id="aiAnalysisNotice"></span>
        </div>
    </div>
</section>

<!-- Grafik Tren & Komposisi Pengeluaran -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="umkm-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Grafik Keuangan 6 Bulan Terakhir</h2>
                    <small class="text-muted">Perbandingan uang masuk, uang keluar, dan untung/rugi setiap bulan</small>
                </div>
                <span class="badge bg-green-soft">Tren 6 Bulan</span>
            </div>
            <div style="height: 290px;">
                <canvas id="financialTrendChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="umkm-card p-4 h-100 d-flex flex-column">
            <div class="mb-3">
                <h2 class="h6 fw-bold mb-0">Komposisi Pengeluaran</h2>
                <small class="text-muted">Ke mana uang keluar bulan {{ $month }}</small>
            </div>
            @if ($topExpenses->isEmpty())
                <div class="text-center text-muted small my-auto py-4">
                    Belum ada pengeluaran tercatat bulan ini.
                </div>
            @else
                <div style="height: 210px;" class="mb-3">
                    <canvas id="expenseMixChart"></canvas>
                </div>
                <div class="mt-auto small d-flex flex-column gap-1">
                    @foreach ($topExpenses->take(3) as $cat)
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-truncate me-2">{{ $cat['name'] }}</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $cat['pct_expense'] }}%</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Rincian Produk Terlaris & Pos Pengeluaran Terbesar -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="umkm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Produk Terlaris Bulan Ini</h2>
                    <small class="text-muted">Produk yang paling banyak menghasilkan uang masuk</small>
                </div>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">Catat Jualan</a>
            </div>

            @forelse ($topProducts as $p)
                @php
                    $revShare = $current['total_revenue'] > 0 ? min(100, round(($p['revenue'] / $current['total_revenue']) * 100)) : 0;
                @endphp
                <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-semibold text-dark small">{{ $p['name'] }}</div>
                            <small class="text-muted">
                                Terjual <strong>{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</strong>
                                @if ($p['cost_ready'])
                                    · Untung/unit: <span class="{{ $p['profit_per_portion'] >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">Rp {{ number_format($p['profit_per_portion'], 0, ',', '.') }}</span>
                                @else
                                    · <span class="text-warning-emphasis">Modal belum diisi</span>
                                @endif
                            </small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-success small tabular-nums">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</div>
                            @if ($p['cost_ready'])
                                <small class="{{ $p['profit'] >= 0 ? 'text-success' : 'text-danger' }}">Laba Rp {{ number_format($p['profit'], 0, ',', '.') }}</small>
                            @endif
                        </div>
                    </div>
                    <div class="umkm-progress-thin">
                        <div class="bg-success h-100" style="width: {{ $revShare }}%;"></div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted small py-4">
                    Belum ada penjualan produk bulan ini. <a href="{{ route('sales.create') }}" class="text-success fw-semibold">Catat penjualan sekarang</a>.
                </div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="umkm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pengeluaran Terbesar Bulan Ini</h2>
                    <small class="text-muted">Pos pengeluaran yang paling banyak menyerap pemasukan</small>
                </div>
                <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}#bagian-pengeluaran" class="btn btn-outline-secondary btn-sm">Lihat Rinci</a>
            </div>

            @forelse ($topExpenses as $cat)
                @php
                    $barPct = $current['total_expense'] > 0 ? min(100, round(($cat['total'] / $current['total_expense']) * 100)) : 0;
                @endphp
                <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold text-dark small">{{ $cat['name'] }}</span>
                                <span class="badge {{ $cat['is_hpp'] ? 'bg-green-soft' : 'bg-light text-secondary border' }}" style="font-size: 0.68rem;">
                                    {{ $cat['is_hpp'] ? 'Modal Bahan' : 'Biaya Usaha' }}
                                </span>
                            </div>
                            <small class="text-muted">{{ $cat['tx_count'] }} transaksi · {{ $cat['pct_revenue'] }}% dari pemasukan</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-danger small tabular-nums">Rp {{ number_format($cat['total'], 0, ',', '.') }}</div>
                            <small class="text-muted">{{ $cat['pct_expense'] }}% pengeluaran</small>
                        </div>
                    </div>
                    <div class="umkm-progress-thin">
                        <div class="{{ $cat['is_hpp'] ? 'bg-secondary' : 'bg-warning' }} h-100" style="width: {{ $barPct }}%;"></div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted small py-4">
                    Belum ada pengeluaran tercatat bulan ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Recent Transactions -->
<div class="umkm-card overflow-hidden">
    <div class="p-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">Uang Masuk &amp; Keluar Terbaru</h2>
            <small class="text-muted">6 transaksi terakhir beserta rincian singkatnya</small>
        </div>
        <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">Lihat Semua Transaksi</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan &amp; Rincian</th>
                    @if (auth()->user()->isAdmin())
                        <th>UMKM</th>
                    @endif
                    <th class="text-end">Nominal</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recent as $t)
                    <tr>
                        <td class="ps-4 text-muted text-nowrap">{{ \Carbon\Carbon::parse($t['date'])->format('d M Y') }}</td>
                        <td class="text-nowrap">
                            <span class="badge {{ $t['type'] === 'income' ? 'bg-green-soft' : 'bg-light text-dark border' }}">
                                {{ $t['category'] }}
                            </span>
                            @if ($t['type'] === 'expense' && $t['is_hpp'])
                                <span class="badge bg-success-subtle text-success-emphasis" style="font-size: 0.68rem;">Modal</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $t['description'] ?: '–' }}</div>
                            @if (!empty($t['items_summary']))
                                <small class="text-muted">
                                    {{ $t['items_summary'] }}@if ($t['items_count'] > 3), +{{ $t['items_count'] - 3 }} lainnya @endif
                                </small>
                            @endif
                        </td>
                        @if (auth()->user()->isAdmin())
                            <td class="text-muted">{{ $t['owner'] }}</td>
                        @endif
                        <td class="text-end fw-bold text-nowrap tabular-nums {{ $t['type'] === 'income' ? 'text-success' : 'text-danger' }}">
                            {{ $t['type'] === 'income' ? '+' : '-' }} Rp {{ number_format($t['amount'], 0, ',', '.') }}
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($t['sale_id'])
                                <a href="{{ route('sales.edit', $t['sale_id']) }}" class="btn btn-outline-success btn-sm py-0 px-2">Lihat</a>
                            @else
                                <a href="{{ route('transactions.edit', $t['id']) }}" class="btn btn-outline-success btn-sm py-0 px-2">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada transaksi tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trendData = @json($trend);
    const expenseCats = @json($topExpenses->values());

    const trendCanvas = document.getElementById('financialTrendChart');
    if (trendCanvas && window.Chart) {
        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: trendData.map(item => item.label),
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: trendData.map(item => item.income),
                        backgroundColor: 'rgba(21, 115, 71, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Pengeluaran',
                        data: trendData.map(item => item.expense),
                        backgroundColor: 'rgba(108, 117, 125, 0.55)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Untung/Rugi',
                        data: trendData.map(item => item.profit),
                        type: 'line',
                        borderColor: '#0f5132',
                        backgroundColor: '#0f5132',
                        borderWidth: 2.5,
                        tension: 0.3,
                        fill: false,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ' + window.formatRupiah(ctx.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    }
                }
            }
        });
    }

    const mixCanvas = document.getElementById('expenseMixChart');
    if (mixCanvas && window.Chart && expenseCats.length > 0) {
        const palette = ['#157347', '#495057', '#e0a800', '#0dcaf0', '#dc3545'];
        new Chart(mixCanvas, {
            type: 'doughnut',
            data: {
                labels: expenseCats.map(c => c.name),
                datasets: [{
                    data: expenseCats.map(c => c.total),
                    backgroundColor: expenseCats.map((_, idx) => palette[idx % palette.length]),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.label + ': ' + window.formatRupiah(ctx.raw);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('runAiAnalysis');
    const loading = document.getElementById('aiAnalysisLoading');
    const errorBox = document.getElementById('aiAnalysisError');
    const resultBox = document.getElementById('aiAnalysisResult');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const endpoint = @json(route('ai.analyze'));

    function fillList(el, items) {
        el.replaceChildren();
        items.forEach(function (value) {
            const li = document.createElement('li');
            li.textContent = value;
            el.appendChild(li);
        });
    }

    function uniqueStrings(arr) {
        return arr.filter(function (value, index, values) {
            return typeof value === 'string' && value.trim() && values.indexOf(value) === index;
        });
    }

    button.addEventListener('click', async function () {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Menganalisis...';
        loading.classList.remove('d-none');
        errorBox.classList.add('d-none');
        resultBox.classList.add('d-none');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify({ type: 'dashboard' }),
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Analisis gagal diproses. Silakan coba kembali.');
            }

            document.getElementById('aiAnalysisFocus').textContent = data.fokus || 'Analisis selesai';
            document.getElementById('aiAnalysisSummary').textContent = data.ringkasan || 'Belum ada ringkasan.';
            document.getElementById('aiAnalysisBasis').textContent = data.dasar_strategi || '';
            document.getElementById('aiAnalysisSource').textContent = data.source === 'local'
                ? 'Sumber: analisis otomatis lokal'
                : 'Sumber: AI ' + (data.model || data.source || '');
            document.getElementById('aiAnalysisNotice').textContent = data.notice || '';

            const warnings = uniqueStrings(Array.isArray(data.peringatan) ? data.peringatan : []);
            const warningsBox = document.getElementById('aiWarningsBox');
            if (warnings.length > 0) {
                fillList(document.getElementById('aiWarningsList'), warnings);
                warningsBox.classList.remove('d-none');
            } else {
                warningsBox.classList.add('d-none');
            }

            const findingsAndRecs = uniqueStrings([
                ...(Array.isArray(data.temuan) ? data.temuan : []),
                ...(Array.isArray(data.rekomendasi) ? data.rekomendasi : []),
            ]).slice(0, 5);
            fillList(document.getElementById('aiFindingsAndRecs'), findingsAndRecs);

            const steps = uniqueStrings([
                ...(Array.isArray(data.strategi_bulan_depan) ? data.strategi_bulan_depan : []),
                ...(Array.isArray(data.rekomendasi) ? data.rekomendasi : []),
            ]).slice(0, 3);
            fillList(document.getElementById('aiSuggestions'), steps);

            resultBox.classList.remove('d-none');
        } catch (error) {
            errorBox.textContent = error instanceof Error
                ? error.message
                : 'Terjadi kesalahan saat meminta analisis.';
            errorBox.classList.remove('d-none');
        } finally {
            loading.classList.add('d-none');
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Analisis Ulang';
        }
    });
});
</script>
@endpush
