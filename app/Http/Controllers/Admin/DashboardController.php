<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'total_users' => User::count(),
                'total_customers' => User::where('role', UserRole::Customer->value)->count(),
                'total_products' => Product::count(),
                'total_categories' => Category::count(),
                'total_orders' => Order::count(),
                'total_revenue' => (float) Order::where('status', '!=', OrderStatus::Cancelled->value)->sum('total'),
                'recent_orders' => Order::with(['user', 'items'])->latest()->take(5)->get()->map(fn (Order $order) => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->user?->name,
                    'status' => $order->status instanceof OrderStatus ? $order->status->value : $order->status,
                    'total' => (float) $order->total,
                    'created_at' => $order->created_at?->toISOString(),
                ]),
            ],
        ]);
    }
}
