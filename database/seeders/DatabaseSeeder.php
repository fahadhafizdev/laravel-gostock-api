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
        User::updateOrCreate(['email' => 'headadmin@example.com'], [
            'name' => 'Head Admin',
            'password' => 'password123',
            'role' => User::ROLE_HEAD_ADMIN,
            'is_active' => true,
            'must_change_password' => true,
        ]);
    }
}
