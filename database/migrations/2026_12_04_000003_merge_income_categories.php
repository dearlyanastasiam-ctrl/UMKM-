<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapikan kategori pemasukan agar sesuai daftar baru:
     * Penjualan Produk, Uang Muka (DP), Pelunasan Pesanan,
     * Pendapatan Tambahan, dan Pendapatan Lainnya.
     *
     * Transaksi lama tidak dihapus; kategori lamanya digabung ke kategori baru
     * yang setara agar riwayat kas tetap utuh.
     */
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('transactions')) {
            return;
        }

        $this->mergeInto('Pendapatan Lain', 'Pendapatan Lainnya');
        $this->mergeInto('Penjualan Minuman', 'Pendapatan Tambahan');

        $this->ensureIncomeCategory('Uang Muka (DP)');
        $this->ensureIncomeCategory('Pelunasan Pesanan');
        $this->ensureIncomeCategory('Pendapatan Tambahan');
        $this->ensureIncomeCategory('Pendapatan Lainnya');
    }

    private function mergeInto(string $oldName, string $newName): void
    {
        $old = DB::table('categories')
            ->where('name', $oldName)
            ->where('type', 'income')
            ->first();

        if (! $old) {
            return;
        }

        $new = DB::table('categories')
            ->where('name', $newName)
            ->where('type', 'income')
            ->first();

        if (! $new) {
            $newId = DB::table('categories')->insertGetId([
                'name' => $newName,
                'type' => 'income',
                'is_hpp' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $newId = $new->id;
        }

        DB::table('transactions')
            ->where('category_id', $old->id)
            ->update(['category_id' => $newId]);

        DB::table('categories')->where('id', $old->id)->delete();
    }

    private function ensureIncomeCategory(string $name): void
    {
        $exists = DB::table('categories')
            ->where('name', $name)
            ->where('type', 'income')
            ->exists();

        if (! $exists) {
            DB::table('categories')->insert([
                'name' => $name,
                'type' => 'income',
                'is_hpp' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Penggabungan kategori tidak dibalik otomatis: riwayat transaksi tetap
     * valid dan tidak ada data yang perlu dipisahkan kembali.
     */
    public function down(): void
    {
        //
    }
};
