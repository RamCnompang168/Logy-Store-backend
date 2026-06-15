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
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->take(8)
            ->get();

        return response()->json([
            'hero' => [
                'title' => 'Everything your customer needs, all in one beautiful store.',
                'subtitle' => 'Logy Store blends a polished storefront with a flexible commerce API built for future growth.',
                'primary_cta' => 'Shop now',
                'secondary_cta' => 'View categories',
            ],
            'featured_products' => ProductResource::collection($featured)->resolve(),
            'new_arrivals' => ProductResource::collection($newArrivals)->resolve(),
            'categories' => CategoryResource::collection($categories)->resolve(),
        ]);
    }
}
