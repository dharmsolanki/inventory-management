<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('bill_discount_type', 10)->nullable()->after('discount_total');
            $table->decimal('bill_discount_value', 12, 2)->default(0)->after('bill_discount_type');
            $table->decimal('bill_discount_amount', 12, 2)->default(0)->after('bill_discount_value');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('bill_discount_share', 12, 2)->default(0)->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('bill_discount_share');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['bill_discount_type', 'bill_discount_value', 'bill_discount_amount']);
        });
    }
};
