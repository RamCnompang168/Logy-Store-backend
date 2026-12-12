<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => CategoryResource::collection(Category::withCount('products')->latest()->get())->resolve(),
        ]);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = DB::transaction(function () use ($request) {
            $category = Category::create([
                'name' => $request->validated('name'),
                'slug' => (string) Str::uuid(),
                'description' => $request->validated('description'),
                'image_url' => $request->validated('image_url'),
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => $request->integer('sort_order', 0),
            ]);

            $category->update([
                'slug' => Str::slug($request->validated('slug') ?: $request->validated('name')).'-'.$category->id,
            ]);

            return $category;
        });

        return response()->json([
            'message' => 'Category created successfully.',
            'data' => CategoryResource::make($category->fresh()),
        ], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'data' => CategoryResource::make($category->loadCount('products')),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update([
            'name' => $request->validated('name'),
            'slug' => Str::slug($request->validated('slug') ?: $request->validated('name')).'-'.$category->id,
            'description' => $request->validated('description'),
            'image_url' => $request->validated('image_url'),
            'is_active' => $request->boolean('is_active', $category->is_active),
            'sort_order' => $request->integer('sort_order', $category->sort_order),
        ]);

        return response()->json([
            'message' => 'Category updated successfully.',
            'data' => CategoryResource::make($category->fresh()->loadCount('products')),
        ]);
    }

    public function destroy(Category $category): JsonResponse
    {
        abort_if($category->products()->exists(), 422, 'Remove products from this category first.');

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully.',
        ]);
    }
}
