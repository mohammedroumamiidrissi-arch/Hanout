<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category')->active();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('category_slug')) {
            $slug = $request->string('category_slug')->toString();
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where('name', 'like', "%{$term}%");
        }

        return response()->json(
            $query->orderByDesc('id')->paginate($request->integer('per_page', 24))
        );
    }

    public function show(Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);

        return response()->json($product->load('category'));
    }
}
