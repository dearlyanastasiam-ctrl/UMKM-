<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'price', 'image'];

    protected $casts = ['price' => 'integer'];

    /** Setiap produk milik satu kategori. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Satu produk memiliki banyak testimoni. */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /** URL foto produk (null jika belum ada foto). */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    /** Membuat slug unik dari nama produk. */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
