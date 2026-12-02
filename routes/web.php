<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->group(function () {
    Route::post('/ai/analyze', [AiController::class, 'analyze'])->name('ai.analyze');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::patch('/dashboard/target', [DashboardController::class, 'updateTarget'])->name('dashboard.target');

    Route::resource('transactions', TransactionController::class)->except('show');
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('sales', SaleController::class)->except('show');

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/laporan/laba-rugi', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
    Route::get('/laporan/laba-rugi/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan/laba-rugi/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');
    Route::get('/laporan/laba-rugi/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Khusus admin
    Route::middleware(RoleMiddleware::class.':admin')->prefix('admin')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

require __DIR__.'/auth.php';
