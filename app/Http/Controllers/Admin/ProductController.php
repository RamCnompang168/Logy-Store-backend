<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductImageRequest;
use App\Http\Requests\Catalog\ProductRequest;
use App\Http\Resources\ProductImageResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::with(['category', 'images'])->latest()->paginate(12);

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

    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create([
            'category_id' => $request->validated('category_id'),
            'name' => $request->validated('name'),
            'slug' => Str::slug($request->validated('slug') ?: $request->validated('name')),
            'sku' => $request->validated('sku'),
            'description' => $request->validated('description'),
            'short_description' => $request->validated('short_description'),
            'price' => $request->validated('price'),
            'compare_at_price' => $request->validated('compare_at_price'),
            'stock' => $request->validated('stock'),
            'featured' => $request->boolean('featured', false),
            'is_new_arrival' => $request->boolean('is_new_arrival', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $product->update([
            'slug' => $product->slug.'-'.$product->id,
        ]);

        $this->syncImages($product, $request);

        return response()->json([
            'message' => 'Product created successfully.',
            'data' => ProductResource::make($product->fresh(['category', 'images'])),
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'data' => ProductResource::make($product->load(['category', 'images'])),
        ]);
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $product->update([
            'category_id' => $request->validated('category_id'),
            'name' => $request->validated('name'),
            'slug' => Str::slug($request->validated('slug') ?: $request->validated('name')).'-'.$product->id,
            'sku' => $request->validated('sku'),
            'description' => $request->validated('description'),
            'short_description' => $request->validated('short_description'),
            'price' => $request->validated('price'),
            'compare_at_price' => $request->validated('compare_at_price'),
            'stock' => $request->validated('stock'),
            'featured' => $request->boolean('featured', $product->featured),
            'is_new_arrival' => $request->boolean('is_new_arrival', $product->is_new_arrival),
            'is_active' => $request->boolean('is_active', $product->is_active),
        ]);

        $this->syncImages($product, $request);

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => ProductResource::make($product->fresh(['category', 'images'])),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->images()->delete();
        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function uploadImage(ProductImageRequest $request, Product $product): JsonResponse
    {
        $path = $request->file('image')->store('products', 'public');

        if ($request->boolean('is_primary')) {
            $product->images()->update(['is_primary' => false]);
        }

        $image = $product->images()->create([
            'url' => $path,
            'alt_text' => $request->validated('alt_text') ?: $product->name,
            'is_primary' => $request->boolean('is_primary', false),
            'sort_order' => $request->integer('sort_order', $product->images()->count()),
        ]);

        return response()->json([
            'message' => 'Image uploaded successfully.',
            'data' => ProductImageResource::make($image),
        ], 201);
    }

    public function destroyImage(Product $product, ProductImage $productImage): JsonResponse
    {
        abort_unless($productImage->product_id === $product->id, 404);

        if (! Str::startsWith($productImage->url, ['http://', 'https://'])) {
            Storage::disk('public')->delete($productImage->url);
        }

        $productImage->delete();

        return response()->json([
            'message' => 'Image deleted successfully.',
        ]);
    }

    private function syncImages(Product $product, Request $request): void
    {
        $files = $request->file('images', []);
        $urls = $request->input('image_urls', []);

        foreach ($files as $index => $file) {
            $path = $file->store('products', 'public');
            $product->images()->create([
                'url' => $path,
                'alt_text' => $request->input("image_alts.$index", $product->name),
                'is_primary' => $product->images()->count() === 0 && $index === 0,
                'sort_order' => $product->images()->count() + $index,
            ]);
        }

        foreach ($urls as $index => $url) {
            if (! $url) {
                continue;
            }

            $product->images()->create([
                'url' => $url,
                'alt_text' => $product->name,
                'is_primary' => $product->images()->count() === 0 && empty($files) && $index === 0,
                'sort_order' => $product->images()->count() + $index,
            ]);
        }
    }
}
