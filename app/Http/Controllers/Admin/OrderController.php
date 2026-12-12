<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::with(['user', 'address', 'items.product.images'])
            ->latest()
            ->paginate(12);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json([
            'data' => OrderResource::make($order->load(['user', 'address', 'items.product.images'])),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        if ($request->validated('status') === OrderStatus::Cancelled->value) {
            return $this->cancel($order);
        }

        DB::transaction(function () use ($order, $request) {
            $current = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if($current->status === OrderStatus::Cancelled, 422, 'A cancelled order cannot be reopened.');
            $current->update(['status' => $request->validated('status')]);
        });

        return response()->json([
            'message' => 'Order status updated successfully.',
            'data' => OrderResource::make($order->fresh(['user', 'address', 'items.product.images'])),
        ]);
    }

    public function cancel(Order $order): JsonResponse
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== OrderStatus::Cancelled) {
                foreach ($order->items as $item) {
                    $item->product()->increment('stock', $item->quantity);
                }
            }

            $order->update([
                'status' => OrderStatus::Cancelled->value,
                'cancelled_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Order cancelled successfully.',
            'data' => OrderResource::make($order->fresh(['user', 'address', 'items.product.images'])),
        ]);
    }
}
