<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaman untuk database yang pernah menjalankan migration penghapusan
 * product_ingredients. Fitur resep/bahan kini dipakai lagi oleh form produk,
 * jadi tabelnya dipastikan selalu tersedia tanpa menghapus data yang ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_ingredients')) {
            return;
        }

        Schema::create('product_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('unit', 20)->default('pcs');
            $table->decimal('quantity', 12, 3)->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamps();
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        // Jangan hapus data bahan saat rollback; fitur ini tetap dipakai.
    }
};
