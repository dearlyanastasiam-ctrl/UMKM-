@extends('layouts.app')

@section('title', 'Laporan Untung Rugi Rinci')
@section('page-title', 'Laporan Untung Rugi')
@section('page-subtitle', $business . ' · Periode ' . \Carbon\Carbon::parse($report['from'])->format('d M Y') . ' s/d ' . \Carbon\Carbon::parse($report['to'])->format('d M Y'))

@section('page-actions')
    @php
        $exportParams = array_filter([
            'period' => $filters['period'] ?? 'monthly',
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'user_id' => $filters['user_id'] ?? null,
            'q' => $filters['q'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    @endphp
    <a href="{{ route('reports.export-pdf', $exportParams) }}" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
    </a>
    <a href="{{ route('reports.export-excel', $exportParams) }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i> Excel
    </a>
    <a href="{{ route('reports.export', $exportParams) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-filetype-csv me-1"></i> CSV
    </a>
    <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i> Cetak
    </button>
@endsection

@section('content')
@php
    $cogsPct = $report['total_revenue'] > 0 ? round(($report['total_cogs'] / $report['total_revenue']) * 100, 1) : 0;
    $opexPct = $report['total_revenue'] > 0 ? round(($report['total_opex'] / $report['total_revenue']) * 100, 1) : 0;
    $grossMargin = $report['total_revenue'] > 0 ? round(($report['gross_profit'] / $report['total_revenue']) * 100, 1) : 0;
    $missingCostCount = collect($report['products'])->where('cost_ready', false)->count();
@endphp

<!-- Filter Periode & Pencarian -->
<div class="umkm-card p-3 p-md-4 mb-3 no-print">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted text-uppercase me-1">Periode Cepat:</span>
            @foreach (['daily' => 'Hari Ini', 'weekly' => 'Minggu Ini', 'monthly' => 'Bulan Ini', 'custom' => 'Tanggal Kustom'] as $key => $label)
                <a href="{{ route('reports.profit-loss', array_filter(['period' => $key, 'user_id' => $filters['user_id'] ?? null, 'q' => $filters['q'] ?? null])) }}"
                   class="btn btn-sm {{ ($filters['period'] ?? 'monthly') === $key ? 'btn-umkm' : 'btn-outline-secondary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <button type="button" class="btn btn-outline-success btn-sm" id="runReportAiBtn">
            <i class="bi bi-stars me-1"></i> Analisis AI Periode Ini
        </button>
    </div>

    <form method="GET" action="{{ route('reports.profit-loss') }}" class="row g-2 align-items-end">
        <input type="hidden" name="period" value="custom">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Cari Item / Kategori / Produk</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Contoh: cabai, mie ayam, gas">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control form-control-sm">
        </div>
        @if (auth()->user()->isAdmin())
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Filter UMKM</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">Semua UMKM</option>
                    @foreach ($owners as $o)
                        <option value="{{ $o->id }}" @selected(($filters['user_id'] ?? '') == $o->id)>
                            {{ $o->business_name ?: $o->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-umkm btn-sm flex-grow-1"><i class="bi bi-search me-1"></i> Tampilkan</button>
            <a href="{{ route('reports.profit-loss', ['period' => 'monthly']) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>

    @if (!empty($report['search']))
        <div class="alert alert-light border mt-3 mb-0 py-2 small">
            <i class="bi bi-funnel text-success me-1"></i>
            Menampilkan rincian yang cocok dengan kata kunci: <strong>"{{ $report['search'] }}"</strong>.
            <a href="{{ route('reports.profit-loss', ['period' => $filters['period'], 'from' => $filters['from'], 'to' => $filters['to'], 'user_id' => $filters['user_id']]) }}" class="ms-2 text-success fw-semibold">Hapus pencarian</a>
        </div>
    @endif
</div>

<!-- Hasil Analisis AI untuk Laporan Periode Ini -->
<div class="umkm-ai-card p-3 p-md-4 mb-3 d-none no-print" id="reportAiPanel">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
        <div class="d-flex align-items-center gap-2">
            <span class="umkm-brand-badge" style="width: 32px; height: 32px; font-size: 0.95rem;"><i class="bi bi-stars"></i></span>
            <h2 class="h6 fw-bold mb-0">Analisis AI Periode {{ \Carbon\Carbon::parse($report['from'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($report['to'])->format('d M Y') }}</h2>
            <span class="badge rounded-pill bg-green-soft" id="reportAiFocus"></span>
        </div>
        <button type="button" class="btn-close btn-sm" id="closeReportAiBtn" aria-label="Tutup"></button>
    </div>
    <div id="reportAiLoading" class="small text-success fw-semibold py-2 d-none">
        <span class="spinner-border spinner-border-sm me-1"></span> Sedang menganalisis laporan periode ini...
    </div>
    <div id="reportAiError" class="alert alert-danger small py-2 mb-0 d-none"></div>
    <div id="reportAiBody" class="d-none">
        <p class="small fw-semibold mb-1" id="reportAiSummary"></p>
        <p class="small text-muted mb-2" id="reportAiBasis"></p>
        <div class="row g-2">
            <div class="col-md-6">
                <div class="bg-white border rounded-3 p-3 h-100">
                    <div class="small fw-bold text-success mb-1">Temuan &amp; Saran</div>
                    <ul class="small mb-0 ps-3" id="reportAiFindings"></ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="bg-white border rounded-3 p-3 h-100">
                    <div class="small fw-bold text-dark mb-1">Langkah Perbaikan Laba</div>
                    <ol class="small mb-0 ps-3" id="reportAiStrategies"></ol>
                </div>
            </div>
        </div>
        <div class="small text-muted mt-2 d-flex justify-content-between">
            <span id="reportAiSource"></span>
            <span id="reportAiNotice"></span>
        </div>
    </div>
</div>

<!-- Navigasi Cepat Antar Bagian -->
<div class="umkm-jump-pills d-flex flex-wrap gap-2 mb-3 no-print">
    <a href="#bagian-ringkasan" class="umkm-jump-pill"><i class="bi bi-pie-chart"></i> Ringkasan</a>
    <a href="#bagian-pengeluaran" class="umkm-jump-pill"><i class="bi bi-receipt"></i> 1. Rincian Pengeluaran ({{ count($report['expense_categories']) }})</a>
    <a href="#bagian-produk" class="umkm-jump-pill"><i class="bi bi-box-seam"></i> 2. Untung Per Produk ({{ count($report['products']) }})</a>
    @if (!empty($report['daily_totals']))
        <a href="#bagian-harian" class="umkm-jump-pill"><i class="bi bi-calendar3"></i> 3. Rekap Harian ({{ count($report['daily_totals']) }})</a>
    @endif
</div>

<!-- Ringkasan Utama Laba Rugi -->
<div class="umkm-card p-4 mb-4" id="bagian-ringkasan">
    <div class="text-center border-bottom pb-3 mb-4">
        <h2 class="h4 fw-bold text-uppercase mb-1">Laporan Untung Rugi Rinci</h2>
        <div class="fw-semibold text-success">{{ $business }}</div>
        <div class="small text-muted">
            Periode {{ \Carbon\Carbon::parse($report['from'])->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($report['to'])->format('d M Y') }}
        </div>
    </div>

    <!-- Alur Hitung Sederhana -->
    <div class="umkm-flow-box bg-light mb-4 d-flex flex-wrap align-items-center justify-content-center gap-2 small">
        <span class="fw-semibold text-muted me-1">Alur Hitung:</span>
        <span>Pemasukan <strong class="text-success tabular-nums">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">&minus;</span>
        <span>Modal Bahan <strong class="text-dark tabular-nums">Rp {{ number_format($report['total_cogs'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">=</span>
        <span>Untung Kotor <strong class="{{ $report['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }} tabular-nums">Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">&minus;</span>
        <span>Biaya Usaha <strong class="text-dark tabular-nums">Rp {{ number_format($report['total_opex'], 0, ',', '.') }}</strong></span>
        <span class="umkm-flow-operator">=</span>
        <span class="badge {{ $report['net_profit'] >= 0 ? 'bg-success' : 'bg-danger' }} fs-6 fw-bold tabular-nums">
            {{ $report['net_profit'] >= 0 ? 'Untung' : 'Rugi' }} Rp {{ number_format(abs($report['net_profit']), 0, ',', '.') }}
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-green-soft border-green-soft h-100">
                <div class="small text-muted fw-semibold">
                    Total Pemasukan
                    <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Seluruh uang masuk dari penjualan dan pemasukan lain.">?</span>
                </div>
                <div class="h5 fw-bold text-success mb-1 mt-1 tabular-nums">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
                <small class="text-muted">{{ count($report['revenues']) }} sumber pemasukan</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-light h-100">
                <div class="small text-muted fw-semibold">
                    Total Pengeluaran
                    <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Gabungan Modal Bahan (HPP) dan Biaya Usaha rutin.">?</span>
                </div>
                <div class="h5 fw-bold text-dark mb-1 mt-1 tabular-nums">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</div>
                <small class="text-muted">Modal bahan {{ $cogsPct }}% · Biaya usaha {{ $opexPct }}%</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-white h-100">
                <div class="small text-muted fw-semibold">
                    Untung Kotor
                    <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Sisa uang dari penjualan setelah dikurangi modal bahan baku & kemasan (sebelum bayar listrik, sewa, gaji).">?</span>
                </div>
                <div class="h5 fw-bold mb-1 mt-1 tabular-nums {{ $report['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}
                </div>
                <small class="text-muted">Margin kotor {{ $grossMargin }}%</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 h-100 {{ $report['net_profit'] >= 0 ? 'bg-green-soft border-green-soft' : 'bg-danger-subtle border-danger-subtle' }}">
                <div class="small text-muted fw-semibold">
                    {{ $report['net_profit'] >= 0 ? 'KEUNTUNGAN BERSIH' : 'KERUGIAN BERSIH' }}
                    <span class="umkm-help-badge" data-bs-toggle="tooltip" title="Uang bersih yang benar-benar menjadi keuntungan (atau kerugian) usaha pada periode ini.">?</span>
                </div>
                <div class="h5 fw-bold mb-1 mt-1 tabular-nums {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                </div>
                <small class="{{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                    Untung bersih {{ $report['net_margin'] }}% dari pemasukan
                </small>
            </div>
        </div>
    </div>

    <!-- Ikhtisar Tabel + Chart.js -->
    <div class="row g-4 align-items-center">
        <div class="col-lg-7">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Pos Keuangan</th>
                            <th class="text-end">% Pemasukan</th>
                            <th class="text-end">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-light fw-bold"><td colspan="3">A. PENDAPATAN / PEMASUKAN</td></tr>
                        @forelse ($report['revenues'] as $rev)
                            <tr>
                                <td class="ps-4">{{ $rev['name'] }} <small class="text-muted">({{ $rev['tx_count'] }} transaksi)</small></td>
                                <td class="text-end text-muted tabular-nums">{{ $rev['pct_revenue'] }}%</td>
                                <td class="text-end text-success fw-semibold tabular-nums">Rp {{ number_format($rev['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada pemasukan pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold bg-green-soft">
                            <td colspan="2">Total Pemasukan</td>
                            <td class="text-end tabular-nums">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</td>
                        </tr>

                        <tr class="table-light fw-bold"><td colspan="3">B. MODAL BAHAN (HPP)</td></tr>
                        @forelse ($report['cogs'] as $cat)
                            <tr>
                                <td class="ps-4">{{ $cat['name'] }} <small class="text-muted">({{ count($cat['items']) }} item)</small></td>
                                <td class="text-end text-muted tabular-nums">{{ $cat['pct_revenue'] }}%</td>
                                <td class="text-end text-danger tabular-nums">(Rp {{ number_format($cat['total'], 0, ',', '.') }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada modal bahan pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold">
                            <td colspan="2">Total Modal Bahan</td>
                            <td class="text-end text-danger tabular-nums">(Rp {{ number_format($report['total_cogs'], 0, ',', '.') }})</td>
                        </tr>

                        <tr class="fw-bold bg-light">
                            <td colspan="2">Untung Kotor (Pemasukan &minus; Modal Bahan)</td>
                            <td class="text-end tabular-nums {{ $report['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}
                            </td>
                        </tr>

                        <tr class="table-light fw-bold"><td colspan="3">C. BIAYA USAHA (Gaji, Sewa, Listrik, Gas, dll.)</td></tr>
                        @forelse ($report['opex'] as $cat)
                            <tr>
                                <td class="ps-4">{{ $cat['name'] }} <small class="text-muted">({{ count($cat['items']) }} item)</small></td>
                                <td class="text-end text-muted tabular-nums">{{ $cat['pct_revenue'] }}%</td>
                                <td class="text-end text-danger tabular-nums">(Rp {{ number_format($cat['total'], 0, ',', '.') }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada biaya usaha pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold">
                            <td colspan="2">Total Biaya Usaha</td>
                            <td class="text-end text-danger tabular-nums">(Rp {{ number_format($report['total_opex'], 0, ',', '.') }})</td>
                        </tr>

                        <tr class="fw-bold fs-6 {{ $report['net_profit'] >= 0 ? 'bg-green-soft' : 'table-danger' }}">
                            <td colspan="2">{{ $report['net_profit'] >= 0 ? 'KEUNTUNGAN BERSIH (UNTUNG)' : 'KERUGIAN BERSIH (RUGI)' }}</td>
                            <td class="text-end tabular-nums {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-5 no-print">
            <div class="border rounded-3 p-3 bg-light">
                <div class="small fw-bold mb-2">Perbandingan Pemasukan vs Pos Pengeluaran</div>
                <div style="height: 290px;">
                    <canvas id="reportBreakdownChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

@if (!auth()->user()->isAdmin())
    <div class="umkm-card p-4 mb-4 no-print">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="flex-grow-1" style="min-width: 240px;">
                <h3 class="h6 fw-bold mb-1">Target Untung Bulanan</h3>
                @if ($target)
                    <div class="umkm-progress-thin mb-2">
                        <div class="bg-success h-100" style="width: {{ $targetProgress }}%;"></div>
                    </div>
                    <p class="small text-muted mb-0">
                        Capaian bulan ini <strong>{{ $targetProgress }}%</strong> dari target <strong>Rp {{ number_format($target, 0, ',', '.') }}</strong>
                    </p>
                @else
                    <p class="small text-muted mb-0">Atur target untung bulanan agar lebih mudah memantau perkembangan usaha.</p>
                @endif
            </div>
            <form method="POST" action="{{ route('dashboard.target') }}" class="d-flex gap-2">
                @csrf
                @method('PATCH')
                <input type="number" name="profit_target" min="0" value="{{ $target }}" class="form-control form-control-sm" style="width: 200px;" placeholder="Target untung (Rp)">
                <button type="submit" class="btn btn-umkm btn-sm px-3">Simpan</button>
            </form>
        </div>
    </div>
@endif

<!-- 1. Rincian Pengeluaran Satu Per Satu Per Kategori -->
<div class="mb-5" id="bagian-pengeluaran">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="h5 fw-bold mb-1">1. Ke mana saja uang keluar</h3>
            <p class="small text-muted mb-0">Pengeluaran dikelompokkan per kategori, lengkap dengan jumlah beli, harga satuan, dan porsinya terhadap pemasukan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            @if (!empty($report['expense_categories']))
                <button type="button" class="btn btn-outline-secondary btn-sm" data-collapse-action="show" data-collapse-target=".expense-cat-collapse">Buka Semua</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-collapse-action="hide" data-collapse-target=".expense-cat-collapse">Tutup Semua</button>
            @endif
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Tambah Pengeluaran
            </a>
        </div>
    </div>

    @forelse ($report['expense_categories'] as $catIdx => $cat)
        <div class="umkm-card overflow-hidden mb-3">
            <div class="p-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $cat['is_hpp'] ? 'bg-green-soft' : 'bg-light' }}">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-bold text-dark fs-6">{{ $cat['name'] }}</span>
                    <span class="badge {{ $cat['is_hpp'] ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                        {{ $cat['is_hpp'] ? 'Modal Bahan' : 'Biaya Usaha' }}
                    </span>
                    <small class="text-muted">({{ $cat['tx_count'] }} transaksi · {{ count($cat['items']) }} item)</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end">
                        <div class="fw-bold text-danger tabular-nums">Rp {{ number_format($cat['total'], 0, ',', '.') }}</div>
                        <small class="text-muted">{{ $cat['pct_revenue'] }}% Pemasukan · {{ $cat['pct_expense'] }}% Pengeluaran</small>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary no-print" type="button" data-bs-toggle="collapse" data-bs-target="#expCat{{ $catIdx }}" aria-expanded="true">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            </div>

            <div class="collapse show expense-cat-collapse" id="expCat{{ $catIdx }}">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">No</th>
                                <th>Nama Item / Bahan</th>
                                <th class="text-end">Jumlah</th>
                                <th>Satuan</th>
                                <th class="text-end">Harga / Satuan</th>
                                <th class="text-end">Subtotal Biaya</th>
                                <th class="text-end">% Kategori</th>
                                <th class="text-end pe-4">% Pemasukan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cat['items'] as $idx => $item)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $idx + 1 }}</td>
                                    <td class="{{ $item['has_detail'] ? 'fw-semibold text-dark' : 'fst-italic text-muted' }}">
                                        {{ $item['name'] }}
                                        @if ($item['has_detail'] && $item['purchase_count'] > 1)
                                            <span class="badge bg-light text-muted border fw-normal ms-1">{{ $item['purchase_count'] }}× beli</span>
                                        @endif
                                    </td>
                                    <td class="text-end tabular-nums">{{ rtrim(rtrim(number_format($item['quantity'], 3, ',', '.'), '0'), ',') }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $item['unit'] }}</span></td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($item['unit_price'], 0, ',', '.') }} / {{ $item['unit'] }}</td>
                                    <td class="text-end fw-bold text-danger tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted tabular-nums">{{ $item['pct_category'] }}%</td>
                                    <td class="text-end pe-4 text-muted tabular-nums">{{ $item['pct_revenue'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="5" class="ps-4">Total Kategori {{ $cat['name'] }}</td>
                                <td class="text-end text-danger tabular-nums">Rp {{ number_format($cat['total'], 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">100%</td>
                                <td class="text-end pe-4 tabular-nums">{{ $cat['pct_revenue'] }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="umkm-card p-4 text-center text-muted small">
            Belum ada data pengeluaran pada periode atau kata kunci pencarian ini.
        </div>
    @endforelse
</div>

<!-- 2. Analisis Untung/Rugi Per Produk & Per Porsi -->
<div class="mb-5" id="bagian-produk">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="h5 fw-bold mb-1">2. Untung tiap produk</h3>
            <p class="small text-muted mb-0">Bandingkan omzet, modal per porsi/satuan, dan keuntungan masing-masing produk. Klik rincian harian pada tiap produk untuk melihat per tanggal.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            @if (!empty($report['products']))
                <button type="button" class="btn btn-outline-secondary btn-sm" data-collapse-action="show" data-collapse-target=".product-daily-collapse">Buka Semua Harian</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-collapse-action="hide" data-collapse-target=".product-daily-collapse">Tutup Semua</button>
            @endif
            <a href="{{ route('products.index') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-seam me-1"></i> Kelola Harga &amp; Modal
            </a>
        </div>
    </div>

    @if ($missingCostCount > 0)
        <div class="alert alert-warning border-0 shadow-sm small mb-3 no-print">
            <i class="bi bi-info-circle-fill me-1"></i>
            Ada <strong>{{ $missingCostCount }} produk</strong> yang belum memiliki Modal / HPP, sehingga untung produk tersebut belum bisa dihitung penuh.
            <a href="{{ route('products.index') }}" class="alert-link ms-1">Lengkapi di Produk &amp; Harga &rarr;</a>
        </div>
    @endif

    @if (empty($report['products']))
        <div class="umkm-card p-4 text-center text-muted small">
            Belum ada data penjualan produk pada periode ini. Catat penjualan di menu Catat Jualan agar rincian per produk tampil.
        </div>
    @else
        <!-- Tabel Perbandingan Cepat Semua Produk -->
        <div class="umkm-card overflow-hidden mb-3">
            <div class="p-3 px-4 border-bottom bg-light d-flex justify-content-between align-items-center">
                <span class="fw-bold small">Ringkasan Perbandingan Semua Produk</span>
                <span class="badge bg-green-soft">{{ count($report['products']) }} produk terjual</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th class="ps-4">Produk</th>
                            <th class="text-end">Terjual</th>
                            <th class="text-end">Rata-rata / Hari</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-end">Modal / Unit</th>
                            <th class="text-end">Untung / Unit</th>
                            <th class="text-end">Total Omzet</th>
                            <th class="text-end pe-4">Total Untung</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['products'] as $p)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $p['name'] }}</td>
                                <td class="text-end tabular-nums">{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</td>
                                <td class="text-end text-muted tabular-nums">{{ $p['avg_daily_qty'] }} {{ $p['unit'] }}</td>
                                <td class="text-end tabular-nums">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">
                                    @if ($p['cost_ready'])
                                        Rp {{ number_format($p['cost_per_portion'], 0, ',', '.') }}
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold tabular-nums {{ $p['profit_per_portion'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $p['cost_ready'] ? 'Rp ' . number_format($p['profit_per_portion'], 0, ',', '.') : '–' }}
                                </td>
                                <td class="text-end fw-semibold tabular-nums">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</td>
                                <td class="text-end pe-4 fw-bold tabular-nums {{ $p['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    @if ($p['cost_ready'])
                                        Rp {{ number_format($p['profit'], 0, ',', '.') }}
                                        <small class="text-muted fw-normal">({{ $p['margin_percent'] }}%)</small>
                                    @else
                                        –
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rincian Harian Per Produk (Bisa Dibuka/Tutup) -->
        @foreach ($report['products'] as $pIdx => $p)
            @php $openByDefault = !empty($report['search']); @endphp
            <div class="umkm-card overflow-hidden mb-3">
                <div class="p-3 px-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h4 class="h6 fw-bold mb-1">{{ $p['name'] }}</h4>
                        <div class="small text-muted">
                            Terjual: <strong class="text-dark">{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</strong>
                            ({{ count($p['daily']) }} hari aktif · rata-rata {{ $p['avg_daily_qty'] }} {{ $p['unit'] }}/hari)
                            · Margin: <strong>{{ $p['margin_percent'] }}%</strong>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="px-3 py-1 bg-white border rounded-3 text-end">
                            <div class="text-muted" style="font-size: 0.7rem;">Harga / {{ $p['unit'] }}</div>
                            <div class="fw-bold text-dark small tabular-nums">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</div>
                        </div>
                        <div class="px-3 py-1 bg-white border rounded-3 text-end">
                            <div class="text-muted" style="font-size: 0.7rem;">Modal / {{ $p['unit'] }}</div>
                            <div class="fw-bold small tabular-nums {{ $p['cost_ready'] ? 'text-secondary' : 'text-warning' }}">
                                {{ $p['cost_ready'] ? 'Rp ' . number_format($p['cost_per_portion'], 0, ',', '.') : 'Belum diisi' }}
                            </div>
                        </div>
                        <div class="px-3 py-1 border rounded-3 text-end {{ $p['profit_per_portion'] >= 0 ? 'bg-green-soft border-green-soft' : 'bg-danger-subtle' }}">
                            <div class="text-muted" style="font-size: 0.7rem;">Untung / {{ $p['unit'] }}</div>
                            <div class="fw-bold small tabular-nums {{ $p['profit_per_portion'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $p['cost_ready'] ? ($p['profit_per_portion'] >= 0 ? '+' : '') . 'Rp ' . number_format($p['profit_per_portion'], 0, ',', '.') : '–' }}
                            </div>
                        </div>
                        <button class="btn btn-sm btn-outline-success no-print" type="button" data-bs-toggle="collapse" data-bs-target="#prodDaily{{ $pIdx }}" aria-expanded="{{ $openByDefault ? 'true' : 'false' }}">
                            <i class="bi bi-calendar-week me-1"></i> Rincian Harian
                        </button>
                    </div>
                </div>

                <div class="collapse product-daily-collapse {{ $openByDefault ? 'show' : '' }}" id="prodDaily{{ $pIdx }}">
                    <div class="table-responsive border-top">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th class="text-end">{{ ucfirst($p['unit']) }} Terjual</th>
                                    <th class="text-end">Harga / {{ $p['unit'] }}</th>
                                    <th class="text-end">Modal / {{ $p['unit'] }}</th>
                                    <th class="text-end">Omzet Hari Itu</th>
                                    <th class="text-end">Total Modal</th>
                                    <th class="text-end pe-4">Untung / Rugi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($p['daily'] as $d)
                                    <tr>
                                        <td class="ps-4 text-muted">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</td>
                                        <td class="text-end fw-semibold tabular-nums">{{ number_format($d['quantity'], 0, ',', '.') }} {{ $p['unit'] }}</td>
                                        <td class="text-end tabular-nums">Rp {{ number_format($d['price_per_portion'], 0, ',', '.') }}</td>
                                        <td class="text-end text-muted tabular-nums">Rp {{ number_format($d['cost_per_portion'], 0, ',', '.') }}</td>
                                        <td class="text-end tabular-nums">Rp {{ number_format($d['revenue'], 0, ',', '.') }}</td>
                                        <td class="text-end text-muted tabular-nums">Rp {{ number_format($d['total_cost'], 0, ',', '.') }}</td>
                                        <td class="text-end pe-4 fw-bold tabular-nums {{ $d['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $d['profit'] >= 0 ? '+' : '' }}Rp {{ number_format($d['profit'], 0, ',', '.') }}
                                            <span class="badge ms-1 {{ $d['profit'] >= 0 ? 'bg-green-soft' : 'bg-danger-subtle text-danger' }}">
                                                {{ $d['profit'] >= 0 ? 'Untung' : 'Rugi' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="table-light fw-bold">
                                    <td class="ps-4">Total {{ $p['name'] }}</td>
                                    <td class="text-end tabular-nums">{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($p['cost_per_portion'], 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($p['total_cost'], 0, ',', '.') }}</td>
                                    <td class="text-end pe-4 tabular-nums {{ $p['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $p['profit'] >= 0 ? '+' : '' }}Rp {{ number_format($p['profit'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>

<!-- 3. Rekap Harian Keseluruhan -->
@if (!empty($report['daily_totals']))
    <div class="umkm-card overflow-hidden" id="bagian-harian">
        <div class="p-3 px-4 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="h6 fw-bold mb-0">3. Jualan dan uang kas per hari</h3>
                <small class="text-muted">Melihat hari mana yang paling ramai, serta perbandingan uang kas masuk dan keluar tiap hari</small>
            </div>
            <span class="badge bg-light text-dark border">{{ count($report['daily_totals']) }} hari tercatat</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Tanggal</th>
                        <th class="text-end">Total Terjual</th>
                        <th>Rincian Produk Terjual</th>
                        <th class="text-end">Pemasukan Kas</th>
                        <th class="text-end">Pengeluaran Kas</th>
                        <th class="text-end pe-4">Selisih Kas Harian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['daily_totals'] as $d)
                        <tr>
                            <td class="ps-4 text-muted text-nowrap">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</td>
                            <td class="text-end fw-semibold text-nowrap tabular-nums">{{ number_format($d['quantity'], 0, ',', '.') }} item</td>
                            <td class="text-muted">{{ $d['items_summary'] }}</td>
                            <td class="text-end text-success fw-semibold text-nowrap tabular-nums">Rp {{ number_format($d['actual_income'], 0, ',', '.') }}</td>
                            <td class="text-end text-danger text-nowrap tabular-nums">Rp {{ number_format($d['actual_expense'], 0, ',', '.') }}</td>
                            <td class="text-end pe-4 fw-bold text-nowrap tabular-nums {{ $d['actual_net'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $d['actual_net'] >= 0 ? '+' : '' }}Rp {{ number_format($d['actual_net'], 0, ',', '.') }}
                                <span class="badge ms-1 {{ $d['actual_net'] >= 0 ? 'bg-green-soft' : 'bg-danger-subtle text-danger' }}">
                                    {{ $d['actual_net'] >= 0 ? 'Surplus' : 'Defisit' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('reportBreakdownChart');
    if (canvas && window.Chart) {
        const totalRevenue = @json($report['total_revenue']);
        const expenseCats = @json($report['expense_categories']);

        const labels = ['Total Pemasukan', ...expenseCats.map(c => c.name)];
        const values = [totalRevenue, ...expenseCats.map(c => c.total)];
        const colors = [
            'rgba(21, 115, 71, 0.9)',
            ...expenseCats.map(c => c.is_hpp ? 'rgba(108, 117, 125, 0.85)' : 'rgba(224, 168, 0, 0.8)')
        ];

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Nominal (Rp)',
                    data: values,
                    backgroundColor: colors,
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return window.formatRupiah(ctx.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            callback: function (val) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                            }
                        }
                    }
                }
            }
        });
    }

    // Analisis AI untuk Laporan Periode Ini
    const aiBtn = document.getElementById('runReportAiBtn');
    const aiPanel = document.getElementById('reportAiPanel');
    const closeBtn = document.getElementById('closeReportAiBtn');
    const loading = document.getElementById('reportAiLoading');
    const errorBox = document.getElementById('reportAiError');
    const bodyBox = document.getElementById('reportAiBody');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    function fillList(el, items) {
        el.replaceChildren();
        items.forEach(function (text) {
            const li = document.createElement('li');
            li.textContent = text;
            el.appendChild(li);
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            aiPanel.classList.add('d-none');
        });
    }

    if (aiBtn) {
        aiBtn.addEventListener('click', async function () {
            aiPanel.classList.remove('d-none');
            loading.classList.remove('d-none');
            errorBox.classList.add('d-none');
            bodyBox.classList.add('d-none');
            aiBtn.disabled = true;

            try {
                const response = await fetch(@json(route('ai.analyze')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                    },
                    body: JSON.stringify({
                        type: 'report',
                        period: @json($filters['period'] ?? 'monthly'),
                        from: @json($filters['from'] ?? null),
                        to: @json($filters['to'] ?? null),
                        user_id: @json($filters['user_id'] ?? null),
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menganalisis laporan.');
                }

                document.getElementById('reportAiFocus').textContent = data.fokus || 'Selesai';
                document.getElementById('reportAiSummary').textContent = data.ringkasan || '';
                document.getElementById('reportAiBasis').textContent = data.dasar_strategi || '';
                document.getElementById('reportAiSource').textContent = data.source === 'local'
                    ? 'Sumber: analisis otomatis lokal'
                    : 'Sumber: AI ' + (data.model || data.source || '');
                document.getElementById('reportAiNotice').textContent = data.notice || '';

                const findings = [
                    ...(Array.isArray(data.peringatan) ? data.peringatan : []),
                    ...(Array.isArray(data.temuan) ? data.temuan : []),
                    ...(Array.isArray(data.rekomendasi) ? data.rekomendasi : []),
                ].filter((v, i, a) => typeof v === 'string' && v.trim() && a.indexOf(v) === i).slice(0, 5);

                const strategies = (Array.isArray(data.strategi_bulan_depan) ? data.strategi_bulan_depan : [])
                    .filter((v) => typeof v === 'string' && v.trim()).slice(0, 3);

                fillList(document.getElementById('reportAiFindings'), findings);
                fillList(document.getElementById('reportAiStrategies'), strategies);
                bodyBox.classList.remove('d-none');
            } catch (err) {
                errorBox.textContent = err instanceof Error ? err.message : 'Terjadi kesalahan saat meminta analisis.';
                errorBox.classList.remove('d-none');
            } finally {
                loading.classList.add('d-none');
                aiBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush
