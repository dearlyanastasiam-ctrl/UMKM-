<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /**
     * Kategori standar. Dibuat otomatis jika belum ada, jadi aplikasi langsung
     * siap dipakai tanpa harus menjalankan seeder.
     * Format: [nama, jenis, is_hpp]
     */
    public const DEFAULTS = [
        ['Penjualan Produk', 'income', false],
        ['Uang Muka (DP)', 'income', false],
        ['Pelunasan Pesanan', 'income', false],
        ['Pendapatan Tambahan', 'income', false],
        ['Pendapatan Lainnya', 'income', false],

        // HPP: biaya langsung pembuat produk.
        ['Bahan Baku', 'expense', true],
        ['Kemasan', 'expense', true],

        // Biaya operasional: biaya menjalankan usaha.
        ['Gaji Karyawan', 'expense', false],
        ['Sewa Tempat', 'expense', false],
        ['Listrik', 'expense', false],
        ['Gas', 'expense', false],
        ['Air', 'expense', false],
        ['Internet & Pulsa', 'expense', false],
        ['Transportasi', 'expense', false],
        ['Perawatan & Perbaikan', 'expense', false],
        ['Perlengkapan & Kebersihan', 'expense', false],
        ['Promosi & Iklan', 'expense', false],
        ['Pajak & Retribusi', 'expense', false],
        ['Biaya Lainnya', 'expense', false],
    ];

    /**
     * Tombol isi cepat di form pengeluaran: kategori => [nama item, satuan].
     * Nominal sengaja dikosongkan supaya pemilik mengisi angka sebenarnya.
     */
    public const ROUTINE_PRESETS = [
        'Gaji Karyawan' => ['Gaji karyawan', 'orang'],
        'Sewa Tempat' => ['Sewa tempat', 'bulan'],
        'Listrik' => ['Listrik / token listrik', 'bulan'],
        'Gas' => ['Gas LPG 3 kg', 'tabung'],
        'Air' => ['Air / PDAM', 'bulan'],
        'Internet & Pulsa' => ['Internet / pulsa', 'bulan'],
        'Transportasi' => ['Transportasi / ongkir', 'kali'],
        'Perawatan & Perbaikan' => ['Servis / perbaikan alat', 'kali'],
        'Perlengkapan & Kebersihan' => ['Perlengkapan & kebersihan', 'paket'],
        'Promosi & Iklan' => ['Promosi / iklan', 'paket'],
        'Pajak & Retribusi' => ['Pajak / retribusi', 'bulan'],
        'Biaya Lainnya' => ['Biaya lainnya', 'kali'],
    ];

    protected $fillable = ['name', 'type', 'is_hpp'];

    protected $casts = ['is_hpp' => 'boolean'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Buat kategori standar yang belum ada. Kategori yang sudah ada tidak diubah. */
    public static function ensureDefaults(): void
    {
        $existing = static::query()->get(['name', 'type'])
            ->map(fn ($c) => $c->type.'|'.$c->name)
            ->all();

        foreach (self::DEFAULTS as [$name, $type, $isHpp]) {
            if (! in_array($type.'|'.$name, $existing, true)) {
                static::firstOrCreate(['name' => $name, 'type' => $type], ['is_hpp' => $isHpp]);
            }
        }
    }
}
