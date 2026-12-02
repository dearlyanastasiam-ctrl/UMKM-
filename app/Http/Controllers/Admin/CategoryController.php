<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    private function rules(Request $request, ?int $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('type', $request->type)->ignore($ignore)],
            'type' => ['required', 'in:income,expense'],
            'is_hpp' => ['nullable', 'boolean'],
        ];
    }

    public function index()
    {
        Category::ensureDefaults();

        return view('categories.index', [
            'categories' => Category::withCount('transactions')->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request));
        $data['is_hpp'] = $data['type'] === 'expense' && $request->boolean('is_hpp');
        Category::create($data);

        return back()->with('success', 'Kategori transaksi berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate($this->rules($request, $category->id));
        $data['is_hpp'] = $data['type'] === 'expense' && $request->boolean('is_hpp');
        $category->update($data);

        return back()->with('success', 'Kategori transaksi berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->transactions()->exists()) {
            return back()->withErrors(['name' => 'Kategori masih dipakai oleh transaksi dan tidak dapat dihapus.']);
        }
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
