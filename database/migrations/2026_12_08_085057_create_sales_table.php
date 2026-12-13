<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_number', 60)->unique();
            $table->date('sale_date');
            $table->unsignedBigInteger('total');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['cancelled_at', 'sale_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
