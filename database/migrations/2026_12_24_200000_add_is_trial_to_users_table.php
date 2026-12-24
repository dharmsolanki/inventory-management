<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_trial')->default(false);
        });

        // pehle se trial pe chal rahe users
        DB::table('users')
            ->where('is_admin', false)
            ->whereNull('owner_id')
            ->whereBetween('valid_till', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->whereNotIn('id', DB::table('payments')->where('status', 'paid')->select('user_id'))
            ->update(['is_trial' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_trial');
        });
    }
};