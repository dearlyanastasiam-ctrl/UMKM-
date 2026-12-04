<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private function authorizeProduct(Request $request, Product $product): void
    {
        abort_unless($request->user()->isAdmin() || $product->user_id === $request->user()->id, 403);
    }

    private function rules(Request $request, ?Product $product = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('products', 'name')
                ->where('user_id', $product?->user_id ?? $request->user()->id)
                ->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:50'],
            'category' => ['required', 'string', Rule::in(Product::CATEGORIES)],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'cost_price' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'ingredients' => ['nullable', 'array', 'max:100'],
            'ingredients.*.name' => ['nullable', 'string', 'max:100'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:20'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'ingredients.*.unit_price' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    /**
     * Bersihkan baris bahan yang kosong, hitung subtotal di server, lalu
     * jadikan total bahan sebagai HPP produk agar laporan selalu konsisten.
     *
     * @return array<string, mixed>
     */
    private function payload(Request $request, ?Product $product = null): array
    {
        $data = $request->validate($this->rules($request, $product));

        $ingredients = collect($data['ingredients'] ?? [])
            ->map(function (array $item, int $index) {
                $name = trim((string) ($item['name'] ?? ''));
                $quantity = round((float) ($item['quantity'] ?? 0), 3);
                $unitPrice = (int) ($item['unit_price'] ?? 0);

                if ($name === '') {
                    return null;
                }

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        "ingredients.{$index}.quantity" => 'Jumlah bahan harus lebih dari 0.',
                    ]);
                }

                if (! isset($item['unit_price']) || $item['unit_price'] === '') {
                    throw ValidationException::withMessages([
                        "ingredients.{$index}.unit_price" => 'Harga satuan bahan wajib diisi.',
                    ]);
                }

                return [
                    'name' => $name,
                    'unit' => filled($item['unit'] ?? null) ? trim($item['unit']) : 'pcs',
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => (int) round($quantity * $unitPrice),
                ];
            })
            ->filter()
            ->values();

        $ingredientTotal = (int) $ingredients->sum('subtotal');

        return [
            'name' => trim($data['name']),
            'sku' => filled($data['sku'] ?? null) ? trim($data['sku']) : null,
            'category' => $data['category'],
            'unit' => trim($data['unit'] ?: 'porsi'),
            'price' => (int) $data['price'],
            // Jika bahan sudah diisi, HPP selalu mengikuti total bahan.
            'cost_price' => $ingredients->isNotEmpty()
                ? $ingredientTotal
                : (int) ($data['cost_price'] ?? $product?->cost_price ?? 0),
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'ingredients' => $ingredients->all(),
        ];
    }

    public function index(Request $request)
    {
        $products = Product::visibleTo($request->user())
            ->with('user')
            ->when($request->q, fn ($q, $v) => $q->where(function ($q) use ($v) {
                $q->where('name', 'like', "%{$v}%")
                    ->orWhere('sku', 'like', "%{$v}%")
                    ->orWhere('category', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%");
            }))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function create()
    {
        return view('products.form', [
            'product' => null,
            'productCategories' => Product::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $payload = $this->payload($request);
        $ingredients = $payload['ingredients'];
        unset($payload['ingredients']);

        DB::transaction(function () use ($request, $payload, $ingredients) {
            $product = $request->user()->products()->create($payload);

            foreach ($ingredients as $ingredient) {
                $product->ingredients()->create($ingredient);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $product->load('ingredients');

        return view('products.form', [
            'product' => $product,
            'productCategories' => Product::CATEGORIES,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $payload = $this->payload($request, $product);
        $ingredients = $payload['ingredients'];
        unset($payload['ingredients']);

        DB::transaction(function () use ($product, $payload, $ingredients) {
            $product->update($payload);
            $product->ingredients()->delete();

            foreach ($ingredients as $ingredient) {
                $product->ingredients()->create($ingredient);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
