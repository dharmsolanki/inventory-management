<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('purchase_seq');
            $table->string('purchase_no', 12);
            $table->date('purchase_date');
            $table->string('supplier_name', 150)->nullable();
            $table->string('bill_no', 50)->nullable();
            $table->string('notes')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'purchase_seq']);
            $table->index(['user_id', 'purchase_date']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('unit', 20)->default('pcs');
            $table->decimal('qty', 12, 3);
            $table->decimal('rate', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};