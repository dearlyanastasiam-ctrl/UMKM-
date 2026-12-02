<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Untung Rugi Rinci</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; margin: 22px; }
        h1 { font-size: 15px; margin: 0 0 3px; text-align: center; text-transform: uppercase; color: #0f5132; }
        h2 { font-size: 11px; margin: 14px 0 5px; color: #0f5132; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        .sub { text-align: center; color: #4b5563; margin: 0 0 12px; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th { background: #e8f5ee; color: #0f5132; text-align: left; padding: 4px 5px; font-size: 8.5px; text-transform: uppercase; border-bottom: 1px solid #b7dfc8; }
        td { padding: 3.5px 5px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .cat { background: #f8faf9; font-weight: bold; color: #111827; }
        .total { font-weight: bold; background: #f3f4f6; border-top: 1px solid #9ca3af; }
        .grand { font-weight: bold; font-size: 10.5px; border-top: 2px solid #0f5132; border-bottom: 2px solid #0f5132; }
        .profit { background: #e8f5ee; color: #0f5132; }
        .loss { background: #fee2e2; color: #991b1b; }
        .muted { color: #6b7280; }
        .small { font-size: 8px; }
        .foot { margin-top: 14px; color: #6b7280; font-size: 8px; text-align: right; }
        .break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Laporan Untung Rugi Rinci</h1>
    <p class="sub"><strong>{{ $business }}</strong><br>Periode {{ $report['from'] }} s/d {{ $report['to'] }}</p>

    <table>
        <tr><td>Total Pemasukan (Pendapatan)</td><td class="num">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</td></tr>
        <tr><td>Total Modal Bahan</td><td class="num">Rp {{ number_format($report['total_cogs'], 0, ',', '.') }}</td></tr>
        <tr><td>Untung sebelum biaya usaha</td><td class="num">Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}</td></tr>
        <tr><td>Total Biaya Usaha</td><td class="num">Rp {{ number_format($report['total_opex'], 0, ',', '.') }}</td></tr>
        <tr><td>Total Seluruh Pengeluaran</td><td class="num">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</td></tr>
        <tr class="grand {{ $report['net_profit'] >= 0 ? 'profit' : 'loss' }}">
            <td>{{ $report['net_profit'] >= 0 ? 'KEUNTUNGAN BERSIH (UNTUNG)' : 'KERUGIAN BERSIH (RUGI)' }}</td>
            <td class="num">Rp {{ number_format($report['net_profit'], 0, ',', '.') }}</td>
        </tr>
        <tr><td>Persen untung bersih</td><td class="num">{{ $report['net_margin'] }}%</td></tr>
    </table>

    <h2>Pendapatan per Kategori</h2>
    <table>
        <thead><tr><th>Kategori Pemasukan</th><th class="num">Transaksi</th><th class="num">% Pendapatan</th><th class="num">Total (Rp)</th></tr></thead>
        <tbody>
            @forelse ($report['revenues'] as $x)
                <tr>
                    <td>{{ $x['name'] }}</td>
                    <td class="num">{{ $x['tx_count'] }}</td>
                    <td class="num">{{ $x['pct_revenue'] }}%</td>
                    <td class="num">Rp {{ number_format($x['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center muted">Tidak ada pemasukan.</td></tr>
            @endforelse
            <tr class="total"><td colspan="3">Total Pemasukan</td><td class="num">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</td></tr>
        </tbody>
    </table>

    <h2>1. Ke mana saja uang keluar</h2>
    <p class="small muted">Pengeluaran dikelompokkan per jenis, lengkap dengan jumlah, harga satuan, dan persen dari pemasukan.</p>
    @forelse ($report['expense_categories'] as $cat)
        <table>
            <thead>
                <tr>
                    <th colspan="4">{{ $cat['name'] }} ({{ $cat['is_hpp'] ? 'Modal Bahan' : 'Biaya Usaha' }})</th>
                    <th class="num" colspan="3">Total: Rp {{ number_format($cat['total'], 0, ',', '.') }} ({{ $cat['pct_revenue'] }}% Pendapatan)</th>
                </tr>
                <tr>
                    <th>Item / Bahan</th>
                    <th class="num">Jumlah</th>
                    <th>Satuan</th>
                    <th class="num">Harga / Satuan</th>
                    <th class="num">Subtotal</th>
                    <th class="num">% Kategori</th>
                    <th class="num">% Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cat['items'] as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($item['quantity'], 3, ',', '.'), '0'), ',') }}</td>
                        <td>{{ $item['unit'] }}</td>
                        <td class="num">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                        <td class="num">{{ $item['pct_category'] }}%</td>
                        <td class="num">{{ $item['pct_revenue'] }}%</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="4">Total Kategori {{ $cat['name'] }}</td>
                    <td class="num">Rp {{ number_format($cat['total'], 0, ',', '.') }}</td>
                    <td class="num">100%</td>
                    <td class="num">{{ $cat['pct_revenue'] }}%</td>
                </tr>
            </tbody>
        </table>
    @empty
        <p class="muted">Belum ada pengeluaran pada periode ini.</p>
    @endforelse

    <div class="break"></div>
    <h2>2. Untung tiap produk</h2>
    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th class="num">Terjual</th>
                <th class="num">Rata2/Hari</th>
                <th class="num">Harga/Porsi</th>
                <th class="num">Modal/Porsi</th>
                <th class="num">Untung/Porsi</th>
                <th class="num">Omzet</th>
                <th class="num">Total Modal</th>
                <th class="num">Untung/Rugi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['products'] as $p)
                <tr>
                    <td>{{ $p['name'] }}</td>
                    <td class="num">{{ $p['quantity_sold'] }} {{ $p['unit'] }}</td>
                    <td class="num">{{ $p['avg_daily_qty'] }}</td>
                    <td class="num">Rp {{ number_format($p['price_per_portion'], 0, ',', '.') }}</td>
                    <td class="num">{{ $p['cost_ready'] ? 'Rp '.number_format($p['cost_per_portion'], 0, ',', '.') : 'Belum diisi' }}</td>
                    <td class="num">{{ $p['cost_ready'] ? 'Rp '.number_format($p['profit_per_portion'], 0, ',', '.') : '-' }}</td>
                    <td class="num">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($p['total_cost'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($p['profit'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center muted">Belum ada penjualan produk pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @foreach ($report['products'] as $p)
        <h2>Rincian Harian: {{ $p['name'] }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th class="num">{{ ucfirst($p['unit']) }} Habis</th>
                    <th class="num">Harga/{{ $p['unit'] }}</th>
                    <th class="num">Modal/{{ $p['unit'] }}</th>
                    <th class="num">Omzet</th>
                    <th class="num">Total Modal</th>
                    <th class="num">Untung / Rugi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($p['daily'] as $d)
                    <tr>
                        <td>{{ $d['date'] }}</td>
                        <td class="num">{{ $d['quantity'] }} {{ $p['unit'] }}</td>
                        <td class="num">Rp {{ number_format($d['price_per_portion'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($d['cost_per_portion'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($d['revenue'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($d['total_cost'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($d['profit'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <h2>Jualan dan Kas per Hari</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="num">Total Item</th>
                <th>Rincian Produk</th>
                <th class="num">Pemasukan Kas</th>
                <th class="num">Pengeluaran Kas</th>
                <th class="num">Untung / Rugi Harian</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['daily_totals'] as $d)
                <tr>
                    <td>{{ $d['date'] }}</td>
                    <td class="num">{{ $d['quantity'] }}</td>
                    <td>{{ $d['items_summary'] }}</td>
                    <td class="num">Rp {{ number_format($d['actual_income'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($d['actual_expense'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($d['actual_net'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">Belum ada rekap harian.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="foot">Dicetak pada: {{ $generated }}</p>
</body>
</html>
