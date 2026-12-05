<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    private function authorizeTx(Request $request, Transaction $t): void
    {
        abort_unless($request->user()->isAdmin() || $t->user_id === $request->user()->id, 403);
    }

    private function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'date' => ['required', 'date'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'description' => ['nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.name' => ['required_with:items.*.quantity', 'nullable', 'string', 'max:100'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required_with:items.*.name', 'nullable', 'numeric', 'min:0.001', 'max:1000000'],
            'items.*.unit_price' => ['required_with:items.*.name', 'nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    /**
     * Rincian item dipakai untuk pengeluaran (mis. cabai 2 kg @ Rp 45.000).
     * Total transaksi dihitung ulang di server agar laporan dan rincian selalu cocok.
     */
    private function payload(Request $request): array
    {
        $data = $request->validate($this->rules());
        $category = Category::findOrFail($data['category_id']);

        $isProduction = $category->type === 'expense' && $category->name === 'Bahan Baku';
        $isPayroll = $category->type === 'expense' && $category->name === 'Gaji Karyawan';

        $items = collect($data['items'] ?? [])
            ->filter(function ($item) use ($isPayroll) {
                $nameFilled = filled($item['name'] ?? null);
                if ($isPayroll) return $nameFilled;
                return $nameFilled && (float) ($item['quantity'] ?? 0) > 0;
            })
            ->map(function ($item) use ($isPayroll) {
                $quantity = round((float) ($item['quantity'] ?? 1), 3);
                $unitPrice = (int) ($item['unit_price'] ?? 0);
                $name = trim((string) ($item['name'] ?? ''));
                $unit = filled($item['unit'] ?? null) ? trim((string) $item['unit']) : ($isPayroll ? 'Karyawan' : 'pcs');
                if ($isPayroll) { $quantity = 1.0; }
                return [
                    'name' => $name,
                    'unit' => $unit,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => (int) round($quantity * $unitPrice),
                ];
            })
            ->values();

        if ($isProduction) {
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu bahan untuk menghitung total biaya produksi.']);
            }
            $amount = (int) $items->sum('subtotal');
            if ($amount < 1) {
                throw ValidationException::withMessages(['items' => 'Isi harga satuan bahan agar total biaya produksi dapat dihitung.']);
            }
        } elseif ($isPayroll) {
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu karyawan untuk mencatat pembayaran gaji.']);
            }
            foreach ($items as $idx => $item) {
                if ($item['name'] === '') {
                    throw ValidationException::withMessages(["items.$idx.name" => 'Nama karyawan wajib diisi.']);
                }
                if ($item['unit_price'] < 1) {
                    throw ValidationException::withMessages(["items.$idx.unit_price" => 'Nominal gaji harus lebih dari 0.']);
                }
            }
            $amount = (int) $items->sum('subtotal');
            if ($amount < 1) {
                throw ValidationException::withMessages(['items' => 'Total gaji tidak valid. Periksa nominal gaji karyawan.']);
            }
        } elseif ($category->type === 'expense') {
            $amount = (int) ($data['amount'] ?? 0);
            if ($amount < 1 && $items->isNotEmpty()) {
                $amount = (int) $items->sum('subtotal');
            }
        } else {
            $items = collect();
            $amount = (int) ($data['amount'] ?? 0);
        }

        if ($amount < 1) {
            throw ValidationException::withMessages([
                'amount' => 'Isi nominal transaksi atau tambahkan minimal satu rincian pengeluaran.',
            ]);
        }

        return [
            'category_id' => $category->id,
            'type' => $category->type,
            'date' => $data['date'],
            'amount' => $amount,
            'description' => $data['description'] ?? null,
            'is_production' => $isProduction,
            'is_payroll' => $isPayroll,
            'items' => $items,
        ];
    }

    private function syncItems(Transaction $transaction, Collection $items): void
    {
        $transaction->expenseItems()->delete();

        foreach ($items as $item) {
            $transaction->expenseItems()->create($item);
        }
    }

    /**
     * Tombol isi cepat biaya rutin (gaji, sewa, listrik, gas, dst.) untuk kategori yang tersedia.
     *
     * @return array<int, array{category_id:int, label:string, item:array}>
     */
    private function routinePresets(Collection $categories): array
    {
        $presets = [];

        foreach (Category::ROUTINE_PRESETS as $categoryName => [$itemName, $unit]) {
            $category = $categories->first(fn ($c) => $c->type === 'expense' && $c->name === $categoryName);
            if (! $category) {
                continue;
            }

            $presets[] = [
                'category_id' => $category->id,
                'label' => $categoryName,
                'item' => ['name' => $itemName, 'quantity' => 1, 'unit' => $unit, 'unit_price' => 0],
            ];
        }

        return $presets;
    }

    /** Total pengeluaran bulan ini per kategori, untuk menandai biaya rutin yang sudah dicatat. */
    private function monthTotals(Request $request): array
    {
        return Transaction::visibleTo($request->user())
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', 'in:income,expense'],
            'category_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $baseQuery = Transaction::visibleTo($request->user())
            ->with(['category', 'user', 'expenseItems'])
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when($request->type, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('type', $v)))
            ->when($request->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($request->q, fn ($q, $v) => $q->where(function ($q) use ($v) {
                $q->where('description', 'like', "%{$v}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$v}%"))
                    ->orWhereHas('expenseItems', fn ($ei) => $ei->where('name', 'like', "%{$v}%"));
            }));

        $summaryIncome = (int) (clone $baseQuery)->whereHas('category', fn ($c) => $c->where('type', 'income'))->sum('amount');
        $summaryExpense = (int) (clone $baseQuery)->whereHas('category', fn ($c) => $c->where('type', 'expense'))->sum('amount');

        $transactions = $baseQuery->latest('date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'categories' => Category::orderBy('type')->orderBy('name')->get(['id', 'name', 'type', 'is_hpp']),
            'filters' => $request->only(['from', 'to', 'type', 'category_id', 'q']),
            'summaryIncome' => $summaryIncome,
            'summaryExpense' => $summaryExpense,
        ]);
    }

    public function create(Request $request)
    {
        $defaultType = in_array($request->query('type'), ['income', 'expense'], true)
            ? $request->query('type')
            : 'expense';

        Category::ensureDefaults();
        $categories = Category::orderBy('name')->get(['id', 'name', 'type', 'is_hpp']);

        return view('transactions.form', [
            'transaction' => null,
            'defaultType' => $defaultType,
            'categories' => $categories,
            'routinePresets' => $this->routinePresets($categories),
            'monthTotals' => $this->monthTotals($request),
        ]);
    }

    public function store(Request $request)
    {
        $payload = $this->payload($request);

        DB::transaction(function () use ($request, $payload) {
            $transaction = $request->user()->transactions()->create([
                'category_id' => $payload['category_id'],
                'date' => $payload['date'],
                'amount' => $payload['amount'],
                'description' => $payload['description'],
            ]);

            if ($payload['is_production'] || $payload['is_payroll']) {
                $this->syncItems($transaction, $payload['items']);
            } else {
                $transaction->expenseItems()->delete();
            }
        });

        $routeParams = $payload['type'] === 'expense' && $request->input('redirect_to') === 'expense'
            ? ['type' => 'expense']
            : [];

        return redirect()->route('transactions.index', $routeParams)->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(Request $request, Transaction $transaction)
    {
        $this->authorizeTx($request, $transaction);
        $transaction->load(['category', 'expenseItems']);

        Category::ensureDefaults();

        return view('transactions.form', [
            'transaction' => $transaction,
            'defaultType' => $transaction->category->type,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'type', 'is_hpp']),
            'routinePresets' => [],
            'monthTotals' => [],
        ]);
    }

    public function update(Request $request, Transaction $transaction)
    {
        $this->authorizeTx($request, $transaction);
        $payload = $this->payload($request);

        DB::transaction(function () use ($transaction, $payload) {
            $transaction->update([
                'category_id' => $payload['category_id'],
                'date' => $payload['date'],
                'amount' => $payload['amount'],
                'description' => $payload['description'],
            ]);

            if ($payload['is_production'] || $payload['is_payroll']) {
                $this->syncItems($transaction, $payload['items']);
            } else {
                $transaction->expenseItems()->delete();
            }
        });

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $this->authorizeTx($request, $transaction);
        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }
}
