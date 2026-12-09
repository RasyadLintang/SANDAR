<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Default untuk 3 Role
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@sandar.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $seller = User::create([
            'name' => 'TestKantin',
            'admin_id' => $admin->id,
            'email' => 'seller@sandar.test',
            'password' => 'password123',
            'role' => 'seller',
        ]);

        $buyer = User::create([
            'name' => 'Supri',
            'email' => 'buyer@sandar.test',
            'password' => 'password123',
            'role' => 'buyer',
        ]);

        // 2. Buat Contoh Menu Milik Seller
        Menu::create([
            'seller_id' => $seller->id,
            'name' => 'Nasi Goreng Spesial',
            'price' => 15000,
            'stock' => 25,
            'is_available' => true,
        ]);

        Menu::create([
            'seller_id' => $seller->id,
            'name' => 'Ayam Geprek Sambal Bawang',
            'price' => 14000,
            'stock' => 20,
            'is_available' => true,
        ]);

        Menu::create([
            'seller_id' => $seller->id,
            'name' => 'Es Teh Manis Jumbo',
            'price' => 4000,
            'stock' => 50,
            'is_available' => true,
        ]);

        // 3. Buat Contoh Add-on
        Addon::create([
            'name' => 'Telur Ceplok',
            'price' => 4000,
            'is_available' => true,
        ]);

        Addon::create([
            'name' => 'Ekstra Sambal',
            'price' => 2000,
            'is_available' => true,
        ]);

        Addon::create([
            'name' => 'Kerupuk Udang',
            'price' => 2000,
            'is_available' => true,
        ]);
    }
}