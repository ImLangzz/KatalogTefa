<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'store_name' => fake()->company(),
            'name' => fake()->words(3, true),
            'category' => fake()->word(),
            'description' => fake()->paragraph(),
            'price' => null,
            'price_unit' => null,
            'address' => fake()->address(),
            'images' => [],
            'status' => 'published',
        ];
    }
}
