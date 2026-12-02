<?php

namespace App\Http\Controllers;

use App\Exports\LabaRugiExport;
use App\Models\User;
use App\Services\ProfitLossService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    private const PERIODS = ['daily', 'weekly', 'monthly', 'custom'];

    private function resolve(Request $request): array
    {
        $request->validate([
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $period = $request->input('period', 'monthly');
        $now = now();

        switch ($period) {
            case 'daily':
                $from = $to = $now->toDateString();
                break;
            case 'weekly':
                $from = $now->copy()->startOfWeek()->toDateString();
                $to = $now->copy()->endOfWeek()->toDateString();
                break;
            case 'monthly':
                $from = $now->copy()->startOfMonth()->toDateString();
                $to = $now->copy()->endOfMonth()->toDateString();
                break;
            default:
                $period = 'custom';
                $from = $request->input('from', $now->copy()->startOfMonth()->toDateString());
                $to = $request->input('to', $now->toDateString());
        }

        $userId = $request->user()->isAdmin() ? ($request->integer('user_id') ?: null) : $request->user()->id;
        $selectedUser = $userId ? User::find($userId) : null;
        $business = $selectedUser ? ($selectedUser->business_name ?: $selectedUser->name) : 'Semua UMKM';
        $search = trim((string) $request->input('q', ''));

        return [$from, $to, $userId, $period, $business, $search];
    }

    public function profitLoss(Request $request, ProfitLossService $svc)
    {
        [$from, $to, $userId, $period, $business, $search] = $this->resolve($request);
        $report = $svc->generate($from, $to, $userId, $search);
        $user = $request->user();
        $target = $user->isAdmin() ? 0 : (int) $user->profit_target;
        $targetProgress = 0;

        if (! $user->isAdmin() && $target > 0) {
            $now = now();
            $currentMonth = $svc->generate(
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
                $user->id
            );
            $targetProgress = min(100, max(0, round(($currentMonth['net_profit'] / $target) * 100)));
        }

        return view('reports.profit_loss', [
            'report' => $report,
            'target' => $target,
            'targetProgress' => $targetProgress,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'user_id' => $userId,
                'period' => $period,
                'q' => $search,
            ],
            'owners' => $request->user()->isAdmin() ? User::where('role', 'owner')->orderBy('name')->get(['id', 'name', 'business_name']) : collect(),
            'business' => $business,
        ]);
    }

    public function export(Request $request, ProfitLossService $svc)
    {
        [$from, $to, $userId, , , $search] = $this->resolve($request);
        $r = $svc->generate($from, $to, $userId, $search);

        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['LAPORAN LABA RUGI RINCI', "{$r['from']} s/d {$r['to']}"]);

            fputcsv($out, []);
            fputcsv($out, ['PENDAPATAN PER KATEGORI']);
            fputcsv($out, ['Kategori', 'Jumlah Transaksi', 'Total (Rp)', '% Pendapatan']);
            foreach ($r['revenues'] as $x) {
                fputcsv($out, [$x['name'], $x['tx_count'], $x['total'], $x['pct_revenue'].'%']);
            }
            fputcsv($out, ['Total Pendapatan', '', $r['total_revenue'], '100%']);

            foreach ([
                'HARGA POKOK PENJUALAN (HPP)' => $r['cogs'],
                'BEBAN OPERASIONAL' => $r['opex'],
            ] as $section => $categories) {
                fputcsv($out, []);
                fputcsv($out, [$section]);
                fputcsv($out, ['Kategori', 'Item / Bahan', 'Jumlah', 'Satuan', 'Harga Satuan (Rp)', 'Subtotal (Rp)', '% Kategori', '% Pendapatan']);

                foreach ($categories as $cat) {
                    fputcsv($out, [$cat['name'], '(Total Kategori)', '', '', '', $cat['total'], '100%', $cat['pct_revenue'].'%']);
                    foreach ($cat['items'] as $item) {
                        fputcsv($out, [
                            '',
                            $item['name'],
                            $item['quantity'],
                            $item['unit'],
                            $item['unit_price'],
                            $item['subtotal'],
                            $item['pct_category'].'%',
                            $item['pct_revenue'].'%',
                        ]);
                    }
                }

                fputcsv($out, ['Total '.$section, '', '', '', '', $section === 'HARGA POKOK PENJUALAN (HPP)' ? $r['total_cogs'] : $r['total_opex']]);
            }

            fputcsv($out, []);
            fputcsv($out, ['LABA KOTOR', $r['gross_profit']]);
            fputcsv($out, ['TOTAL PENGELUARAN', $r['total_expense']]);
            fputcsv($out, [$r['net_profit'] >= 0 ? 'LABA BERSIH (UNTUNG)' : 'RUGI BERSIH (RUGI)', $r['net_profit']]);
            fputcsv($out, ['Margin Laba Bersih (%)', $r['net_margin']]);

            fputcsv($out, []);
            fputcsv($out, ['ANALISIS UNTUNG / RUGI PER PRODUK & PORSI']);
            fputcsv($out, ['Produk', 'Satuan', 'Terjual', 'Rata-rata/Hari', 'Harga/Porsi', 'Modal/Porsi', 'Untung/Rugi per Porsi', 'Omzet', 'Total Modal', 'Total Untung/Rugi', 'Margin (%)']);
            foreach ($r['products'] as $p) {
                fputcsv($out, [
                    $p['name'], $p['unit'], $p['quantity_sold'], $p['avg_daily_qty'],
                    $p['price_per_portion'], $p['cost_per_portion'], $p['profit_per_portion'],
                    $p['revenue'], $p['total_cost'], $p['profit'], $p['margin_percent'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['REKAP PENJUALAN & KAS HARIAN']);
            fputcsv($out, ['Tanggal', 'Total Porsi Habis', 'Rincian Produk', 'Omzet Produk', 'Total Modal Produk', 'Untung/Rugi Produk', 'Pemasukan Kas', 'Pengeluaran Kas', 'Untung/Rugi Bersih Harian']);
            foreach ($r['daily_totals'] as $d) {
                fputcsv($out, [
                    $d['date'], $d['quantity'], $d['items_summary'], $d['revenue'],
                    $d['total_cost'], $d['profit'], $d['actual_income'], $d['actual_expense'], $d['actual_net'],
                ]);
            }

            fclose($out);
        }, "laba-rugi_{$from}_{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportExcel(Request $request, ProfitLossService $svc)
    {
        [$from, $to, $userId, , $business, $search] = $this->resolve($request);
        $r = $svc->generate($from, $to, $userId, $search);

        $content = Excel::raw(new LabaRugiExport($r, $business), \Maatwebsite\Excel\Excel::XLSX);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"laba-rugi_{$from}_{$to}.xlsx\"",
        ]);
    }

    public function exportPdf(Request $request, ProfitLossService $svc)
    {
        [$from, $to, $userId, , $business, $search] = $this->resolve($request);
        $r = $svc->generate($from, $to, $userId, $search);

        return Pdf::loadView('reports.pdf', [
            'report' => $r,
            'business' => $business,
            'generated' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait')->download("laba-rugi_{$from}_{$to}.pdf");
    }
}
