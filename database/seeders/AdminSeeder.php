<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email    = config('seeding.admin_email');
        $password = config('seeding.admin_password');

        if (! $email || ! $password) {
            $this->command?->error('.env me ADMIN_EMAIL aur ADMIN_PASSWORD daalo, phir dobara chalao.');
            return;
        }

        if (strlen($password) < 8) {
            $this->command?->error('ADMIN_PASSWORD kam se kam 8 characters ka rakho.');
            return;
        }

        $admin = User::where('email', $email)->first() ?? new User();

        $admin->forceFill([
            'name'              => config('seeding.admin_name'),
            'email'             => $email,
            'password'          => Hash::make($password),
            'is_admin'          => true,
            'is_active'         => true,
            'owner_id'          => null,
            'email_verified_at' => now(),
        ])->save();

        Store::firstOrCreate(
            ['user_id' => $admin->id],
            ['name' => config('seeding.admin_store')]
        );

        $this->command?->info('Admin ready: ' . $email);
    }
}