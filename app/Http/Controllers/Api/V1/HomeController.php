<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function index(): JsonResponse
    {
        $featured = Product::visible()
            ->featured()
            ->with(['category', 'images'])
            ->latest()
            ->take(8)
            ->get();

        $newArrivals = Product::visible()
            ->newArrivals()
            ->with(['category', 'images'])
            ->latest()
            ->take(8)
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($products) => $products->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->take(8)
            ->get();

        return response()->json([
            'hero' => [
                'title' => 'Sound for slow mornings.',
                'subtitle' => 'Put the kettle on. Pick a record. Find the headphones and everyday gear that go with your first cup.',
                'primary_cta' => 'Shop audio',
                'secondary_cta' => 'View categories',
            ],
            'featured_products' => ProductResource::collection($featured)->resolve(),
            'new_arrivals' => ProductResource::collection($newArrivals)->resolve(),
            'categories' => CategoryResource::collection($categories)->resolve(),
        ]);
    }
}
