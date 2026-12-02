<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LabaRugiExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    public function __construct(private array $report, private string $business)
    {
    }

    public function array(): array
    {
        $r = $this->report;
        $rows = [
            ['LAPORAN LABA RUGI RINCI'],
            [$this->business],
            ["Periode: {$r['from']} s/d {$r['to']}"],
            [],
            ['PENDAPATAN PER KATEGORI'],
            ['Kategori', 'Jumlah Transaksi', 'Total (Rp)', '% Pendapatan'],
        ];

        foreach ($r['revenues'] as $x) {
            $rows[] = [$x['name'], $x['tx_count'], $x['total'], $x['pct_revenue'].'%'];
        }
        $rows[] = ['Total Pendapatan', '', $r['total_revenue'], '100%'];

        foreach ([
            'HARGA POKOK PENJUALAN (HPP)' => $r['cogs'],
            'BEBAN OPERASIONAL' => $r['opex'],
        ] as $section => $categories) {
            $rows[] = [];
            $rows[] = [$section];
            $rows[] = ['Kategori', 'Item / Bahan', 'Jumlah', 'Satuan', 'Harga Satuan (Rp)', 'Subtotal (Rp)', '% Kategori', '% Pendapatan'];

            foreach ($categories as $cat) {
                $rows[] = [$cat['name'], '(Subtotal Kategori)', '', '', '', $cat['total'], '100%', $cat['pct_revenue'].'%'];
                foreach ($cat['items'] as $item) {
                    $rows[] = [
                        '',
                        $item['name'],
                        $item['quantity'],
                        $item['unit'],
                        $item['unit_price'],
                        $item['subtotal'],
                        $item['pct_category'].'%',
                        $item['pct_revenue'].'%',
                    ];
                }
            }

            $rows[] = ['Total '.$section, '', '', '', '', $section === 'HARGA POKOK PENJUALAN (HPP)' ? $r['total_cogs'] : $r['total_opex']];
        }

        $rows[] = [];
        $rows[] = ['LABA KOTOR', $r['gross_profit']];
        $rows[] = ['TOTAL PENGELUARAN', $r['total_expense']];
        $rows[] = [$r['net_profit'] >= 0 ? 'LABA BERSIH (UNTUNG)' : 'RUGI BERSIH (RUGI)', $r['net_profit']];
        $rows[] = ['Margin Laba Bersih (%)', $r['net_margin']];

        $rows[] = [];
        $rows[] = ['ANALISIS UNTUNG / RUGI PER PRODUK & PORSI'];
        $rows[] = ['Produk', 'Satuan', 'Terjual', 'Rata-rata/Hari', 'Harga/Porsi', 'Modal/Porsi', 'Untung/Rugi per Porsi', 'Omzet', 'Total Modal', 'Total Untung/Rugi', 'Margin (%)'];
        foreach ($r['products'] as $p) {
            $rows[] = [
                $p['name'], $p['unit'], $p['quantity_sold'], $p['avg_daily_qty'],
                $p['price_per_portion'], $p['cost_per_portion'], $p['profit_per_portion'],
                $p['revenue'], $p['total_cost'], $p['profit'], $p['margin_percent'],
            ];
        }

        $rows[] = [];
        $rows[] = ['REKAP PENJUALAN & KAS HARIAN'];
        $rows[] = ['Tanggal', 'Porsi Habis', 'Rincian Produk', 'Omzet Produk', 'Modal Produk', 'Untung/Rugi Produk', 'Pemasukan Kas', 'Pengeluaran Kas', 'Untung/Rugi Harian'];
        foreach ($r['daily_totals'] as $d) {
            $rows[] = [
                $d['date'], $d['quantity'], $d['items_summary'], $d['revenue'],
                $d['total_cost'], $d['profit'], $d['actual_income'], $d['actual_expense'], $d['actual_net'],
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 30,
            'C' => 14,
            'D' => 14,
            'E' => 18,
            'F' => 18,
            'G' => 18,
            'H' => 18,
            'I' => 18,
            'J' => 18,
            'K' => 14,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            5 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Laba Rugi Rinci';
    }
}
