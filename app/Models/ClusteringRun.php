<?php

namespace App\Models;

use Database\Factories\ClusteringRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['start_date', 'end_date', 'k', 'iterations', 'scaling_params', 'centroids'])]
class ClusteringRun extends Model
{
    /** @use HasFactory<ClusteringRunFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'k' => 'integer',
            'iterations' => 'integer',
            'scaling_params' => 'array',
            'centroids' => 'array',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(ClusteringResult::class);
    }
}
