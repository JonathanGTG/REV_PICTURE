<?php

namespace Database\Seeders;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pemilik (Owner)
        $owner = User::firstOrCreate(
            ['email' => 'owner@revpicture.com'],
            [
                'name' => 'Owner REV PICTURE',
                'phone' => '081374740686',
                'password' => Hash::make('password'),
                'role' => 'owner',
                'is_active' => true,
            ]
        );

        // 2. Akun Admin Toko (Kasir Front-Office)
        $admin = User::firstOrCreate(
            ['email' => 'admin@revpicture.com'],
            [
                'name' => 'Store Crew Admin',
                'phone' => '081299887766',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 3. Akun Crew (4 Orang Operator Lapangan & Store QC untuk Paket Grip/Iklan/Cinema)
        $crews = [
            ['name' => 'Andi Pratama (Crew Grip & Gaffer)', 'email' => 'crew1@revpicture.com', 'phone' => '081377001101'],
            ['name' => 'Rizky Ramadhan (Crew Pengawal Kamera & DZO)', 'email' => 'crew2@revpicture.com', 'phone' => '081377001102'],
            ['name' => 'Candra Wijaya (Crew Lighting & Genset)', 'email' => 'crew3@revpicture.com', 'phone' => '081377001103'],
            ['name' => 'Dedi Kurniawan (Crew Broadcast & Starlink)', 'email' => 'crew4@revpicture.com', 'phone' => '081377001104'],
        ];

        foreach ($crews as $c) {
            User::updateOrCreate(
                ['email' => $c['email']],
                [
                    'name' => $c['name'],
                    'phone' => $c['phone'],
                    'password' => Hash::make('password'),
                    'role' => 'crew',
                    'is_active' => true,
                ]
            );
        }

        // 3. Akun Pelanggan Contoh (Customer)
        $customerUser = User::firstOrCreate(
            ['email' => 'customer@gmail.com'],
            [
                'name' => 'Budi Pratama',
                'phone' => '082165432109',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        CustomerProfile::firstOrCreate(
            ['user_id' => $customerUser->id],
            [
                'full_name' => 'Budi Pratama',
                'nik' => '1271012304950001',
                'phone_whatsapp' => '082165432109',
                'instagram_handle' => '@budipratama_lens',
                'address' => 'Jl. Sei Belutu No. 15, Medan Selayang',
                'terms_accepted_at' => now(),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
            ]
        );
    }
}
