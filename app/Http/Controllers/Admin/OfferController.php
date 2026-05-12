<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Offer::orderBy('sort_order')->orderByDesc('id')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);
        $data['items'] = $this->normalizeItems($data['items']);
        $offer = Offer::create($data);
        return response()->json($offer, 201);
    }

    public function show(Offer $offer): JsonResponse
    {
        return response()->json($offer);
    }

    public function update(Request $request, Offer $offer): JsonResponse
    {
        $data = $this->validateData($request);
        $data['items'] = $this->normalizeItems($data['items']);
        $offer->update($data);
        return response()->json($offer);
    }

    public function destroy(Offer $offer): JsonResponse
    {
        $offer->delete();
        return response()->json(null, 204);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'string', 'max:2048', 'regex:/^(https?:\/\/|offers\/)/i'],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
    }

    /**
     * Hydrate item names from products table so the cart can render labels
     * even if the offer references a product that gets deactivated later.
     */
    private function normalizeItems(array $items): array
    {
        $ids = collect($items)->pluck('id')->unique();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        return collect($items)->map(function ($line) use ($products) {
            $p = $products->get($line['id']);
            return [
                'id' => (int) $line['id'],
                'name' => $p?->name ?? 'Product #' . $line['id'],
                'quantity' => (int) $line['quantity'],
            ];
        })->values()->all();
    }
}
