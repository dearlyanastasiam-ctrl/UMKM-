<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghasilkan laporan laba-rugi rinci dari transaksi dan penjualan produk.
 *
 * Pendapatan            = Σ transaksi kategori income
 * HPP                   = Σ transaksi kategori expense dengan is_hpp = true
 * Laba Kotor            = Pendapatan − HPP
 * Beban Operasional     = Σ transaksi kategori expense dengan is_hpp = false
 * Laba / Rugi Bersih    = Pendapatan − (HPP + Beban Operasional)
 *
 * Setiap kategori pengeluaran dipisah satu per satu dan dilengkapi rincian item
 * (nama bahan/pos, jumlah, satuan, harga per satuan, subtotal, % kategori, % pendapatan).
 * Analisis per produk/porsi menghitung jumlah porsi habis per hari, modal per porsi,
 * dan untung/rugi per porsi secara langsung dari master produk (tanpa fitur resep).
 */
class ProfitLossService
{
    public function generate(string $from, string $to, ?int $userId = null, ?string $search = null): array
    {
        $searchTerm = $search !== null ? trim($search) : '';

        $categories = DB::table('transactions as t')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->when($userId, fn ($q) => $q->where('t.user_id', $userId))
            ->whereBetween('t.date', [$from, $to])
            ->groupBy('c.id', 'c.name', 'c.type', 'c.is_hpp')
            ->select(
                'c.id',
                'c.name',
                'c.type',
                'c.is_hpp',
                DB::raw('COUNT(t.id) as tx_count'),
                DB::raw('SUM(t.amount) as total')
            )
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => $r->name,
                'type' => $r->type,
                'is_hpp' => (bool) $r->is_hpp,
                'tx_count' => (int) $r->tx_count,
                'total' => (int) $r->total,
            ]);

        $revenues = $categories->where('type', 'income')->values();
        $totalRevenue = (int) $revenues->sum('total');

        $detailByCategory = $this->expenseDetails($from, $to, $userId);

        $rawExpenses = $categories->where('type', 'expense')->values();
        $totalExpenseAll = (int) $rawExpenses->sum('total');

        $expenseCategories = $rawExpenses
            ->map(function (array $category) use ($detailByCategory, $totalRevenue, $totalExpenseAll) {
                $detailed = $detailByCategory->get($category['id'], collect());
                $items = $this->aggregateItems($detailed, $category['total'], $totalRevenue);

                return array_merge($category, [
                    'items' => $items,
                    'has_detail' => $detailed->isNotEmpty(),
                    'detail_total' => (int) collect($items)->where('has_detail', true)->sum('subtotal'),
                    'pct_revenue' => $totalRevenue > 0 ? round($category['total'] / $totalRevenue * 100, 1) : 0,
                    'pct_expense' => $totalExpenseAll > 0 ? round($category['total'] / $totalExpenseAll * 100, 1) : 0,
                ]);
            })
            ->values();

        $revenues = $revenues->map(function (array $rev) use ($totalRevenue) {
            $rev['pct_revenue'] = $totalRevenue > 0 ? round($rev['total'] / $totalRevenue * 100, 1) : 0;

            return $rev;
        })->values();

        $cogs = $expenseCategories->where('is_hpp', true)->values();
        $opex = $expenseCategories->where('is_hpp', false)->values();

        $totalCogs = (int) $cogs->sum('total');
        $totalOpex = (int) $opex->sum('total');
        $grossProfit = $totalRevenue - $totalCogs;
        $netProfit = $totalRevenue - ($totalCogs + $totalOpex);

        [$products, $dailyTotals] = $this->productAnalysis($from, $to, $userId);

        if ($searchTerm !== '') {
            $needle = mb_strtolower($searchTerm);
            $revenues = $revenues->filter(fn ($x) => str_contains(mb_strtolower($x['name']), $needle))->values();
            $cogs = $this->filterExpenseCategories($cogs, $needle);
            $opex = $this->filterExpenseCategories($opex, $needle);
            $expenseCategories = $this->filterExpenseCategories($expenseCategories, $needle);
            $products = collect($products)
                ->filter(fn ($p) => str_contains(mb_strtolower($p['name']), $needle))
                ->values()
                ->all();
        }

        return [
            'from' => $from,
            'to' => $to,
            'search' => $searchTerm,
            'revenues' => $revenues->all(),
            'cogs' => $cogs->all(),
            'opex' => $opex->all(),
            'expense_categories' => $expenseCategories->all(),
            'total_revenue' => $totalRevenue,
            'total_cogs' => $totalCogs,
            'gross_profit' => $grossProfit,
            'total_opex' => $totalOpex,
            'total_expense' => $totalCogs + $totalOpex,
            'net_profit' => $netProfit,
            'is_profit' => $netProfit >= 0,
            'net_margin' => $totalRevenue > 0 ? round($netProfit / $totalRevenue * 100, 1) : 0,
            'products' => $products,
            'daily_totals' => $dailyTotals,
            'has_detailed_expenses' => $expenseCategories->contains('has_detail', true),
            'has_product_costs' => collect($products)->contains('cost_ready', true),
        ];
    }

    private function filterExpenseCategories(Collection $categories, string $needle): Collection
    {
        return $categories->map(function (array $cat) use ($needle) {
            if (str_contains(mb_strtolower($cat['name']), $needle)) {
                return $cat;
            }

            $matchedItems = collect($cat['items'])
                ->filter(fn ($item) => str_contains(mb_strtolower($item['name']), $needle))
                ->values()
                ->all();

            if (empty($matchedItems)) {
                return null;
            }

            $cat['items'] = $matchedItems;

            return $cat;
        })->filter()->values();
    }

    /** Ambil semua rincian item pengeluaran pada periode, dikelompokkan per kategori. */
    private function expenseDetails(string $from, string $to, ?int $userId): Collection
    {
        return DB::table('expense_items as ei')
            ->join('transactions as t', 't.id', '=', 'ei.transaction_id')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->when($userId, fn ($q) => $q->where('t.user_id', $userId))
            ->where('c.type', 'expense')
            ->whereBetween('t.date', [$from, $to])
            ->select([
                'c.id as category_id',
                'ei.name',
                'ei.unit',
                'ei.quantity',
                'ei.unit_price',
                'ei.subtotal',
            ])
            ->get()
            ->groupBy('category_id');
    }

    /**
     * Gabungkan item dengan nama + satuan yang sama. Contoh: cabai merah 2 kg + 3 kg
     * menjadi 5 kg dengan harga rata-rata per kg serta persentase terhadap kategori & pendapatan.
     */
    private function aggregateItems(Collection $rows, int $categoryTotal, int $totalRevenue): array
    {
        if ($rows->isEmpty()) {
            return [[
                'name' => 'Pengeluaran tanpa rincian item',
                'unit' => '-',
                'quantity' => 1,
                'unit_price' => $categoryTotal,
                'subtotal' => $categoryTotal,
                'purchase_count' => 1,
                'pct_category' => 100.0,
                'pct_revenue' => $totalRevenue > 0 ? round($categoryTotal / $totalRevenue * 100, 1) : 0,
                'has_detail' => false,
            ]];
        }

        $items = $rows
            ->groupBy(fn ($row) => mb_strtolower(trim($row->name)).'|'.$row->unit)
            ->map(function (Collection $group) use ($categoryTotal, $totalRevenue) {
                $quantity = round((float) $group->sum('quantity'), 3);
                $subtotal = (int) $group->sum('subtotal');

                return [
                    'name' => $group->first()->name,
                    'unit' => $group->first()->unit ?: 'pcs',
                    'quantity' => $quantity,
                    'unit_price' => $quantity > 0 ? (int) round($subtotal / $quantity) : $subtotal,
                    'subtotal' => $subtotal,
                    'purchase_count' => $group->count(),
                    'pct_category' => $categoryTotal > 0 ? round($subtotal / $categoryTotal * 100, 1) : 0,
                    'pct_revenue' => $totalRevenue > 0 ? round($subtotal / $totalRevenue * 100, 1) : 0,
                    'has_detail' => true,
                ];
            })
            ->sortByDesc('subtotal')
            ->values()
            ->all();

        $detailTotal = (int) collect($items)->sum('subtotal');

        if ($categoryTotal > $detailTotal) {
            $diff = $categoryTotal - $detailTotal;
            $items[] = [
                'name' => 'Pengeluaran lain tanpa rincian item',
                'unit' => '-',
                'quantity' => 1,
                'unit_price' => $diff,
                'subtotal' => $diff,
                'purchase_count' => 1,
                'pct_category' => $categoryTotal > 0 ? round($diff / $categoryTotal * 100, 1) : 0,
                'pct_revenue' => $totalRevenue > 0 ? round($diff / $totalRevenue * 100, 1) : 0,
                'has_detail' => false,
            ];
        }

        return $items;
    }

    /**
     * Hitung penjualan, jumlah porsi habis per hari, modal per porsi, dan untung/rugi
     * per produk/porsi secara langsung dari master produk (tanpa fitur resep).
     *
     * @return array{0: array, 1: array}
     */
    private function productAnalysis(string $from, string $to, ?int $userId): array
    {
        $products = DB::table('products')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get(['id', 'name', 'unit', 'price', 'cost_price'])
            ->keyBy('id');

        $rows = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->when($userId, fn ($q) => $q->where('s.user_id', $userId))
            ->whereBetween('s.date', [$from, $to])
            ->select([
                'si.product_id',
                'si.product_name',
                's.date',
                DB::raw('SUM(si.quantity) as quantity'),
                DB::raw('SUM(si.subtotal) as revenue'),
            ])
            ->groupBy('si.product_id', 'si.product_name', 's.date')
            ->orderBy('s.date')
            ->get();

        $grouped = $rows->groupBy(fn ($row) => $row->product_id ?: 'nama:'.$row->product_name);

        $result = $grouped->map(function (Collection $group) use ($products) {
            $first = $group->first();
            $master = $first->product_id ? $products->get($first->product_id) : null;

            $unit = $master?->unit ?: 'porsi';
            $costPerPortion = (int) ($master?->cost_price ?? 0);
            $costReady = $costPerPortion > 0;

            $quantity = (int) $group->sum('quantity');
            $revenue = (int) $group->sum('revenue');
            $totalCost = $quantity * $costPerPortion;
            $profit = $revenue - $totalCost;
            $avgPrice = $quantity > 0 ? $revenue / $quantity : 0;
            $daysCount = max(1, $group->count());

            $daily = $group->map(function ($row) use ($costPerPortion, $master, $first) {
                $qty = (int) $row->quantity;
                $income = (int) $row->revenue;
                $cost = $qty * $costPerPortion;
                $pricePerPortion = $qty > 0 ? (int) round($income / $qty) : 0;

                return [
                    'date' => substr((string) $row->date, 0, 10),
                    'product_name' => $master?->name ?? $first->product_name,
                    'quantity' => $qty,
                    'price_per_portion' => $pricePerPortion,
                    'cost_per_portion' => $costPerPortion,
                    'profit_per_portion' => $pricePerPortion - $costPerPortion,
                    'revenue' => $income,
                    'total_cost' => $cost,
                    'profit' => $income - $cost,
                ];
            })->values()->all();

            return [
                'product_id' => $first->product_id,
                'name' => $master?->name ?? $first->product_name,
                'unit' => $unit,
                'selling_price' => (int) ($master?->price ?? round($avgPrice)),
                'price_per_portion' => (int) round($avgPrice),
                'cost_per_portion' => $costPerPortion,
                'profit_per_portion' => (int) round($avgPrice) - $costPerPortion,
                'margin_percent' => $revenue > 0 ? round($profit / $revenue * 100, 1) : 0,
                'quantity_sold' => $quantity,
                'days_active' => $daysCount,
                'avg_daily_qty' => round($quantity / $daysCount, 1),
                'revenue' => $revenue,
                'total_cost' => $totalCost,
                'profit' => $profit,
                'cost_ready' => $costReady,
                'daily' => $daily,
            ];
        })
            ->sortByDesc('revenue')
            ->values()
            ->all();

        $txDaily = DB::table('transactions as t')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->when($userId, fn ($q) => $q->where('t.user_id', $userId))
            ->whereBetween('t.date', [$from, $to])
            ->groupBy('t.date', 'c.type')
            ->select('t.date', 'c.type', DB::raw('SUM(t.amount) as total'))
            ->get();

        $txIncomeByDate = $txDaily->where('type', 'income')->mapWithKeys(
            fn ($r) => [substr((string) $r->date, 0, 10) => (int) $r->total]
        );
        $txExpenseByDate = $txDaily->where('type', 'expense')->mapWithKeys(
            fn ($r) => [substr((string) $r->date, 0, 10) => (int) $r->total]
        );

        $dailyTotals = collect($result)
            ->flatMap(fn ($product) => $product['daily'])
            ->groupBy('date')
            ->map(function (Collection $rows, $date) use ($txIncomeByDate, $txExpenseByDate) {
                $actualIncome = (int) ($txIncomeByDate[$date] ?? $rows->sum('revenue'));
                $actualExpense = (int) ($txExpenseByDate[$date] ?? 0);

                return [
                    'date' => $date,
                    'quantity' => (int) $rows->sum('quantity'),
                    'items_summary' => $rows->map(fn ($r) => $r['quantity'].'× '.$r['product_name'])->implode(', '),
                    'revenue' => (int) $rows->sum('revenue'),
                    'total_cost' => (int) $rows->sum('total_cost'),
                    'profit' => (int) $rows->sum('profit'),
                    'actual_income' => $actualIncome,
                    'actual_expense' => $actualExpense,
                    'actual_net' => $actualIncome - $actualExpense,
                ];
            })
            ->sortKeysDesc()
            ->values()
            ->all();

        return [$result, $dailyTotals];
    }
}
