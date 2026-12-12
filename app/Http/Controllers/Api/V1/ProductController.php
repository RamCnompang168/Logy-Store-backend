<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->visible()
            ->with(['category', 'images']);

        $query->search($request->string('search')->toString() ?: null);

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();

            $query->whereHas('category', function ($builder) use ($category) {
                $builder->where('slug', $category)->orWhere('id', $category);
            });
        }

        if ($request->boolean('featured')) {
            $query->featured();
        }

        match ($request->string('sort')->toString()) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'oldest' => $query->orderBy('created_at'),
            default => $query->latest(),
        };

        $perPage = min(max((int) $request->integer('per_page', 12), 1), 48);

        $products = $query->paginate($perPage);

        return response()->json([
            'data' => ProductResource::collection($products)->resolve(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        abort_unless($product->is_active && $product->category?->is_active, 404);
        $product->load(['category', 'images']);

        return response()->json([
            'data' => ProductResource::make($product),
        ]);
    }
}
