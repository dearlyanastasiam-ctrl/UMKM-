<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    protected $fillable = ['product_id', 'name', 'message', 'rating'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
