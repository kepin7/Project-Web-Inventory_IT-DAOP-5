<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'superadmin.testing@test.com'],
            [
                'name' => 'Super Admin',
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin.testing@test.com'],
            [
                'name' => 'Admin',
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
