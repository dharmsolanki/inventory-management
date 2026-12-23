<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->json('business_snapshot')->nullable();
        });

        $fields = ['name', 'phone', 'email', 'address', 'city', 'state', 'pincode', 'gstin', 'logo_path', 'invoice_footer'];

        foreach (DB::table('business_profiles')->whereNotNull('store_id')->get() as $profile) {
            DB::table('invoices')
                ->where('store_id', $profile->store_id)
                ->update(['business_snapshot' => json_encode(array_intersect_key((array) $profile, array_flip($fields)))]);
        }
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('business_snapshot');
        });
    }
};