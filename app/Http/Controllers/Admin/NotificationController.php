<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function lowStock(): JsonResponse
    {
        $threshold = (int) config('app.low_stock_threshold', 10);

        $items = Product::with('category:id,name')
            ->where('is_active', true)
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->get(['id', 'category_id', 'name', 'stock', 'image']);

        return response()->json([
            'threshold' => $threshold,
            'count' => $items->count(),
            'out_of_stock' => $items->where('stock', 0)->count(),
            'items' => $items,
        ]);
    }

    public function stats(): JsonResponse
    {
        $threshold = (int) config('app.low_stock_threshold', 10);

        $byCategory = \App\Models\Category::query()
            ->withCount(['products as products_count'])
            ->withCount(['products as active_count' => fn ($q) => $q->where('is_active', true)])
            ->withSum(['products as stock_total' => fn ($q) => $q->where('is_active', true)], 'stock')
            ->orderByDesc('products_count')
            ->get(['id', 'name'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'products_count' => $c->products_count,
                'active_count' => $c->active_count,
                'stock_total' => (int) ($c->stock_total ?? 0),
            ]);

        return response()->json([
            'products_total' => Product::count(),
            'products_active' => Product::where('is_active', true)->count(),
            'categories_total' => \App\Models\Category::count(),
            'low_stock' => Product::where('is_active', true)
                ->where('stock', '<=', $threshold)->count(),
            'out_of_stock' => Product::where('is_active', true)
                ->where('stock', 0)->count(),
            'inventory_value' => round(
                Product::where('is_active', true)
                    ->selectRaw('COALESCE(SUM(price * stock), 0) as v')
                    ->value('v'),
                2
            ),
            'by_category' => $byCategory,
        ]);
    }
}
