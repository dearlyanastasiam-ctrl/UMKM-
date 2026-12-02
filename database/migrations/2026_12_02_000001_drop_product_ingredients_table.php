<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur resep/komposisi bahan dihapus. Tabel sisa dibersihkan di database lama;
 * pada instalasi baru tabel ini memang tidak pernah dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('product_ingredients');
    }

    public function down(): void
    {
        // Fitur resep sudah tidak ada, jadi tidak ada yang perlu dikembalikan.
    }
};
