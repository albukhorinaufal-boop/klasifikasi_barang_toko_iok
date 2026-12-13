<?php

namespace Database\Factories;

use App\Enums\ClusterLabel;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClusteringResult> */
class ClusteringResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clustering_run_id' => ClusteringRun::factory(),
            'product_id' => Product::factory(),
            'total_quantity' => fake()->numberBetween(10, 500),
            'frequency' => fake()->numberBetween(5, 200),
            'revenue' => fake()->numberBetween(50, 5000) * 1000,
            'normalized_values' => [0.5, 0.5, 0.5],
            'cluster' => 1,
            'label' => ClusterLabel::Medium,
            'is_valid' => null,
        ];
    }
}
