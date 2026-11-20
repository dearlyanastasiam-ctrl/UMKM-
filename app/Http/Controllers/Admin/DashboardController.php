<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Testimonial;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'products' => Product::count(),
                'categories' => Category::count(),
                'testimonials' => Testimonial::count(),
                'with_photo' => Product::whereNotNull('image')->count(),
            ],
            'latest' => Product::with('category')->latest()->take(5)->get(),
        ]);
    }
}
