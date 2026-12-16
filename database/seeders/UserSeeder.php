<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed accounts for all 4 built-in roles (Super Admin, Manajer, Staf Gudang, Auditor).
     */
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'superadmin@inventory.test',
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => 'Admin@12345',
                'role' => 'Super Admin',
            ],
            [
                'email' => 'manajer@inventory.test',
                'name' => 'Hendra Wijaya',
                'username' => 'manajer',
                'password' => 'Password123!',
                'role' => 'Manajer',
            ],
            [
                'email' => 'staf@inventory.test',
                'name' => 'Sari Dewi Lestari',
                'username' => 'stafgudang',
                'password' => 'Password123!',
                'role' => 'Staf Gudang',
            ],
            [
                'email' => 'auditor@inventory.test',
                'name' => 'Dimas Anggara',
                'username' => 'auditor',
                'password' => 'Password123!',
                'role' => 'Auditor',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'password' => Hash::make($account['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$account['role']]);
        }
    }
}
