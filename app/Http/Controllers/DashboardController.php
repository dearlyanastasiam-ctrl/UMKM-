<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\ProfitLossService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ProfitLossService $svc)
    {
        $user = $request->user();
        $uid = $user->isAdmin() ? null : $user->id;

        $now = now();
        $todayDate = $now->toDateString();

        $current = $svc->generate(
            $now->copy()->startOfMonth()->toDateString(),
            $now->copy()->endOfMonth()->toDateString(),
            $uid
        );
        $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $previous = $svc->generate(
            $prevStart->toDateString(),
            $prevStart->copy()->endOfMonth()->toDateString(),
            $uid
        );
        $todayReport = $svc->generate($todayDate, $todayDate, $uid);

        $trend = collect(range(5, 0))->map(function ($i) use ($svc, $uid, $now) {
            $m = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $r = $svc->generate($m->toDateString(), $m->copy()->endOfMonth()->toDateString(), $uid);

            return [
                'label' => $m->translatedFormat('M Y'),
                'income' => $r['total_revenue'],
                'expense' => $r['total_expense'],
                'profit' => $r['net_profit'],
            ];
        })->values();

        $recent = Transaction::visibleTo($user)
            ->with(['category', 'user', 'expenseItems'])
            ->latest('date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'sale_id' => $t->sale_id,
                'date' => $t->date->format('Y-m-d'),
                'amount' => $t->amount,
                'description' => $t->description,
                'type' => $t->category->type,
                'category' => $t->category->name,
                'is_hpp' => (bool) $t->category->is_hpp,
                'owner' => $t->user->business_name ?: $t->user->name,
                'items_summary' => $t->expenseItems->take(3)->map(
                    fn ($ei) => $ei->name.' ('.rtrim(rtrim(number_format($ei->quantity, 3, ',', '.'), '0'), ',').' '.$ei->unit.')'
                )->implode(', '),
                'items_count' => $t->expenseItems->count(),
            ]);

        $target = $user->isAdmin() ? 0 : (int) $user->profit_target;
        $targetProgress = $target > 0
            ? min(100, max(0, (int) round(($current['net_profit'] / $target) * 100)))
            : 0;

        // Saldo kas sederhana (akumulasi semua transaksi tercatat)
        $cashBalance = (int) Transaction::visibleTo($user)
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE -transactions.amount END), 0) as balance")
            ->value('balance');

        return view('dashboard', [
            'month' => $now->translatedFormat('F Y'),
            'prevMonth' => $prevStart->translatedFormat('F Y'),
            'todayLabel' => $now->translatedFormat('d M Y'),
            'current' => $current,
            'previous' => $previous,
            'todaySummary' => [
                'revenue' => $todayReport['total_revenue'],
                'expense' => $todayReport['total_expense'],
                'net' => $todayReport['net_profit'],
                'qty_sold' => (int) collect($todayReport['products'])->sum('quantity_sold'),
            ],
            'trend' => $trend,
            'recent' => $recent,
            'target' => $target,
            'targetProgress' => $targetProgress,
            'cashBalance' => $cashBalance,
        ]);
    }

    public function updateTarget(Request $request)
    {
        $data = $request->validate(['profit_target' => ['nullable', 'integer', 'min:0', 'max:100000000000']]);
        $request->user()->update($data);

        return back()->with('success', 'Target laba bulanan berhasil diperbarui.');
    }
}
