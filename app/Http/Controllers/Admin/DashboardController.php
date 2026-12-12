<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
                'low_stock_count' => Product::where('stock', '<=', Product::LOW_STOCK)->count(),
                'low_stock_threshold' => Product::LOW_STOCK,
                'recent_orders' => Order::with('user')->latest()->take(5)->get()->map(fn (Order $order) => [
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

    public function report(Request $request): JsonResponse
    {
        $period = $request->validate(['period' => ['sometimes', 'in:week,month,quarter,year']])['period'] ?? 'week';
        $end = now()->toImmutable();
        $start = match ($period) {
            'month' => $end->subMonthNoOverflow(),
            'quarter' => $end->subMonthsNoOverflow(3),
            'year' => $end->subYearNoOverflow(),
            default => $end->subWeek(),
        };
        $range = [$start, $end];
        $orders = Order::where(function ($query) use ($range) {
            $query->whereBetween('placed_at', $range)
                ->orWhere(fn ($legacy) => $legacy->whereNull('placed_at')->whereBetween('created_at', $range));
        });
        $sales = (clone $orders)->where('status', '!=', OrderStatus::Cancelled->value);
        $items = OrderItem::whereIn('order_id', (clone $sales)->select('id'));
        $topProducts = (clone $items)->selectRaw('product_name, SUM(quantity) as units, SUM(line_total) as sales')
            ->groupBy('product_name')->orderByDesc('units')->orderBy('product_name')->limit(10)->get();

        return response()->json(['data' => [
            'from' => $start->toISOString(),
            'to' => $end->toISOString(),
            'orders' => (clone $orders)->count(),
            'sales' => (float) (clone $sales)->sum('subtotal'),
            'units' => (int) (clone $items)->sum('quantity'),
            'new_customers' => User::where('role', UserRole::Customer->value)->whereBetween('created_at', $range)->count(),
            'products_added' => Product::whereBetween('created_at', $range)->count(),
            'categories_added' => Category::whereBetween('created_at', $range)->count(),
            'by_status' => (clone $orders)->toBase()->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status'),
            'top_products' => $topProducts,
        ]]);
    }
}
