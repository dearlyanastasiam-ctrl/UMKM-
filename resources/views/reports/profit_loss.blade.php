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
        <i class="bi bi-file-earmark-pdf me-1"></i> Ekspor PDF
    </a>
    <a href="{{ route('reports.export-excel', $exportParams) }}" class="btn btn-umkm btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
    </a>
    <a href="{{ route('reports.export', $exportParams) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-filetype-csv me-1"></i> CSV
    </a>
    <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i> Cetak
    </button>
@endsection

@section('content')
<!-- Filter Periode & Pencarian -->
<div class="umkm-card p-3 p-md-4 mb-4 no-print">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="small fw-semibold text-muted text-uppercase me-1">Periode Otomatis:</span>
        @foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'custom' => 'Tanggal Kustom'] as $key => $label)
            <a href="{{ route('reports.profit-loss', array_filter(['period' => $key, 'user_id' => $filters['user_id'] ?? null, 'q' => $filters['q'] ?? null])) }}"
               class="btn btn-sm {{ ($filters['period'] ?? 'monthly') === $key ? 'btn-umkm' : 'btn-outline-secondary' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('reports.profit-loss') }}" class="row g-2 align-items-end">
        <input type="hidden" name="period" value="custom">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Cari Item / Kategori / Produk</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Contoh: cabai, bawang, mie ayam, gas">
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
            <a href="{{ route('reports.profit-loss', ['period' => $filters['period'], 'from' => $filters['from'], 'to' => $filters['to'], 'user_id' => $filters['user_id']]) }}" class="ms-2 text-success">Hapus pencarian</a>
        </div>
    @endif
</div>

<!-- Ringkasan Utama Laba Rugi -->
<div class="umkm-card p-4 mb-4">
    <div class="text-center border-bottom pb-3 mb-4">
        <h2 class="h4 fw-bold text-uppercase mb-1">Laporan Untung Rugi Rinci</h2>
        <div class="fw-semibold text-success">{{ $business }}</div>
        <div class="small text-muted">
            Periode {{ \Carbon\Carbon::parse($report['from'])->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($report['to'])->format('d M Y') }}
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-green-soft border-green-soft h-100">
                <div class="small text-muted">Total Pemasukan</div>
                <div class="h5 fw-bold text-success mb-0 mt-1">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-light h-100">
                <div class="small text-muted">Total Pengeluaran</div>
                <div class="h5 fw-bold text-dark mb-0 mt-1">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</div>
                <small class="text-muted">Modal bahan: Rp {{ number_format($report['total_cogs'], 0, ',', '.') }} · Biaya usaha: Rp {{ number_format($report['total_opex'], 0, ',', '.') }}</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 bg-white h-100">
                <div class="small text-muted">Untung sebelum biaya usaha (Pemasukan − modal bahan)</div>
                <div class="h5 fw-bold mb-0 mt-1 {{ $report['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded-3 p-3 h-100 {{ $report['net_profit'] >= 0 ? 'bg-green-soft border-green-soft' : 'bg-danger-subtle border-danger-subtle' }}">
                <div class="small text-muted">
                    {{ $report['net_profit'] >= 0 ? 'KEUNTUNGAN BERSIH (UNTUNG)' : 'KERUGIAN BERSIH (RUGI)' }}
                </div>
                <div class="h5 fw-bold mb-0 mt-1 {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                </div>
                <small class="{{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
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
                                <td class="text-end text-muted">{{ $rev['pct_revenue'] }}%</td>
                                <td class="text-end text-success fw-semibold">Rp {{ number_format($rev['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada pemasukan pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold bg-green-soft">
                            <td colspan="2">Total Pemasukan</td>
                            <td class="text-end">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</td>
                        </tr>

                        <tr class="table-light fw-bold"><td colspan="3">B. MODAL BAHAN</td></tr>
                        @forelse ($report['cogs'] as $cat)
                            <tr>
                                <td class="ps-4">{{ $cat['name'] }} <small class="text-muted">({{ count($cat['items']) }} item)</small></td>
                                <td class="text-end text-muted">{{ $cat['pct_revenue'] }}%</td>
                                <td class="text-end text-danger">(Rp {{ number_format($cat['total'], 0, ',', '.') }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada modal bahan pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold">
                            <td colspan="2">Total Modal Bahan</td>
                            <td class="text-end text-danger">(Rp {{ number_format($report['total_cogs'], 0, ',', '.') }})</td>
                        </tr>

                        <tr class="fw-bold bg-light">
                            <td colspan="2">Untung sebelum biaya usaha (Pemasukan − modal bahan)</td>
                            <td class="text-end {{ $report['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}
                            </td>
                        </tr>

                        <tr class="table-light fw-bold"><td colspan="3">C. BIAYA USAHA (gaji, sewa, listrik, gas, dll.)</td></tr>
                        @forelse ($report['opex'] as $cat)
                            <tr>
                                <td class="ps-4">{{ $cat['name'] }} <small class="text-muted">({{ count($cat['items']) }} item)</small></td>
                                <td class="text-end text-muted">{{ $cat['pct_revenue'] }}%</td>
                                <td class="text-end text-danger">(Rp {{ number_format($cat['total'], 0, ',', '.') }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-2">Belum ada biaya usaha pada periode ini.</td></tr>
                        @endforelse
                        <tr class="fw-bold">
                            <td colspan="2">Total Biaya Usaha</td>
                            <td class="text-end text-danger">(Rp {{ number_format($report['total_opex'], 0, ',', '.') }})</td>
                        </tr>

                        <tr class="fw-bold fs-6 {{ $report['net_profit'] >= 0 ? 'bg-green-soft' : 'table-danger' }}">
                            <td colspan="2">{{ $report['net_profit'] >= 0 ? 'KEUNTUNGAN BERSIH (UNTUNG)' : 'KERUGIAN BERSIH (RUGI)' }}</td>
                            <td class="text-end {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-5 no-print">
            <div class="border rounded-3 p-3 bg-light">
                <div class="small fw-bold mb-2">Grafik Ringkasan Pemasukan vs Kategori Pengeluaran</div>
                <div style="height: 280px;">
                    <canvas id="reportBreakdownChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

@if (!auth()->user()->isAdmin())
    <div class="umkm-card p-4 mb-4">
        <h3 class="h6 fw-bold mb-2">Target Untung Bulanan</h3>
        @if ($target)
            <div class="progress mb-2" style="height: 10px;">
                <div class="progress-bar bg-success" style="width: {{ $targetProgress }}%;"></div>
            </div>
            <p class="small text-muted mb-3">
                Capaian bulan ini <strong>{{ $targetProgress }}%</strong> dari target Rp {{ number_format($target, 0, ',', '.') }}
            </p>
        @endif
        <form method="POST" action="{{ route('dashboard.target') }}" class="d-flex gap-2">
            @csrf
            @method('PATCH')
            <input type="number" name="profit_target" min="0" value="{{ $target }}" class="form-control form-control-sm" placeholder="Masukkan target untung (Rp)">
            <button type="submit" class="btn btn-umkm btn-sm px-3">Simpan</button>
        </form>
    </div>
@endif

<!-- Rincian Pengeluaran Satu Per Satu Per Kategori -->
<div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="h5 fw-bold mb-1">1. Ke mana saja uang keluar</h3>
            <p class="small text-muted mb-0">Pengeluaran dikelompokkan per jenis, lengkap dengan jumlah, harga satuan, dan persen dari pemasukan.</p>
        </div>
        <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-outline-success btn-sm no-print">
            <i class="bi bi-plus-circle me-1"></i> Tambah Pengeluaran Rinci
        </a>
    </div>

    @forelse ($report['expense_categories'] as $cat)
        <div class="umkm-card overflow-hidden mb-3">
            <div class="p-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $cat['is_hpp'] ? 'bg-green-soft' : 'bg-light' }}">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-dark fs-6">{{ $cat['name'] }}</span>
                    <span class="badge {{ $cat['is_hpp'] ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                        {{ $cat['is_hpp'] ? 'Modal Bahan' : 'Biaya Usaha' }}
                    </span>
                    <small class="text-muted">({{ $cat['tx_count'] }} transaksi)</small>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-danger">Total: Rp {{ number_format($cat['total'], 0, ',', '.') }}</div>
                    <small class="text-muted">{{ $cat['pct_revenue'] }}% dari Pemasukan · {{ $cat['pct_expense'] }}% dari Total Pengeluaran</small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Nama Item / Bahan</th>
                            <th class="text-end">Jumlah</th>
                            <th>Satuan</th>
                            <th class="text-end">Harga / Satuan (Rp)</th>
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
                                <td class="text-end">{{ rtrim(rtrim(number_format($item['quantity'], 3, ',', '.'), '0'), ',') }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $item['unit'] }}</span></td>
                                <td class="text-end">Rp {{ number_format($item['unit_price'], 0, ',', '.') }} / {{ $item['unit'] }}</td>
                                <td class="text-end fw-bold text-danger">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                <td class="text-end text-muted">{{ $item['pct_category'] }}%</td>
                                <td class="text-end pe-4 text-muted">{{ $item['pct_revenue'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="5" class="ps-4">Total Kategori {{ $cat['name'] }}</td>
                            <td class="text-end text-danger">Rp {{ number_format($cat['total'], 0, ',', '.') }}</td>
                            <td class="text-end">100%</td>
                            <td class="text-end pe-4">{{ $cat['pct_revenue'] }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @empty
        <div class="umkm-card p-4 text-center text-muted small">
            Belum ada data pengeluaran pada periode atau kata kunci pencarian ini.
        </div>
    @endforelse
</div>

<!-- Analisis Untung/Rugi Per Produk & Per Porsi (Harian) -->
<div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="h5 fw-bold mb-1">2. Untung tiap produk</h3>
            <p class="small text-muted mb-0">Menampilkan jumlah porsi yang habis terjual per hari, harga jual per porsi, modal per porsi, serta untung atau ruginya secara terpisah per produk.</p>
        </div>
        <a href="{{ route('products.index') }}" class="btn btn-outline-success btn-sm no-print">
            <i class="bi bi-box-seam me-1"></i> Kelola Harga &amp; Modal Produk
        </a>
    </div>

    @if (empty($report['products']))
        <div class="umkm-card p-4 text-center text-muted small">
            Belum ada data penjualan produk pada periode ini. Catat penjualan di menu Catat Jualan agar rincian per porsi tampil.
        </div>
    @else
        @foreach ($report['products'] as $p)
            <div class="umkm-card overflow-hidden mb-3">
                <div class="p-3 px-4 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h4 class="h6 fw-bold mb-1">{{ $p['name'] }}</h4>
                        <div class="small text-muted">
                            Total Habis: <strong class="text-dark">{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</strong>
                            · Rata-rata: <strong>{{ $p['avg_daily_qty'] }} {{ $p['unit'] }}/hari</strong>
                            · Margin: <strong>{{ $p['margin_percent'] }}%</strong>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 text-end">
                        <div class="px-3 py-1 bg-white border rounded-3">
                            <div class="text-muted" style="font-size: 0.72rem;">Harga Jual / {{ $p['unit'] }}</div>
                            <div class="fw-bold text-dark">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</div>
                        </div>
                        <div class="px-3 py-1 bg-white border rounded-3">
                            <div class="text-muted" style="font-size: 0.72rem;">Modal / {{ $p['unit'] }}</div>
                            <div class="fw-bold {{ $p['cost_ready'] ? 'text-secondary' : 'text-warning' }}">
                                {{ $p['cost_ready'] ? 'Rp ' . number_format($p['cost_per_portion'], 0, ',', '.') : 'Belum diisi' }}
                            </div>
                        </div>
                        <div class="px-3 py-1 border rounded-3 {{ $p['profit_per_portion'] >= 0 ? 'bg-green-soft border-green-soft' : 'bg-danger-subtle' }}">
                            <div class="text-muted" style="font-size: 0.72rem;">Untung / Rugi per {{ $p['unit'] }}</div>
                            <div class="fw-bold {{ $p['profit_per_portion'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $p['cost_ready'] ? ($p['profit_per_portion'] >= 0 ? '+' : '') . 'Rp ' . number_format($p['profit_per_portion'], 0, ',', '.') : '–' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rincian Harian Produk Ini -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Tanggal</th>
                                <th class="text-end">{{ ucfirst($p['unit']) }} Habis / Terjual</th>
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
                                    <td class="text-end fw-semibold">{{ number_format($d['quantity'], 0, ',', '.') }} {{ $p['unit'] }}</td>
                                    <td class="text-end">Rp {{ number_format($d['price_per_portion'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($d['cost_per_portion'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($d['revenue'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($d['total_cost'], 0, ',', '.') }}</td>
                                    <td class="text-end pe-4 fw-bold {{ $d['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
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
                                <td class="text-end">{{ number_format($p['quantity_sold'], 0, ',', '.') }} {{ $p['unit'] }}</td>
                                <td class="text-end">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($p['cost_per_portion'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($p['total_cost'], 0, ',', '.') }}</td>
                                <td class="text-end pe-4 {{ $p['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $p['profit'] >= 0 ? '+' : '' }}Rp {{ number_format($p['profit'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
</div>

<!-- Rekap Harian Keseluruhan -->
@if (!empty($report['daily_totals']))
    <div class="umkm-card overflow-hidden">
        <div class="p-3 px-4 border-bottom bg-light">
            <h3 class="h6 fw-bold mb-0">3. Jualan dan uang kas per hari</h3>
            <small class="text-muted">Perbandingan omzet produk, total pemasukan kas, total pengeluaran kas, dan laba/rugi bersih setiap hari</small>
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
                        <th class="text-end pe-4">Untung / Rugi Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['daily_totals'] as $d)
                        <tr>
                            <td class="ps-4 text-muted text-nowrap">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</td>
                            <td class="text-end fw-semibold text-nowrap">{{ number_format($d['quantity'], 0, ',', '.') }} item</td>
                            <td class="text-muted">{{ $d['items_summary'] }}</td>
                            <td class="text-end text-success fw-semibold text-nowrap">Rp {{ number_format($d['actual_income'], 0, ',', '.') }}</td>
                            <td class="text-end text-danger text-nowrap">Rp {{ number_format($d['actual_expense'], 0, ',', '.') }}</td>
                            <td class="text-end pe-4 fw-bold text-nowrap {{ $d['actual_net'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $d['actual_net'] >= 0 ? '+' : '' }}Rp {{ number_format($d['actual_net'], 0, ',', '.') }}
                                <span class="badge ms-1 {{ $d['actual_net'] >= 0 ? 'bg-green-soft' : 'bg-danger-subtle text-danger' }}">
                                    {{ $d['actual_net'] >= 0 ? 'Untung' : 'Rugi' }}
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
    if (!canvas || !window.Chart) return;

    const totalRevenue = @json($report['total_revenue']);
    const expenseCats = @json($report['expense_categories']);

    const labels = ['Total Pemasukan', ...expenseCats.map(c => c.name)];
    const values = [totalRevenue, ...expenseCats.map(c => c.total)];
    const colors = [
        'rgba(25, 135, 84, 0.9)',
        ...expenseCats.map(c => c.is_hpp ? 'rgba(108, 117, 125, 0.85)' : 'rgba(173, 181, 189, 0.85)')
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
});
</script>
@endpush
