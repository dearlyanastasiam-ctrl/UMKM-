@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')
@section('page-subtitle', 'Ringkasan performa usaha periode ' . $month)

@section('page-actions')
    <a href="{{ route('sales.create') }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-cart-plus me-1"></i> Catat Penjualan
    </a>
    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-outline-success btn-sm">
        <i class="bi bi-receipt me-1"></i> Catat Belanja & Biaya
    </a>
    <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Untung Rugi
    </a>
@endsection

@section('content')
@php
    $prevProfit = $previous['net_profit'] ?? 0;
    $profitDiffPct = $prevProfit != 0 ? round((($current['net_profit'] - $prevProfit) / abs($prevProfit)) * 100) : null;
@endphp

@if ($current['net_profit'] < 0)
    <div class="alert alert-danger border-0 shadow-sm mb-3">
        <i class="bi bi-exclamation-octagon-fill me-2"></i>
        <strong>Perhatian:</strong> Total pengeluaran bulan ini melebihi pemasukan (rugi bersih Rp {{ number_format(abs($current['net_profit']), 0, ',', '.') }}). Periksa rincian pengeluaran pada Laporan Untung Rugi.
    </div>
@elseif ($current['total_revenue'] > 0 && $current['net_margin'] < 10)
    <div class="alert alert-warning border-0 shadow-sm mb-3">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Untung bersih bulan ini hanya {{ $current['net_margin'] }}% dari pemasukan (di bawah 10%). Coba cek biaya bahan atau biaya usaha yang bisa dihemat.
    </div>
@endif

<section class="umkm-ai-card p-4 p-lg-5 mb-4" id="aiAnalysisCard">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3">
            <span class="umkm-ai-icon flex-shrink-0"><i class="bi bi-stars"></i></span>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0">Asisten Analisis Keuangan</h2>
                    <span class="badge rounded-pill text-bg-light border">AI + data usaha</span>
                </div>
                <p class="text-muted small mb-0">
                    Temukan perubahan omzet, biaya yang perlu diperhatikan, dan langkah terukur untuk memperbaiki atau meningkatkan laba.
                </p>
            </div>
        </div>
        <button type="button" class="btn btn-umkm px-4 flex-shrink-0" id="runAiAnalysis">
            <i class="bi bi-magic me-1"></i> Analisis Usaha Saya
        </button>
    </div>

    <div class="small text-muted mt-3" id="aiAnalysisHint">
        Analisis membandingkan periode berjalan dengan tanggal yang sama bulan lalu.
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
                <span class="small text-uppercase fw-bold text-success">Ringkasan kondisi usaha</span>
                <span class="badge rounded-pill bg-green-soft" id="aiAnalysisFocus"></span>
            </div>
            <p class="mb-2 fw-semibold" id="aiAnalysisSummary"></p>
            <div class="small text-muted" id="aiAnalysisBasis"></div>
        </div>

        <div class="umkm-ai-result-card p-3 p-lg-4 mt-3">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-lightbulb text-warning me-1"></i> Tiga saran untuk usaha</h3>
            <ol class="umkm-ai-list mb-0" id="aiSuggestions"></ol>
        </div>
        <div class="d-flex flex-wrap justify-content-between gap-2 mt-3 small text-muted">
            <span id="aiAnalysisSource"></span>
            <span id="aiAnalysisNotice"></span>
        </div>
    </div>
</section>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold">Total Pemasukan</div>
                    <div class="h4 fw-bold text-success mt-1 mb-1">Rp {{ number_format($current['total_revenue'], 0, ',', '.') }}</div>
                    <small class="text-muted">Bulan {{ $month }}</small>
                </div>
                <span class="umkm-kpi-icon bg-green-soft"><i class="bi bi-arrow-down-left-circle"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold">Total Pengeluaran</div>
                    <div class="h4 fw-bold text-dark mt-1 mb-1">Rp {{ number_format($current['total_expense'], 0, ',', '.') }}</div>
                    <small class="text-muted">Modal bahan: Rp {{ number_format($current['total_cogs'], 0, ',', '.') }} · Biaya usaha: Rp {{ number_format($current['total_opex'], 0, ',', '.') }}</small>
                </div>
                <span class="umkm-kpi-icon bg-light text-secondary"><i class="bi bi-arrow-up-right-circle"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="umkm-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold">
                        {{ $current['net_profit'] >= 0 ? 'Keuntungan Bersih' : 'Kerugian Bersih' }}
                    </div>
                    <div class="h4 fw-bold mt-1 mb-1 {{ $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($current['net_profit'], 0, ',', '.') }}
                    </div>
                    <small class="{{ $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        Untung {{ $current['net_margin'] }}% dari pemasukan
                        @if ($profitDiffPct !== null)
                            · {{ $profitDiffPct >= 0 ? '▲' : '▼' }} {{ abs($profitDiffPct) }}% vs bulan lalu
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

<!-- Chart.js Section -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="umkm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Grafik Keuangan 6 Bulan Terakhir</h2>
                    <small class="text-muted">Uang masuk, uang keluar, dan untung/rugi tiap bulan</small>
                </div>
                <span class="badge bg-green-soft">Chart.js</span>
            </div>
            <div style="height: 290px;">
                <canvas id="financialTrendChart"></canvas>
            </div>
        </div>
    </div>

</div>

<!-- Recent Transactions -->
<div class="umkm-card overflow-hidden">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h6 fw-bold mb-0">Uang Masuk & Keluar Terbaru</h2>
            <small class="text-muted">5 transaksi pemasukan &amp; pengeluaran terakhir</small>
        </div>
        <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">Lihat Semua Transaksi</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    @if (auth()->user()->isAdmin())
                        <th>UMKM</th>
                    @endif
                    <th class="text-end pe-4">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recent as $t)
                    <tr>
                        <td class="ps-4 text-muted">{{ \Carbon\Carbon::parse($t['date'])->format('d M Y') }}</td>
                        <td>
                            <span class="badge {{ $t['type'] === 'income' ? 'bg-green-soft' : 'bg-light text-dark border' }}">
                                {{ $t['category'] }}
                            </span>
                        </td>
                        <td>{{ $t['description'] ?: '–' }}</td>
                        @if (auth()->user()->isAdmin())
                            <td class="text-muted">{{ $t['owner'] }}</td>
                        @endif
                        <td class="text-end pe-4 fw-bold {{ $t['type'] === 'income' ? 'text-success' : 'text-danger' }}">
                            {{ $t['type'] === 'income' ? '+' : '-' }} Rp {{ number_format($t['amount'], 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 5 : 4 }}" class="text-center text-muted py-4">Belum ada transaksi tercatat.</td>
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
        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: trendData.map(item => item.label),
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: trendData.map(item => item.income),
                        backgroundColor: 'rgba(25, 135, 84, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Pengeluaran',
                        data: trendData.map(item => item.expense),
                        backgroundColor: 'rgba(108, 117, 125, 0.65)',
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

    function renderSuggestions(data) {
        const list = document.getElementById('aiSuggestions');
        const items = [
            ...(Array.isArray(data.rekomendasi) ? data.rekomendasi : []),
            ...(Array.isArray(data.strategi_bulan_depan) ? data.strategi_bulan_depan : []),
            ...(Array.isArray(data.peringatan) ? data.peringatan : []),
            ...(Array.isArray(data.temuan) ? data.temuan : []),
        ].filter((value, index, values) => typeof value === 'string' && value.trim() && values.indexOf(value) === index)
            .slice(0, 3);
        list.replaceChildren();

        items.forEach(function (value) {
            const item = document.createElement('li');
            item.textContent = value;
            list.appendChild(item);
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

            renderSuggestions(data);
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
