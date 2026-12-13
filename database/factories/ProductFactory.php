<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'DEMO-'.fake()->unique()->numerify('###'),
            'name' => fake()->words(3, true),
            'selling_price' => fake()->numberBetween(1, 50) * 1000,
            'stock' => fake()->numberBetween(10, 80),
            'minimum_stock' => 5,
            'is_active' => true,
        ];
    }

    public function lowStock(int $stock = 3): static
    {
        return $this->state(fn (): array => [
            'stock' => $stock,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
