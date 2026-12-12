<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_catalog_entries_receive_stock_and_view_alerts(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Staff]));
        $category = $this->postJson('/api/v1/admin/categories', ['name' => 'Lighting'])->assertCreated()->json('data.id');
        $fields = ['name' => 'Bedside light', 'category_id' => $category, 'price' => '14.95', 'stock' => '5',
            'featured' => '0', 'is_new_arrival' => '1', 'is_active' => '1'];
        $id = $this->post('/api/v1/admin/products', $fields, ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.low_stock', true)->json('data.id');
        $this->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.low_stock_count', 1);
        $this->getJson('/api/v1/admin/products?low_stock=1')->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/admin/products/$id/restock", ['quantity' => -1])->assertUnprocessable();
        $this->postJson("/api/v1/admin/products/$id/restock", ['quantity' => 4])->assertOk()
            ->assertJsonPath('data.stock', 9)->assertJsonPath('data.low_stock', false);
        $this->patchJson("/api/v1/admin/products/$id", array_merge($fields, ['stock' => 2, 'expected_stock' => 5]))
            ->assertConflict();
        unset($fields['stock']);
        $this->patchJson("/api/v1/admin/products/$id", $fields)->assertOk()->assertJsonPath('data.stock', 9);
        $this->getJson('/api/v1/admin/products?low_stock=1')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/reports')->assertOk();
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->deleteJson("/api/v1/admin/products/$id")->assertForbidden();
    }

    public function test_admin_can_grant_staff_access_and_customers_cannot_access_store_tools(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Lighting'])->assertForbidden();
        $this->patchJson("/api/v1/admin/users/{$customer->id}/role", ['role' => 'staff'])->assertForbidden();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->patchJson("/api/v1/admin/users/{$customer->id}/role", ['role' => 'staff'])
            ->assertOk()->assertJsonPath('data.role', 'staff');
    }

    public function test_reports_use_order_dates_and_exclude_cancelled_sales_and_units(): void
    {
        $this->freezeTime();
        $this->seed();
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
        $order = Order::firstOrFail();
        $order->update(['placed_at' => now()->subDays(40)]);
        foreach (['week', 'month'] as $period) {
            $this->getJson('/api/v1/admin/reports?period='.$period)->assertOk()->assertJsonPath('data.orders', 0);
        }
        foreach (['quarter', 'year'] as $period) {
            $this->getJson('/api/v1/admin/reports?period='.$period)->assertOk()->assertJsonPath('data.orders', 1)
                ->assertJsonPath('data.units', 3)->assertJsonPath('data.sales', (int) $order->subtotal)
                ->assertJsonPath('data.top_products.0.units', 2);
        }
        $this->getJson('/api/v1/admin/reports?period=invalid')->assertUnprocessable();
        $item = $order->items()->firstOrFail();
        $stock = $item->product->stock;
        $path = '/api/v1/admin/orders/'.$order->order_number;
        $this->patchJson($path.'/status', ['status' => 'cancelled'])->assertOk();
        $this->postJson($path.'/cancel')->assertOk();
        $this->assertSame($stock + $item->quantity, $item->product->fresh()->stock);
        $this->patchJson($path.'/status', ['status' => 'pending'])->assertUnprocessable();
        $this->getJson('/api/v1/admin/reports?period=quarter')->assertJsonPath('data.orders', 1)
            ->assertJsonPath('data.units', 0)->assertJsonPath('data.sales', 0)
            ->assertJsonPath('data.by_status.cancelled', 1)->assertJsonCount(0, 'data.top_products');
    }

    public function test_checkout_reserves_stock_once_and_rolls_back_if_an_item_is_unavailable(): void
    {
        $this->seed();
        $customer = User::where('email', 'test@example.com')->firstOrFail();
        Sanctum::actingAs($customer);
        $items = $customer->carts()->firstOrFail()->items()->orderBy('product_id')->get();
        $first = $items->first();
        $before = $first->product->stock;
        $last = $items->last();
        $last->product->update(['stock' => 0]);
        $payload = ['address_id' => $customer->addresses()->firstOrFail()->id];
        $this->postJson('/api/v1/checkout/place-order', $payload)->assertUnprocessable();
        $this->assertSame($before, $first->product->fresh()->stock);
        $last->product->update(['stock' => $last->quantity]);
        $this->postJson('/api/v1/checkout/place-order', $payload)->assertCreated();
        $this->assertSame($before - $first->quantity, $first->product->fresh()->stock);
        $this->postJson('/api/v1/checkout/place-order', $payload)->assertUnprocessable();
        $this->assertSame(0, Product::findOrFail($last->product_id)->stock);
    }
}
