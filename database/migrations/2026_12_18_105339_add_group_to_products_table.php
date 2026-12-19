<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('group_name', 100)->nullable()->after('name');
            $table->string('variant_label', 100)->nullable()->after('group_name');
            $table->index(['user_id', 'group_name']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'group_name']);
            $table->dropColumn(['group_name', 'variant_label']);
        });
    }
};
