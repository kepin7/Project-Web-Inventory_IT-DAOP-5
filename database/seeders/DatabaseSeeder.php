<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun Super Admin Utama
        // Login melalui Magic Link menggunakan email ini
        $superAdminEmail = 'superadmin.testing@test.com';

        User::firstOrCreate(
            ['email' => $superAdminEmail],
            [
                'name' => 'Super Admin',
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // Akun Super Admin Hizkia Kevin
        // Login melalui Magic Link menggunakan email ini
        $adminEmail = 'admin.testing@test.com';

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin',
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
