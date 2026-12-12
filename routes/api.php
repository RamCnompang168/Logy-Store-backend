<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\WishlistController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'message' => 'Logy Store API is running.',
    ]));

    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category:slug}', [CategoryController::class, 'show']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product:slug}', [ProductController::class, 'show']);

    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::middleware('active.user')->group(function () {
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/auth/me', [AuthController::class, 'me']);

            Route::get('/profile', [AuthController::class, 'me']);
            Route::patch('/profile', [AuthController::class, 'updateProfile']);

            Route::get('/addresses', [AddressController::class, 'index']);
            Route::post('/addresses', [AddressController::class, 'store']);
            Route::patch('/addresses/{address}', [AddressController::class, 'update']);
            Route::delete('/addresses/{address}', [AddressController::class, 'destroy']);

            Route::get('/cart', [CartController::class, 'show']);
            Route::post('/cart/items', [CartController::class, 'store']);
            Route::patch('/cart/items/{cartItem}', [CartController::class, 'update']);
            Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy']);
            Route::delete('/cart', [CartController::class, 'clear']);

            Route::get('/wishlist', [WishlistController::class, 'index']);
            Route::post('/wishlist', [WishlistController::class, 'store']);
            Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy']);

            Route::get('/orders', [OrderController::class, 'index']);
            Route::get('/orders/{order:order_number}', [OrderController::class, 'show']);
            Route::post('/checkout/place-order', [CheckoutController::class, 'store']);
        });
    });

    Route::middleware(['auth:sanctum', 'active.user', 'role:admin,staff'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::get('/reports', [DashboardController::class, 'report']);
        Route::post('/products/{product}/restock', [AdminProductController::class, 'restock']);
        Route::apiResource('products', AdminProductController::class)->except('destroy');
        Route::apiResource('categories', AdminCategoryController::class)->except('destroy');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);
            Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);
            Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole']);
            Route::post('/products/{product}/images', [AdminProductController::class, 'uploadImage']);
            Route::delete('/products/{product}/images/{productImage}', [AdminProductController::class, 'destroyImage']);

            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/{order:order_number}', [AdminOrderController::class, 'show']);
            Route::patch('/orders/{order:order_number}/status', [AdminOrderController::class, 'updateStatus']);
            Route::post('/orders/{order:order_number}/cancel', [AdminOrderController::class, 'cancel']);

            Route::get('/users', [AdminUserController::class, 'index']);
            Route::patch('/users/{user}/disable', [AdminUserController::class, 'disable']);
            Route::patch('/users/{user}/enable', [AdminUserController::class, 'enable']);
        });
    });
});
