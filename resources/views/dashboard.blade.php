@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')
@section('page-subtitle', 'Ringkasan keuangan usaha Anda ? ' . $month)

@section('page-actions')
    <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Catat Pemasukan
    </a>
    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-wallet2 me-1"></i> Catat Pengeluaran
    </a>
    <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-file-earmark-text me-1"></i> Lihat Laporan
    </a>
@endsection

@section('content')
@php
    $prevRevenue = $previous['total_revenue'] ?? 0;
    $revDiffPct = $prevRevenue > 0 ? round((($current['total_revenue'] - $prevRevenue) / $prevRevenue) * 100) : null;
    $prevExpense = $previous['total_expense'] ?? 0;
    $expDiffPct = $prevExpense > 0 ? round((($current['total_expense'] - $prevExpense) / $prevExpense) * 100) : null;
    $prevProfit = $previous['net_profit'] ?? 0;
    $profitDiffPct = $prevProfit != 0 ? round((($current['net_profit'] - $prevProfit) / abs($prevProfit)) * 100) : null;
    $isProfit = $current['net_profit'] >= 0;
@endphp

{{-- Alert singkat --}}
@if ($current['net_profit'] < 0)
    <div class="alert alert-danger border-0 shadow-sm mb-4 d-flex align-items-start gap-3 rounded-3">
        <span class="dash-alert-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-octagon-fill"></i></span>
        <div class="small">
            <div class="fw-semibold mb-1">Pengeluaran melebihi pemasukan bulan ini</div>
            <div class="text-danger-emphasis">Rugi bersih <strong>Rp {{ number_format(abs($current['net_profit']), 0, ',', '.') }}</strong>. <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="alert-link">Lihat rincian</a>.</div>
        </div>
    </div>
@elseif ($current['total_revenue'] > 0 && $current['net_margin'] < 10)
    <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-start gap-3 rounded-3">
        <span class="dash-alert-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <div class="small">
            <div class="fw-semibold mb-1">Margin keuntungan masih tipis</div>
            <div>Untung bersih baru <strong>{{ $current['net_margin'] }}%</strong> dari pemasukan. Cek biaya di <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="alert-link">laporan</a>.</div>
        </div>
    </div>
@endif

{{-- Ringkasan utama --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="dash-kpi p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div class="dash-kpi-label">Total Pemasukan</div>
                <span class="dash-kpi-icon bg-success-subtle text-success"><i class="bi bi-arrow-down-left"></i></span>
            </div>
            <div class="dash-kpi-value text-success">Rp {{ number_format($current['total_revenue'], 0, ',', '.') }}</div>
            <div class="dash-kpi-meta">
                @if ($revDiffPct !== null)
                    <span class="dash-delta {{ $revDiffPct >= 0 ? 'is-up' : 'is-down' }}">
                        <i class="bi bi-{{ $revDiffPct >= 0 ? 'arrow-up-short' : 'arrow-down-short' }}"></i>{{ abs($revDiffPct) }}%
                    </span>
                    <span class="text-muted">vs {{ $prevMonth }}</span>
                @else
                    <span class="text-muted">Periode {{ $month }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="dash-kpi p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div class="dash-kpi-label">Total Pengeluaran</div>
                <span class="dash-kpi-icon bg-light text-danger"><i class="bi bi-arrow-up-right"></i></span>
            </div>
            <div class="dash-kpi-value text-danger">Rp {{ number_format($current['total_expense'], 0, ',', '.') }}</div>
            <div class="dash-kpi-meta">
                @if ($expDiffPct !== null)
                    <span class="dash-delta {{ $expDiffPct <= 0 ? 'is-up' : 'is-down' }}">
                        <i class="bi bi-{{ $expDiffPct <= 0 ? 'arrow-down-short' : 'arrow-up-short' }}"></i>{{ abs($expDiffPct) }}%
                    </span>
                    <span class="text-muted">vs {{ $prevMonth }}</span>
                @else
                    <span class="text-muted">Periode {{ $month }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="dash-kpi p-4 h-100 {{ $isProfit ? 'dash-kpi-highlight' : 'dash-kpi-danger' }}">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div class="dash-kpi-label">Keuntungan Bersih</div>
                <span class="dash-kpi-icon {{ $isProfit ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    <i class="bi bi-{{ $isProfit ? 'graph-up-arrow' : 'graph-down-arrow' }}"></i>
                </span>
            </div>
            <div class="dash-kpi-value {{ $isProfit ? 'text-success' : 'text-danger' }}">Rp {{ number_format($current['net_profit'], 0, ',', '.') }}</div>
            <div class="dash-kpi-meta">
                <span class="{{ $isProfit ? 'text-success' : 'text-danger' }} fw-semibold">Margin {{ $current['net_margin'] }}%</span>
                @if ($profitDiffPct !== null)
                    <span class="text-muted">? {{ $profitDiffPct >= 0 ? 'naik' : 'turun' }} {{ abs($profitDiffPct) }}%</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="dash-kpi p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div class="dash-kpi-label">Saldo Kas</div>
                <span class="dash-kpi-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="dash-kpi-value {{ $cashBalance >= 0 ? 'text-dark' : 'text-danger' }}">Rp {{ number_format($cashBalance, 0, ',', '.') }}</div>
            <div class="dash-kpi-meta">
                <span class="text-muted">Akumulasi transaksi tercatat</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- Grafik tren --}}
    <div class="col-xl-8">
        <div class="dash-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <p class="dash-eyebrow mb-1">Tren Keuangan</p>
                    <h2 class="dash-section-title mb-0">Pemasukan vs Pengeluaran</h2>
                    <p class="dash-section-sub mb-0">6 bulan terakhir.</p>
                </div>
                <span class="dash-pill"><i class="bi bi-bar-chart-line me-1"></i>6 bulan</span>
            </div>
            <div class="dash-chart-wrap">
                <canvas id="financialTrendChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Target keuntungan / ringkasan cepat --}}
    <div class="col-xl-4">
        <div class="dash-card p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <p class="dash-eyebrow mb-1">Target Bulanan</p>
                    <h2 class="dash-section-title mb-0">Target Keuntungan</h2>
                </div>
                @if (!auth()->user()->isAdmin() && $target > 0)
                    <span class="dash-pill {{ $targetProgress >= 100 ? 'is-success' : '' }}">{{ $targetProgress }}%</span>
                @endif
            </div>

            @if (auth()->user()->isAdmin())
                <p class="small text-muted mb-0">Target keuntungan ditampilkan pada akun pemilik usaha.</p>
            @else
                @if ($target > 0)
                    <div class="d-flex justify-content-between align-items-end gap-2 mb-2">
                        <div class="small text-muted">Tercapai</div>
                        <div class="small fw-semibold text-dark tabular-nums">
                            Rp {{ number_format(max(0, $current['net_profit']), 0, ',', '.') }} <span class="text-muted fw-normal">/ Rp {{ number_format($target, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="dash-progress mb-2">
                        <div class="dash-progress-bar" style="width: {{ $targetProgress }}%;"></div>
                    </div>
                    @php $gap = max(0, $target - $current['net_profit']); @endphp
                    <p class="small text-muted mb-3">
                        @if ($gap === 0 && $current['net_profit'] >= $target)
                            <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Target bulan ini tercapai.</span>
                        @else
                            Kurang <strong class="text-dark">Rp {{ number_format($gap, 0, ',', '.') }}</strong> lagi.
                        @endif
                    </p>
                @else
                    <p class="small text-muted mb-3">Atur target keuntungan bulanan agar progres mudah dipantau.</p>
                @endif

                <form method="POST" action="{{ route('dashboard.target') }}" class="dash-target-form">
                    @csrf
                    @method('PATCH')
                    <label for="profit_target" class="form-label small text-muted mb-1">Nominal target (Rp)</label>
                    <div class="d-flex gap-2">
                        <input type="number" id="profit_target" name="profit_target" min="0" value="{{ $target }}" class="form-control form-control-sm" placeholder="0">
                        <button type="submit" class="btn btn-umkm btn-sm px-3">Simpan</button>
                    </div>
                </form>
            @endif

            <hr class="my-3" style="border-color:#edf1ef;">
            <div class="small">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Uang masuk hari ini</span>
                    <span class="fw-semibold text-success">Rp {{ number_format($todaySummary['revenue'], 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Uang keluar hari ini</span>
                    <span class="fw-semibold text-danger">Rp {{ number_format($todaySummary['expense'], 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Selisih hari ini</span>
                    <span class="fw-semibold {{ $todaySummary['net'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $todaySummary['net'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($todaySummary['net']), 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Akses cepat + analisis ringkas --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="dash-card p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <p class="dash-eyebrow mb-1">Akses Cepat</p>
                    <h2 class="dash-section-title mb-0">Catat transaksi lebih cepat</h2>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-sm-4">
                    <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-light border w-100 text-start p-3 h-100">
                        <div class="fw-semibold text-success mb-1"><i class="bi bi-plus-circle me-1"></i> Catat Pemasukan</div>
                        <div class="small text-muted">Uang masuk / penjualan.</div>
                    </a>
                </div>
                <div class="col-sm-4">
                    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-light border w-100 text-start p-3 h-100">
                        <div class="fw-semibold text-danger mb-1"><i class="bi bi-dash-circle me-1"></i> Catat Pengeluaran</div>
                        <div class="small text-muted">Belanja & biaya usaha.</div>
                    </a>
                </div>
                <div class="col-sm-4">
                    <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="btn btn-light border w-100 text-start p-3 h-100">
                        <div class="fw-semibold text-dark mb-1"><i class="bi bi-file-earmark-bar-graph me-1"></i> Lihat Laporan</div>
                        <div class="small text-muted">Rincian laba rugi lengkap.</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="dash-card p-4 h-100" id="aiAnalysisCard">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <div>
                    <p class="dash-eyebrow mb-1">Insight Singkat</p>
                    <h2 class="dash-section-title mb-0">Analisis Cepat</h2>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="runAiAnalysis">
                    <i class="bi bi-stars me-1"></i>Analisis
                </button>
            </div>
            <p class="small text-muted mb-2" id="aiAnalysisHint">Dapatkan ringkasan kondisi usaha berdasarkan data transaksi.</p>
            <div class="d-none small text-muted" id="aiAnalysisLoading"><span class="spinner-border spinner-border-sm me-1"></span>Menyusun analisis...</div>
            <div class="alert alert-danger d-none py-2 px-3 small mb-0" id="aiAnalysisError"></div>
            <div class="d-none" id="aiAnalysisResult">
                <p class="small fw-semibold text-dark mb-1" id="aiAnalysisSummary"></p>
                <p class="small text-muted mb-0" id="aiAnalysisBasis"></p>
                <div class="small text-muted mt-2" id="aiAnalysisSource"></div>
            </div>
        </div>
    </div>
</div>

{{-- Transaksi terbaru --}}
<div class="dash-card overflow-hidden">
    <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <p class="dash-eyebrow mb-1">Riwayat Terbaru</p>
            <h2 class="dash-section-title mb-0">Transaksi Terakhir</h2>
            <p class="dash-section-sub mb-0">Transaksi terbaru yang tercatat.</p>
        </div>
        <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 dash-table">
            <thead>
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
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
                            <span class="dash-tag {{ $t['type'] === 'income' ? 'is-income' : '' }}">{{ $t['category'] }}</span>
                            @if ($t['type'] === 'expense' && $t['is_hpp'])
                                <span class="dash-tag is-hpp">Modal</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $t['description'] ?: '-' }}</div>
                            @if (!empty($t['items_summary']))
                                <div class="small text-muted text-truncate" style="max-width: 420px;">
                                    {{ $t['items_summary'] }}@if ($t['items_count'] > 3), +{{ $t['items_count'] - 3 }} lainnya @endif
                                </div>
                            @endif
                        </td>
                        @if (auth()->user()->isAdmin())
                            <td class="text-muted">{{ $t['owner'] }}</td>
                        @endif
                        <td class="text-end fw-semibold text-nowrap tabular-nums {{ $t['type'] === 'income' ? 'text-success' : 'text-danger' }}">
                            {{ $t['type'] === 'income' ? '+' : '-' }} Rp {{ number_format($t['amount'], 0, ',', '.') }}
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($t['sale_id'])
                                <a href="{{ route('sales.edit', $t['sale_id']) }}" class="btn btn-sm btn-light border">Lihat</a>
                            @else
                                <a href="{{ route('transactions.edit', $t['id']) }}" class="btn btn-sm btn-light border">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-muted py-5">
                            <div class="mb-1 fw-medium text-dark">Belum ada transaksi</div>
                            <div class="small">Transaksi yang Anda catat akan muncul di sini.</div>
                        </td>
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
    const trendCanvas = document.getElementById('financialTrendChart');

    if (trendCanvas && window.Chart) {
        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";
        Chart.defaults.color = '#64756d';
        const ctx = trendCanvas.getContext('2d');
        const incomeGrad = ctx.createLinearGradient(0, 0, 0, 260);
        incomeGrad.addColorStop(0, 'rgba(26, 122, 76, 0.85)');
        incomeGrad.addColorStop(1, 'rgba(26, 122, 76, 0.20)');

        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: trendData.map(item => item.label),
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: trendData.map(item => item.income),
                        backgroundColor: incomeGrad,
                        hoverBackgroundColor: 'rgba(26, 122, 76, 0.95)',
                        borderRadius: 6,
                        borderSkipped: false,
                        maxBarThickness: 42
                    },
                    {
                        label: 'Pengeluaran',
                        data: trendData.map(item => item.expense),
                        backgroundColor: 'rgba(220, 98, 98, 0.35)',
                        hoverBackgroundColor: 'rgba(220, 98, 98, 0.55)',
                        borderRadius: 6,
                        borderSkipped: false,
                        maxBarThickness: 42
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 16, color: '#475a51', font: { size: 12, weight: '500' } }
                    },
                    tooltip: {
                        backgroundColor: '#18221d',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: { label: function (ctx) { return ' ' + ctx.dataset.label + ': ' + window.formatRupiah(ctx.raw); } }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 12 }, color: '#6b7c74' } },
                    y: {
                        grid: { color: '#edf1ef', drawTicks: false },
                        border: { display: false },
                        ticks: {
                            padding: 10, font: { size: 11 }, color: '#6b7c74',
                            callback: function (value) {
                                const abs = Math.abs(value);
                                if (abs >= 1000000) return 'Rp ' + (value / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                                if (abs >= 1000) return 'Rp ' + (value / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
                                return 'Rp ' + value;
                            }
                        }
                    }
                }
            }
        });
    }

    // Analisis cepat (fungsi AI tetap ada, tampilan diringkas)
    const button = document.getElementById('runAiAnalysis');
    if (!button) return;
    const loading = document.getElementById('aiAnalysisLoading');
    const errorBox = document.getElementById('aiAnalysisError');
    const resultBox = document.getElementById('aiAnalysisResult');
    const hint = document.getElementById('aiAnalysisHint');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const endpoint = @json(route('ai.analyze'));

    button.addEventListener('click', async function () {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
        loading.classList.remove('d-none');
        errorBox.classList.add('d-none');
        resultBox.classList.add('d-none');
        hint.classList.add('d-none');
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' },
                body: JSON.stringify({ type: 'dashboard' })
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Analisis gagal diproses.');
            document.getElementById('aiAnalysisSummary').textContent = data.ringkasan || 'Belum ada ringkasan.';
            document.getElementById('aiAnalysisBasis').textContent = data.dasar_strategi || '';
            document.getElementById('aiAnalysisSource').textContent = data.source === 'local' ? 'Sumber: analisis otomatis lokal' : 'Sumber: AI ' + (data.model || data.source || '');
            resultBox.classList.remove('d-none');
        } catch (error) {
            errorBox.textContent = error instanceof Error ? error.message : 'Terjadi kesalahan saat meminta analisis.';
            errorBox.classList.remove('d-none');
            hint.classList.remove('d-none');
        } finally {
            loading.classList.add('d-none');
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Analisis Ulang';
        }
    });
});
</script>
@endpush
