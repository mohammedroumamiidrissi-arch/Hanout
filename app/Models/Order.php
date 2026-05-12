<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'items',
        'items_count',
        'total',
        'source',
        'ip',
    ];

    protected $casts = [
        'items' => 'array',
        'total' => 'decimal:2',
        'items_count' => 'integer',
    ];
}
