<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['sometimes', 'array', 'max:100'],
            'items.*.id' => ['required_with:items', 'integer'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:1000'],
            'offers' => ['sometimes', 'array', 'max:20'],
            'offers.*.id' => ['required_with:offers', 'integer'],
            'offers.*.quantity' => ['required_with:offers', 'integer', 'min:1', 'max:100'],
        ]);

        $lines = [];
        $total = 0;
        $count = 0;

        // ---- Regular products ----
        $productLines = $data['items'] ?? [];
        if (!empty($productLines)) {
            $ids = collect($productLines)->pluck('id')->unique();
            $products = Product::active()->whereIn('id', $ids)->get()->keyBy('id');

            foreach ($productLines as $line) {
                $product = $products->get($line['id']);
                if (!$product) continue;

                $qty = (int) $line['quantity'];
                $price = (float) $product->price;
                $lineTotal = $price * $qty;

                $lines[] = [
                    'type' => 'product',
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $price,
                    'quantity' => $qty,
                    'line_total' => round($lineTotal, 2),
                ];
                $total += $lineTotal;
                $count += $qty;
            }
        }

        // ---- Offers (bundles) ----
        $offerLines = $data['offers'] ?? [];
        if (!empty($offerLines)) {
            $offerIds = collect($offerLines)->pluck('id')->unique();
            $offers = Offer::running()->whereIn('id', $offerIds)->get()->keyBy('id');

            foreach ($offerLines as $line) {
                $offer = $offers->get($line['id']);
                if (!$offer) continue;

                $qty = (int) $line['quantity'];
                $price = (float) $offer->price;       // ← THE OFFER price, not the sum of products
                $lineTotal = $price * $qty;

                $bundleItems = collect($offer->items ?? [])->map(fn ($i) => [
                    'id' => $i['id'] ?? null,
                    'name' => $i['name'] ?? '',
                    'quantity' => (int) ($i['quantity'] ?? 0),
                ])->all();

                $lines[] = [
                    'type' => 'offer',
                    'id' => $offer->id,
                    'name' => $offer->title,
                    'price' => $price,
                    'quantity' => $qty,
                    'line_total' => round($lineTotal, 2),
                    'bundle_items' => $bundleItems,
                ];
                $total += $lineTotal;
                $count += $qty;
            }
        }

        if (empty($lines)) {
            return response()->json(['message' => 'Empty cart.'], 422);
        }

        $order = Order::create([
            'items' => $lines,
            'items_count' => $count,
            'total' => round($total, 2),
            'source' => 'whatsapp',
            'status' => Order::STATUS_PENDING,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'id' => $order->id,
            'total' => $order->total,
            'items_count' => $order->items_count,
        ], 201);
    }
}
