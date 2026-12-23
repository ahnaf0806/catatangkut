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
                'name' => 'Administrator',
                'email' => 'admin@dishub.surakarta',
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD')),
                'role' => 'admin',
            ],
            [
                'name' => 'Petugas Lapangan',
                'email' => 'petugas@dishub.surakarta',
                'password' => Hash::make(env('SEED_PETUGAS_PASSWORD')),
                'role' => 'petugas',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }

        $this->command->info('UserSeeder selesai: akun dibuat/diperbarui (password dari env SEED_*).');
    }
}
