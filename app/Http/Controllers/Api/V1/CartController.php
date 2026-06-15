<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);

        $cart->load(['items.product.category', 'items.product.images']);

        return response()->json([
            'data' => CartResource::make($cart),
        ]);
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        $product = Product::visible()->findOrFail($request->validated('product_id'));
        $quantity = (int) $request->validated('quantity', 1);

        abort_if($product->stock < $quantity, 422, 'Insufficient stock for this product.');

        $cart = $this->resolveCart($request);

        $item = DB::transaction(function () use ($cart, $product, $quantity) {
            $item = CartItem::firstOrNew([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
            ]);

            $newQuantity = ($item->exists ? $item->quantity : 0) + $quantity;
            abort_if($product->stock < $newQuantity, 422, 'Insufficient stock for this product.');

            $item->quantity = $newQuantity;
            $item->unit_price = $product->price;
            $item->save();

            return $item->fresh('product');
        });

        return response()->json([
            'message' => 'Added to cart.',
            'data' => CartResource::make($cart->fresh(['items.product.category', 'items.product.images'])),
            'item' => $item,
        ], 201);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartItem($request, $cartItem);

        abort_if($cartItem->product->stock < $request->validated('quantity'), 422, 'Insufficient stock for this product.');

        $cartItem->update($request->validated());

        return response()->json([
            'message' => 'Cart item updated.',
            'data' => CartResource::make($this->resolveCart($request)->fresh(['items.product.category', 'items.product.images'])),
        ]);
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartItem($request, $cartItem);
        $cartItem->delete();

        return response()->json([
            'message' => 'Item removed from cart.',
            'data' => CartResource::make($this->resolveCart($request)->fresh(['items.product.category', 'items.product.images'])),
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $cart->items()->delete();

        return response()->json([
            'message' => 'Cart cleared.',
            'data' => CartResource::make($cart->fresh(['items.product.category', 'items.product.images'])),
        ]);
    }

    private function resolveCart(Request $request): Cart
    {
        return Cart::resolveForUser($request->user());
    }

    private function authorizeCartItem(Request $request, CartItem $cartItem): void
    {
        abort_unless($cartItem->cart->user_id === $request->user()->id, 403, 'This cart item does not belong to you.');
    }
}
