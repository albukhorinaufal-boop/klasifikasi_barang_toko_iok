<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->date('entry_date')->index();
            $table->unsignedInteger('quantity');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_entries');
    }
};
