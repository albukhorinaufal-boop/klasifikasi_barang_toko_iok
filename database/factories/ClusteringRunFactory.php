<?php

namespace Database\Factories;

use App\Models\ClusteringRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClusteringRun> */
class ClusteringRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'start_date' => now()->subMonths(3)->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'k' => 3,
            'iterations' => fake()->numberBetween(3, 15),
            'scaling_params' => [
                'total_quantity' => ['min' => 0.0, 'max' => 6.0],
                'frequency' => ['min' => 0.0, 'max' => 5.0],
                'revenue' => ['min' => 8.0, 'max' => 16.0],
            ],
            'centroids' => [
                ['cluster' => 0, 'label' => 'Slow Moving', 'coordinates' => [0.2, 0.2, 0.2], 'mean_score' => 0.2],
                ['cluster' => 1, 'label' => 'Medium Moving', 'coordinates' => [0.5, 0.5, 0.5], 'mean_score' => 0.5],
                ['cluster' => 2, 'label' => 'Fast Moving', 'coordinates' => [0.8, 0.8, 0.8], 'mean_score' => 0.8],
            ],
        ];
    }
}
