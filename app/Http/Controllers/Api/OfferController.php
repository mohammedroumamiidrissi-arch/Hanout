<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class OfferController extends Controller
{
    public function index(): JsonResponse
    {
        $offers = Offer::running()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        // Expand product details (name, price, image, stock) for each offer item
        // so the storefront can show pretty cart contents when the offer is added.
        $ids = $offers->flatMap(fn ($o) => collect($o->items ?? [])->pluck('id'))
            ->unique()->values();
        $products = Product::active()
            ->whereIn('id', $ids)
            ->get(['id', 'name', 'price', 'image', 'stock'])
            ->keyBy('id');

        $offers->each(function ($offer) use ($products) {
            $expanded = collect($offer->items ?? [])->map(function ($line) use ($products) {
                $p = $products->get($line['id']);
                if (!$p) return null;
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'image_url' => $p->image_url,
                    'stock' => (int) $p->stock,
                    'quantity' => (int) $line['quantity'],
                ];
            })->filter()->values();

            $offer->setAttribute('expanded_items', $expanded);
        });

        return response()->json($offers);
    }
}
