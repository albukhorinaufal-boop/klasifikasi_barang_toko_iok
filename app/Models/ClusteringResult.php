<?php

namespace App\Models;

use App\Enums\ClusterLabel;
use Database\Factories\ClusteringResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'clustering_run_id',
    'product_id',
    'total_quantity',
    'frequency',
    'revenue',
    'normalized_values',
    'cluster',
    'label',
    'is_valid',
])]
class ClusteringResult extends Model
{
    /** @use HasFactory<ClusteringResultFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'total_quantity' => 'integer',
            'frequency' => 'integer',
            'revenue' => 'integer',
            'normalized_values' => 'array',
            'cluster' => 'integer',
            'label' => ClusterLabel::class,
            'is_valid' => 'boolean',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ClusteringRun::class, 'clustering_run_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
