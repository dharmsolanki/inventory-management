<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('plan', 20);
            $table->string('period', 10);
            $table->unsignedInteger('amount'); // paise
            $table->string('order_id')->unique();
            $table->string('payment_id')->nullable()->unique();
            $table->string('status', 20)->default('created');
            $table->date('valid_till')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};