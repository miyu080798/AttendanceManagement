<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 管理者の登録
        User::factory()->create([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'admin_status' => true,
            'email_verified_at' => now(),
        ]);

        // 一般ユーザーの登録
        for ($i = 1; $i <= 5; $i++) {
            User::factory()->create([
                'name' => 'テストユーザー' . $i,
                'email' => 'user' . $i . '@example.com',
                'password' => Hash::make('password123'),
                'admin_status' => false,
                'email_verified_at' => now(),
            ]);
        }
    }
}