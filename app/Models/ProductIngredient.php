<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductIngredient extends Model
{
    protected $fillable = ['product_id', 'name', 'unit', 'quantity', 'unit_price', 'subtotal'];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'integer',
        'subtotal' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
