<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin if it doesn't exist
        User::firstOrCreate(
            ['email' => 'admin@crm.com'], // check by email
            [
                'name' => 'Admin User',
                'password' => bcrypt('admin123'),
            ]
        );
    }
}
