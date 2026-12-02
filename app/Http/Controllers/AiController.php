<?php

namespace App\Http\Controllers;

use App\Services\AiAnalysisService;
use App\Services\ProfitLossService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiController extends Controller
{
    public function analyze(Request $request, ProfitLossService $svc, AiAnalysisService $ai)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['dashboard', 'report'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer'],
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'custom'])],
        ]);

        $user = $request->user();
        $uid = $user->isAdmin() ? ($data['user_id'] ?? null) : $user->id;

        if ($data['type'] === 'dashboard') {
            $now = now();
            $monthStart = $now->copy()->startOfMonth();
            $previousStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $previousEnd = $previousStart->copy()->day(min($now->day, $previousStart->daysInMonth));

            $current = $svc->generate(
                $monthStart->toDateString(),
                $now->toDateString(),
                $uid,
            );
            $previousComparable = $svc->generate(
                $previousStart->toDateString(),
                $previousEnd->toDateString(),
                $uid,
            );

            $trend = collect(range(5, 2))->map(function ($i) use ($svc, $uid, $now) {
                $m = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
                $r = $svc->generate($m->toDateString(), $m->copy()->endOfMonth()->toDateString(), $uid);

                return ['label' => $m->format('M Y'), 'income' => $r['total_revenue'], 'expense' => $r['total_expense']];
            })->push([
                'label' => $previousStart->format('M Y').' (s.d. '.$previousEnd->format('d/m').')',
                'income' => $previousComparable['total_revenue'],
                'expense' => $previousComparable['total_expense'],
            ], [
                'label' => $now->format('M Y').' (s.d. '.$now->format('d/m').')',
                'income' => $current['total_revenue'],
                'expense' => $current['total_expense'],
            ])->values()->all();

            $previousRevenue = $previousComparable['total_revenue'];
            $currentRevenue = $current['total_revenue'];

            $context = [
                'type' => 'dashboard',
                'periode' => $now->format('F Y').' sampai '.$now->format('d/m/Y'),
                'business' => $uid ? optional(\App\Models\User::find($uid))->business_name : 'Semua UMKM',
                'report' => $this->ringkas($current),
                'trend' => $trend,
                'perbandingan' => [
                    'pendapatan_ini' => $currentRevenue,
                    'pendapatan_lalu' => $previousRevenue,
                    'persentase_pendapatan' => $previousRevenue > 0
                        ? round(($currentRevenue - $previousRevenue) / $previousRevenue * 100, 1)
                        : null,
                    'periode_ini' => $monthStart->format('d/m').'–'.$now->format('d/m/Y'),
                    'periode_lalu' => $previousStart->format('d/m').'–'.$previousEnd->format('d/m/Y'),
                ],
                'top_expenses' => collect($current['cogs'])->merge($current['opex'])
                    ->sortByDesc('total')->take(5)->values()->all(),
                'produk_terlaris' => collect($current['products'])->take(5)->map(fn ($product) => [
                    'nama' => $product['name'],
                    'terjual' => $product['quantity_sold'],
                    'omzet' => $product['revenue'],
                    'laba' => $product['profit'],
                    'margin_persen' => $product['margin_percent'],
                ])->all(),
                'target' => $uid ? (int) (optional(\App\Models\User::find($uid))->profit_target ?? 0) : 0,
            ];
        } else {
            $now = now();
            $period = $data['period'] ?? 'custom';
            if ($period === 'daily') {
                $from = $to = $now->toDateString();
            } elseif ($period === 'weekly') {
                $from = $now->copy()->startOfWeek()->toDateString();
                $to = $now->copy()->endOfWeek()->toDateString();
            } elseif ($period === 'monthly') {
                $from = $now->copy()->startOfMonth()->toDateString();
                $to = $now->copy()->endOfMonth()->toDateString();
            } else {
                $from = $data['from'] ?? $now->copy()->startOfMonth()->toDateString();
                $to = $data['to'] ?? $now->toDateString();
            }
            $report = $svc->generate($from, $to, $uid);

            $context = [
                'type' => 'report',
                'periode' => $from.' s/d '.$to,
                'business' => $uid ? optional(\App\Models\User::find($uid))->business_name : 'Semua UMKM',
                'report' => $this->ringkas($report),
                'rincian' => [
                    'pendapatan' => collect($report['revenues'])->map(fn ($x) => ['nama' => $x['name'], 'total' => $x['total']])->all(),
                    'hpp' => collect($report['cogs'])->map(fn ($x) => ['nama' => $x['name'], 'total' => $x['total']])->all(),
                    'beban_operasional' => collect($report['opex'])->map(fn ($x) => ['nama' => $x['name'], 'total' => $x['total']])->all(),
                ],
                'top_expenses' => collect($report['cogs'])->merge($report['opex'])
                    ->sortByDesc('total')->take(5)->values()->all(),
                'target' => $uid ? (int) (optional(\App\Models\User::find($uid))->profit_target ?? 0) : 0,
            ];
        }

        return response()->json($ai->analyze($context));
    }

    private function ringkas(array $r): array
    {
        return [
            'total_revenue' => $r['total_revenue'],
            'total_revenue_label' => $this->rp($r['total_revenue']),
            'total_cogs' => $r['total_cogs'],
            'total_cogs_label' => $this->rp($r['total_cogs']),
            'total_opex' => $r['total_opex'],
            'total_opex_label' => $this->rp($r['total_opex']),
            'total_expense' => $r['total_expense'],
            'total_expense_label' => $this->rp($r['total_expense']),
            'gross_profit' => $r['gross_profit'],
            'gross_profit_label' => $this->rp($r['gross_profit']),
            'net_profit' => $r['net_profit'],
            'net_profit_label' => $this->rp($r['net_profit']),
            'net_margin' => $r['net_margin'],
        ];
    }

    private function rp(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
