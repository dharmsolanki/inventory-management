<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // opening, in, sale, adjust
            $table->decimal('qty', 12, 3);            // + in, - out
            $table->decimal('balance_after', 12, 3);
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->string('note')->nullable();
            $table->nullableMorphs('reference');      // invoice later
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};