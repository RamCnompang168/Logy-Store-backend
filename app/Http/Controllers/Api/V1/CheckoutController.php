<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = Cart::resolveForUser($user);
        $shippingFee = 3.99;

        $order = DB::transaction(function () use ($request, $user, $cart, $shippingFee) {
            Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $items = $cart->items()->with('product')->orderBy('product_id')->lockForUpdate()->get();
            abort_if($items->isEmpty(), 422, 'Your cart is empty.');
            $address = $this->resolveAddress($request);

            foreach ($items as $item) {
                $reserved = $item->product()->visible()->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity);
                abort_unless($reserved, 422, "Not enough stock for {$item->product->name}.");
            }

            $subtotal = $items->sum(fn ($item) => $item->quantity * $item->unit_price);
            $total = $subtotal + $shippingFee;

            $order = Order::create([
                'user_id' => $user->id,
                'address_id' => $address?->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => OrderStatus::Pending->value,
                'payment_method' => PaymentMethod::CashOnDelivery->value,
                'payment_status' => PaymentStatus::Pending->value,
                'payment_meta' => null,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'notes' => $request->validated('notes'),
                'shipping_name' => $address?->full_name ?? $request->validated('full_name'),
                'shipping_phone' => $address?->phone ?? $request->validated('phone'),
                'shipping_line1' => $address?->line1 ?? $request->validated('line1'),
                'shipping_line2' => $address?->line2 ?? $request->validated('line2'),
                'shipping_city' => $address?->city ?? $request->validated('city'),
                'shipping_state' => $address?->state ?? $request->validated('state'),
                'shipping_postal_code' => $address?->postal_code ?? $request->validated('postal_code'),
                'shipping_country' => $address?->country ?? $request->validated('country'),
                'placed_at' => now(),
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'product_sku' => $item->product->sku,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->unit_price * $item->quantity,
                ]);
            }

            $cart->items()->whereKey($items->modelKeys())->delete();

            return $order;
        });

        $order->load(['items.product.images', 'address', 'user']);

        return response()->json([
            'message' => 'Order placed successfully. Cash on Delivery selected.',
            'data' => OrderResource::make($order),
        ], 201);
    }

    private function resolveAddress(PlaceOrderRequest $request): ?Address
    {
        if ($request->filled('address_id')) {
            return $request->user()->addresses()->findOrFail($request->validated('address_id'));
        }

        $data = [
            'user_id' => $request->user()->id,
            'label' => $request->validated('label'),
            'full_name' => $request->validated('full_name'),
            'phone' => $request->validated('phone'),
            'line1' => $request->validated('line1'),
            'line2' => $request->validated('line2'),
            'city' => $request->validated('city'),
            'state' => $request->validated('state'),
            'postal_code' => $request->validated('postal_code'),
            'country' => $request->validated('country'),
        ];

        if ($request->boolean('save_address')) {
            return Address::create($data + ['is_default' => false]);
        }

        return Address::make($data);
    }
}
