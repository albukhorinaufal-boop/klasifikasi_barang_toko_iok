<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockEntry> */
class StockEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'entry_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'quantity' => fake()->numberBetween(5, 50),
            'note' => fake()->optional()->sentence(4),
        ];
    }
}
