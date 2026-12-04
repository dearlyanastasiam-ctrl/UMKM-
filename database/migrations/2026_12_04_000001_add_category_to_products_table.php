<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category', 50)->nullable()->after('sku');
        });

        // Kategori untuk produk lama agar langsung tampil rapi di halaman Produk & Harga.
        DB::table('products')
            ->whereNull('category')
            ->where(function ($query) {
                $query->where('name', 'like', 'Es %')
                    ->orWhere('name', 'like', '%Teh%')
                    ->orWhere('name', 'like', '%Kopi%')
                    ->orWhere('name', 'like', '%Jus%')
                    ->orWhere('name', 'like', '%Susu%')
                    ->orWhere('unit', 'gelas')
                    ->orWhere('unit', 'liter');
            })
            ->update(['category' => 'Minuman']);

        DB::table('products')->whereNull('category')->update(['category' => 'Makanan']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
