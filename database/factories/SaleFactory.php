<?php

namespace Database\Factories;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sale> */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transaction_number' => 'DEMO-TRX-'.fake()->unique()->numerify('######'),
            'sale_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'total' => fake()->numberBetween(5, 200) * 1000,
            'cancelled_at' => null,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'cancelled_at' => now(),
        ]);
    }
}
