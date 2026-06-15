<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'sku' => strtoupper(Str::random(8)),
            'description' => fake()->paragraph(3),
            'short_description' => fake()->sentence(12),
            'price' => fake()->randomFloat(2, 8, 250),
            'compare_at_price' => fake()->optional()->randomFloat(2, 20, 320),
            'stock' => fake()->numberBetween(0, 200),
            'featured' => fake()->boolean(30),
            'is_new_arrival' => fake()->boolean(60),
            'is_active' => true,
        ];
    }
}
