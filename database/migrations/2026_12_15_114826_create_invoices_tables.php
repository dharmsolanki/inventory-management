<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedInteger('invoice_seq');
            $table->string('invoice_no', 16);
            $table->date('invoice_date');

            // customer snapshot
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_gstin', 15)->nullable();
            $table->string('customer_state')->nullable();

            // tax mode snapshot
            $table->boolean('is_gst_invoice')->default(false);
            $table->boolean('is_igst')->default(false);

            // amounts
            $table->decimal('taxable_total', 12, 2)->default(0);
            $table->decimal('cgst_total', 12, 2)->default(0);
            $table->decimal('sgst_total', 12, 2)->default(0);
            $table->decimal('igst_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('round_off', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->string('payment_method', 20)->default('cash');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'invoice_seq']);
            $table->unique(['user_id', 'invoice_no']);
            $table->index(['user_id', 'invoice_date']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // product snapshot
            $table->string('name');
            $table->string('barcode', 50)->nullable();
            $table->string('hsn_code', 10)->nullable();
            $table->string('unit', 20)->default('pcs');

            $table->decimal('qty', 12, 3);
            $table->decimal('price', 12, 2);          // per unit, GST ke bina
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->decimal('taxable_amount', 12, 2); // qty x price
            $table->decimal('cgst', 12, 2)->default(0);
            $table->decimal('sgst', 12, 2)->default(0);
            $table->decimal('igst', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);     // taxable + tax
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};