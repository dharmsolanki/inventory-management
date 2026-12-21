<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $dataTables = ['business_profiles', 'products', 'customers', 'invoices', 'purchases'];

    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('is_admin')->constrained('users')->cascadeOnDelete();
            $table->foreignId('store_id')->nullable()->after('owner_id')->constrained('stores')->nullOnDelete();
        });

        foreach ($this->dataTables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('store_id')->nullable()->after('user_id')->constrained('stores')->nullOnDelete();
            });
        }

        foreach (['invoices', 'purchases'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('store_id')->constrained('users')->nullOnDelete();
            });
        }

        // purana data: har owner ka ek default store
        $owners = DB::table('users')->whereNull('owner_id')->get(['id', 'name']);

        foreach ($owners as $u) {
            $profileName = DB::table('business_profiles')->where('user_id', $u->id)->value('name');

            $storeId = DB::table('stores')->insertGetId([
                'user_id'    => $u->id,
                'name'       => $profileName ?: $u->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($this->dataTables as $name) {
                DB::table($name)->where('user_id', $u->id)->update(['store_id' => $storeId]);
            }
        }

        // unique rules ab store ke hisaab se
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->index('user_id');
        });
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->unique('store_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'sku']);
            $table->unique(['store_id', 'sku']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'invoice_seq']);
            $table->dropUnique(['user_id', 'invoice_no']);
            $table->unique(['store_id', 'invoice_seq']);
            $table->unique(['store_id', 'invoice_no']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'purchase_seq']);
            $table->unique(['store_id', 'purchase_seq']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Ye migration wapas nahi hoti. Backup se restore karo.');
    }
};