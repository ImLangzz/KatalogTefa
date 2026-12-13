<?php

namespace Database\Factories;

use App\Models\ProductRestorationRequest;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductRestorationRequest>
 */
class ProductRestorationRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'request_letter' => fake()->paragraph(),
            'restoration_terms' => fake()->paragraph(),
            'status' => 'pending',
            'admin_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
