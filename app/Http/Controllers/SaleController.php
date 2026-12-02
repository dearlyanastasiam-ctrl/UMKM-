<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    private function authorizeSale(Request $request, Sale $sale): void
    {
        abort_unless($request->user()->isAdmin() || $sale->user_id === $request->user()->id, 403);
    }

    private function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'buyer' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'integer', 'min:1', 'max:100000000000'],
        ];
    }

    /**
     * Hitung ulang semua angka di server agar total penjualan dan subtotal selalu valid.
     */
    private function hitung(Request $request, array $data): array
    {
        $ids = collect($data['items'])->pluck('product_id')->all();
        $products = Product::visibleTo($request->user())->whereIn('id', $ids)->get()->keyBy('id');
        abort_unless($products->count() === count(array_unique($ids)), 422, 'Produk tidak valid.');

        $items = collect($data['items'])->map(function ($item) use ($products) {
            $product = $products->get($item['product_id']);
            $qty = (int) $item['quantity'];
            $price = (int) $item['unit_price'];

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $qty,
                'unit_price' => $price,
                'subtotal' => $qty * $price,
            ];
        });

        $total = (int) $items->sum('subtotal');
        abort_if($total > 100000000000, 422, 'Total penjualan terlalu besar.');

        return [$items->all(), $total];
    }

    private function simpanTransaksi(Sale $sale, array $items, int $total, string $date): void
    {
        $category = Category::firstOrCreate(
            ['name' => 'Penjualan Produk', 'type' => 'income'],
            ['is_hpp' => false],
        );

        $keterangan = 'Penjualan: '.collect($items)
            ->map(fn ($i) => $i['quantity'].'× '.$i['product_name'])
            ->implode(', ');

        $sale->transaction()->updateOrCreate(
            ['sale_id' => $sale->id],
            [
                'user_id' => $sale->user_id,
                'category_id' => $category->id,
                'date' => $date,
                'amount' => $total,
                'description' => Str::limit($keterangan, 255),
            ],
        );
    }

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $baseQuery = Sale::visibleTo($request->user())->with(['items', 'user'])
            ->when($request->q, fn ($q, $v) => $q->where(function ($q) use ($v) {
                $q->where('buyer', 'like', "%{$v}%")
                    ->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', "%{$v}%"));
            }))
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v));

        $totalSalesAmount = (int) (clone $baseQuery)->sum('total_amount');

        $sales = $baseQuery->latest('date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'totalSalesAmount' => $totalSalesAmount,
            'filters' => $request->only(['q', 'from', 'to']),
        ]);
    }

    public function create(Request $request)
    {
        return view('sales.form', [
            'sale' => null,
            'products' => Product::visibleTo($request->user())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'unit', 'price', 'cost_price']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        [$items, $total] = $this->hitung($request, $data);

        DB::transaction(function () use ($request, $data, $items, $total) {
            $sale = $request->user()->sales()->create([
                'date' => $data['date'],
                'buyer' => $data['buyer'] ?? null,
                'total_amount' => $total,
            ]);

            foreach ($items as $item) {
                $sale->items()->create($item);
            }

            $this->simpanTransaksi($sale, $items, $total, $data['date']);
        });

        return redirect()->route('sales.index')->with('success', 'Penjualan berhasil dicatat dan otomatis masuk ke pemasukan serta laporan laba-rugi.');
    }

    public function edit(Request $request, Sale $sale)
    {
        $this->authorizeSale($request, $sale);
        $sale->load('items');

        return view('sales.form', [
            'sale' => $sale,
            'products' => Product::visibleTo($request->user())
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'unit', 'price', 'cost_price']),
        ]);
    }

    public function update(Request $request, Sale $sale)
    {
        $this->authorizeSale($request, $sale);
        $data = $request->validate($this->rules());
        [$items, $total] = $this->hitung($request, $data);

        DB::transaction(function () use ($sale, $data, $items, $total) {
            $sale->update([
                'date' => $data['date'],
                'buyer' => $data['buyer'] ?? null,
                'total_amount' => $total,
            ]);

            $sale->items()->delete();
            foreach ($items as $item) {
                $sale->items()->create($item);
            }

            $this->simpanTransaksi($sale, $items, $total, $data['date']);
        });

        return redirect()->route('sales.index')->with('success', 'Data penjualan berhasil diperbarui.');
    }

    public function destroy(Request $request, Sale $sale)
    {
        $this->authorizeSale($request, $sale);

        DB::transaction(function () use ($sale) {
            Transaction::where('sale_id', $sale->id)->delete();
            $sale->delete();
        });

        return back()->with('success', 'Data penjualan dan transaksi pemasukannya berhasil dihapus.');
    }
}
