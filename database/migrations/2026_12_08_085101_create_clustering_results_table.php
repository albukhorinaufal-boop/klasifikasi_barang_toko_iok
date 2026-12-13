<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clustering_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('total_quantity');
            $table->unsignedInteger('frequency');
            $table->unsignedBigInteger('revenue');
            $table->json('normalized_values');
            $table->unsignedTinyInteger('cluster');
            $table->string('label', 20);
            $table->boolean('is_valid')->nullable();
            $table->timestamps();

            $table->unique(['clustering_run_id', 'product_id']);
            $table->index(['clustering_run_id', 'label']);
            $table->index(['clustering_run_id', 'is_valid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_results');
    }
};
