<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            User::factory()->create([
                'name' => 'ユーザー' . $i,
                'email' => 'user' . $i . '@example.com',
                'password' => Hash::make('password'),
                'admin_status' => $i === 3,
                'email_verified_at' => now(),
            ]);
        }
    }
}