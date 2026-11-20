<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'featured' => Product::with('category')->latest()->take(6)->get(),
            'testimonials' => Testimonial::with('product')->latest()->take(3)->get(),
            'stats' => [
                'products' => Product::count(),
                'categories' => Category::count(),
                'testimonials' => Testimonial::count(),
            ],
        ]);
    }

    public function products(Request $request)
    {
        $products = Product::with('category')
            ->when($request->q, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($request->category, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('public.products', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'testimonials']);

        $related = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(3)->get();

        return view('public.show', compact('product', 'related'));
    }
}
