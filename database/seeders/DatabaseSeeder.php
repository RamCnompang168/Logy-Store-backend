<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists() || Product::exists() || Category::exists() || Order::exists()) {
            $this->command?->info('Demo data skipped because this store already contains records.');

            return;
        }

        DB::transaction(fn () => $this->seedStore());
    }

    private function seedStore(): void
    {
        User::factory()->admin()->create([
            'password' => 'password',
        ]);

        $customers = collect([
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '+855 10 000 001',
                'role' => UserRole::Customer->value,
                'password' => 'password',
            ]),
        ])->merge(User::factory()
            ->count(3)
            ->create([
                'role' => UserRole::Customer->value,
                'password' => 'password',
            ]));

        $categories = collect([
            ['name' => 'Smartphones', 'description' => 'Latest phones and everyday essentials.'],
            ['name' => 'Laptops', 'description' => 'Portable workhorses for study, gaming, and business.'],
            ['name' => 'Audio', 'description' => 'Headphones, speakers, and audio gear.'],
            ['name' => 'Fashion', 'description' => 'Clean essentials for work and weekends.'],
            ['name' => 'Home & Living', 'description' => 'Simple upgrades for a more comfortable home.'],
            ['name' => 'Accessories', 'description' => 'Chargers, cables, bags, and other add-ons.'],
        ])->map(function (array $category, int $index) {
            return Category::create([
                'name' => $category['name'],
                'slug' => Str::slug($category['name']).'-'.($index + 1),
                'description' => $category['description'],
                'image_url' => $this->categoryImage($index),
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        });

        $products = collect([
            ['category' => 'Smartphones', 'name' => 'Logy Nova X', 'description' => 'A phone for maps, messages, and a camera roll full of weekend plans.', 'sku' => 'LGY-NOVAX', 'price' => 499.00, 'compare' => 559.00, 'stock' => 48, 'featured' => true, 'new' => true],
            ['category' => 'Smartphones', 'name' => 'Logy Pulse 12', 'description' => 'For the commute, the group chat, and everything in between.', 'sku' => 'LGY-PULSE12', 'price' => 699.00, 'compare' => 759.00, 'stock' => 28, 'featured' => true, 'new' => true],
            ['category' => 'Laptops', 'name' => 'Logy AirBook 14', 'description' => 'A 14-inch laptop for desks that change from one day to the next.', 'sku' => 'LGY-AIR14', 'price' => 899.00, 'compare' => 999.00, 'stock' => 19, 'featured' => true, 'new' => false],
            ['category' => 'Laptops', 'name' => 'Logy ProBook 16', 'description' => 'A 16-inch screen with room for your notes alongside your work.', 'sku' => 'LGY-PRO16', 'price' => 1199.00, 'compare' => 1299.00, 'stock' => 11, 'featured' => true, 'new' => true],
            ['category' => 'Audio', 'name' => 'Logy Wave ANC', 'description' => 'Over-ear headphones for a quiet start to the day.', 'sku' => 'LGY-WAVEANC', 'price' => 129.00, 'compare' => 159.00, 'stock' => 84, 'featured' => false, 'new' => true],
            ['category' => 'Audio', 'name' => 'Logy Bass Pods', 'description' => 'Small earbuds for the walk from the front door to the bus stop.', 'sku' => 'LGY-BASSPODS', 'price' => 89.00, 'compare' => 109.00, 'stock' => 67, 'featured' => true, 'new' => true],
            ['category' => 'Fashion', 'name' => 'Urban Cotton Tee', 'description' => 'A cotton tee to wear on its own or under your favorite jacket.', 'sku' => 'LGY-TEE01', 'price' => 24.00, 'compare' => 32.00, 'stock' => 140, 'featured' => false, 'new' => true],
            ['category' => 'Fashion', 'name' => 'City Runner Jacket', 'description' => 'An extra layer for early starts and evenings out.', 'sku' => 'LGY-JKT01', 'price' => 84.00, 'compare' => 110.00, 'stock' => 39, 'featured' => false, 'new' => true],
            ['category' => 'Home & Living', 'name' => 'Aura Desk Lamp', 'description' => 'A desk lamp for the reading corner or the home office.', 'sku' => 'LGY-LAMP01', 'price' => 35.00, 'compare' => 45.00, 'stock' => 72, 'featured' => true, 'new' => false],
            ['category' => 'Accessories', 'name' => 'FastCharge 65W', 'description' => 'A 65W charger to keep in your work bag.', 'sku' => 'LGY-CHG65', 'price' => 29.00, 'compare' => 39.00, 'stock' => 102, 'featured' => true, 'new' => true],
        ])->map(function (array $product, int $index) use ($categories) {
            $category = $categories->firstWhere('name', $product['category']);

            $created = Product::create([
                'category_id' => $category->id,
                'name' => $product['name'],
                'slug' => Str::slug($product['name']).'-'.($index + 1),
                'sku' => $product['sku'],
                'description' => $product['description'],
                'short_description' => $product['description'],
                'price' => $product['price'],
                'compare_at_price' => $product['compare'],
                'stock' => $product['stock'],
                'featured' => $product['featured'],
                'is_new_arrival' => $product['new'],
                'is_active' => true,
            ]);

            ProductImage::create([
                'product_id' => $created->id,
                'url' => $this->productImage($index),
                'alt_text' => $created->name,
                'is_primary' => true,
                'sort_order' => 0,
            ]);

            return $created;
        });

        $primaryCustomer = $customers->first();

        Address::factory()->count(2)->create([
            'user_id' => $primaryCustomer->id,
        ])->each(function (Address $address, int $index) {
            $address->update(['is_default' => $index === 0]);
        });

        $cart = Cart::resolveForUser($primaryCustomer);
        $products->take(3)->each(function (Product $product, int $index) use ($cart) {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => $index + 1,
                'unit_price' => $product->price,
            ]);
        });

        $products->skip(2)->take(3)->each(function (Product $product) use ($primaryCustomer) {
            Wishlist::firstOrCreate([
                'user_id' => $primaryCustomer->id,
                'product_id' => $product->id,
            ]);
        });

        $address = $primaryCustomer->addresses()->default()->first() ?? $primaryCustomer->addresses()->first();

        $order = Order::create([
            'user_id' => $primaryCustomer->id,
            'address_id' => $address?->id,
            'order_number' => Order::generateOrderNumber(),
            'status' => OrderStatus::Processing->value,
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'payment_status' => PaymentStatus::Pending->value,
            'payment_meta' => null,
            'subtotal' => $products[0]->price + 2 * $products[1]->price,
            'shipping_fee' => 3.99,
            'total' => $products[0]->price + 2 * $products[1]->price + 3.99,
            'notes' => 'Please call on arrival.',
            'shipping_name' => $address?->full_name ?? $primaryCustomer->name,
            'shipping_phone' => $address?->phone ?? $primaryCustomer->phone,
            'shipping_line1' => $address?->line1 ?? 'Sample Street 12',
            'shipping_line2' => $address?->line2,
            'shipping_city' => $address?->city ?? 'Phnom Penh',
            'shipping_state' => $address?->state ?? 'Phnom Penh',
            'shipping_postal_code' => $address?->postal_code ?? '12000',
            'shipping_country' => $address?->country ?? 'Cambodia',
            'placed_at' => now()->subDays(2),
        ]);

        $orderProducts = $products->take(2)->values();
        foreach ($orderProducts as $index => $product) {
            $qty = $index === 0 ? 1 : 2;

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'unit_price' => $product->price,
                'quantity' => $qty,
                'line_total' => $product->price * $qty,
            ]);
        }

    }

    private function categoryImage(int $index): string
    {
        return match ($index) {
            0 => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=80',
            1 => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80',
            2 => 'https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=900&q=80',
            3 => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
            4 => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',
            default => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&q=80',
        };
    }

    private function productImage(int $index): string
    {
        $images = [
            'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1606220945770-b5b6c2c55bf1?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?auto=format&fit=crop&w=900&q=80',
        ];

        return $images[$index % count($images)];
    }
}
