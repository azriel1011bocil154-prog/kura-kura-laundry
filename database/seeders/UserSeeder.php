<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seeder untuk membuat akun awal Owner dan Admin Kura Kura Laundry.
     */
    public function run(): void
    {
        // 1. Akun Owner (Pemilik Usaha - Akses Penuh)
        User::updateOrCreate(
            ['email' => 'owner@kurakuralaundry.com'],
            [
                'name' => 'Budi Santoso (Owner)',
                'role' => 'owner',
                'phone' => '081234567890',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Akun Admin Operasional (Kasir / Staf Operasional)
        User::updateOrCreate(
            ['email' => 'admin@kurakuralaundry.com'],
            [
                'name' => 'Siti Aminah (Admin)',
                'role' => 'admin',
                'phone' => '081298765432',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );
    }
}
