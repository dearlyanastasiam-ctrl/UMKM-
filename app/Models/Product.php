<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['user_id', 'name', 'sku', 'unit', 'price', 'cost_price', 'description', 'is_active'];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
