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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['category', 'images'])->when($request->boolean('low_stock'), fn ($query) => $query->where('stock', '<=', Product::LOW_STOCK))
            ->latest('id')->paginate(12);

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
        $product = $this->saveProduct($request, new Product);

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
        $this->saveProduct($request, $product);

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => ProductResource::make($product->fresh(['category', 'images'])),
        ]);
    }

    public function restock(Request $request, Product $product): JsonResponse
    {
        $quantity = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:2147483647']])['quantity'];
        $updated = Product::whereKey($product->id)->where('stock', '<=', 2147483647 - $quantity)
            ->increment('stock', $quantity);
        abort_unless($updated, 422, 'The resulting quantity is too large.');

        return response()->json(['data' => ProductResource::make($product->fresh(['category', 'images']))]);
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

    private function saveProduct(ProductRequest $request, Product $product): Product
    {
        $storedPaths = [];
        try {
            return DB::transaction(function () use ($request, $product, &$storedPaths) {
                if ($product->exists) {
                    $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                    abort_if($request->has('expected_stock') && $request->integer('expected_stock') !== $product->stock,
                        409, 'Stock changed while you were editing. Reopen this product to review the current quantity.');
                }
                $product->fill($request->safe()->except(['slug', 'images', 'image_urls', 'expected_stock']));
                $slug = Str::slug($request->validated('slug') ?: $product->name);
                if (! $product->exists) {
                    $product->slug = (string) Str::uuid();
                    $product->is_active = $request->boolean('is_active', true);
                    $product->is_new_arrival = $request->boolean('is_new_arrival', true);
                    $product->save();
                }
                $product->slug = $slug.'-'.$product->id;
                $product->save();
                $position = (int) $product->images()->max('sort_order');
                $primary = ! $product->images()->exists();
                $images = [];
                foreach ($request->file('images', []) as $index => $file) {
                    $path = $file->store('products', 'public');
                    abort_unless($path, 503, 'The product photo could not be saved.');
                    $storedPaths[] = $path;
                    $images[] = ['url' => $path, 'alt_text' => $request->input("image_alts.$index", $product->name)];
                }
                foreach (array_filter($request->input('image_urls', [])) as $url) {
                    $images[] = ['url' => $url, 'alt_text' => $product->name];
                }
                foreach ($images as $image) {
                    $product->images()->create($image + ['is_primary' => $primary, 'sort_order' => ++$position]);
                    $primary = false;
                }

                return $product;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }
    }
}
