<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'stock',
        'image',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = ['image_url'];

    /**
     * Resolve the public URL for the image.
     * If `image` is already an absolute URL, return as-is.
     * If it's a stored path (e.g. "products/abc.jpg"), prepend the storage URL.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function () {
            $val = $this->image;
            if (empty($val)) return null;
            if (preg_match('#^https?://#i', $val)) return $val;
            // Root-relative so it resolves against whatever host/port the page
            // is served from (localhost:8000, a LAN IP for phone testing, prod…).
            return '/storage/' . ltrim($val, '/');
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }
}
