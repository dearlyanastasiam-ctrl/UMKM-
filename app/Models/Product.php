<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /**
     * Pilihan kategori produk. Disimpan langsung pada kolom products.category
     * agar sederhana dan tidak mengganggu kategori pemasukan/pengeluaran.
     */
    public const CATEGORIES = [
        'Makanan',
        'Minuman',
        'Camilan',
        'Kue & Roti',
        'Dessert',
        'Bumbu & Saus',
        'Lainnya',
    ];

    /**
     * Pilihan kategori produk untuk pencatatan belanja bahan baku pada halaman
     * Catat Belanja & Biaya. Nilainya disimpan di transactions.product_category.
     */
    public const PRODUCTION_CATEGORIES = [
        'Kue Kering',
        'Kue Basah',
        'Roti',
        'Minuman',
        'Makanan',
        'Camilan',
        'Dessert',
        'Lainnya',
    ];

    protected $fillable = ['user_id', 'name', 'sku', 'category', 'unit', 'price', 'cost_price', 'description', 'is_active'];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** HPP / modal per porsi atau satuan produk yang dipakai laporan laba-rugi. */
    public function hppPerPorsi(): int
    {
        return (int) $this->cost_price;
    }

    /** Admin melihat semua produk, pemilik hanya produk miliknya. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('user_id', $user->id);
    }
}
