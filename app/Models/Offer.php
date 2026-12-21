<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'image',
        'price',
        'original_price',
        'items',
        'is_active',
        'sort_order',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'items' => 'array',
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected $appends = ['image_url', 'is_running'];

    protected function imageUrl(): Attribute
    {
        return Attribute::get(function () {
            $val = $this->image;
            if (empty($val)) return null;
            if (preg_match('#^https?://#i', $val)) return $val;
            // Root-relative so it resolves against whatever host/port serves the page.
            return '/storage/' . ltrim($val, '/');
        });
    }

    protected function isRunning(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->is_active) return false;
            $now = now();
            if ($this->starts_at && $now->lt($this->starts_at)) return false;
            if ($this->ends_at && $now->gt($this->ends_at)) return false;
            return true;
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRunning(Builder $query): Builder
    {
        $now = now();
        return $query->active()
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }
}
