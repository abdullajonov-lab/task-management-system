<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'username' => 'admin',
                'email' => 'admin@company.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
            ],
            [
                'username' => 'manager1',
                'email' => 'manager@company.com',
                'password' => Hash::make('password'),
                'role' => 'manager',
                'status' => 'active',
            ],
            [
                'username' => 'john_doe',
                'email' => 'john@company.com',
                'password' => Hash::make('password'),
                'role' => 'user',
                'status' => 'active',
            ],
            [
                'username' => 'jane_smith',
                'email' => 'jane@company.com',
                'password' => Hash::make('password'),
                'role' => null,
                'status' => 'pending',
            ],
            [
                'username' => 'bob',
                'email' => 'bob@company.com',
                'password' => Hash::make('password'),
                'role' => 'user',
                'status' => 'active',
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }
    }
}
