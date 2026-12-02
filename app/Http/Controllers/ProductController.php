<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'cost_price' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function index(Request $request)
    {
        $products = Product::visibleTo($request->user())
            ->with('user')
            ->when($request->q, fn ($q, $v) => $q->where(function ($q) use ($v) {
                $q->where('name', 'like', "%{$v}%")
                    ->orWhere('sku', 'like', "%{$v}%")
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
        return view('products.form', ['product' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request));

        $request->user()->products()->create([
            'name' => trim($data['name']),
            'sku' => filled($data['sku'] ?? null) ? trim($data['sku']) : null,
            'unit' => trim($data['unit'] ?: 'porsi'),
            'price' => (int) $data['price'],
            'cost_price' => (int) ($data['cost_price'] ?? 0),
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        return view('products.form', ['product' => $product]);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $data = $request->validate($this->rules($request, $product));

        $product->update([
            'name' => trim($data['name']),
            'sku' => filled($data['sku'] ?? null) ? trim($data['sku']) : null,
            'unit' => trim($data['unit'] ?: 'porsi'),
            'price' => (int) $data['price'],
            'cost_price' => (int) ($data['cost_price'] ?? 0),
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
