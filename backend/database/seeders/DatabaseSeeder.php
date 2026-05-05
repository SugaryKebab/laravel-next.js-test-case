<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'sifre123', 'role' => User::ROLE_ADMIN],
        );

        User::updateOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo Kullanici', 'password' => 'sifre123', 'role' => User::ROLE_USER],
        );

        $products = [
            ['name' => 'Klavye',     'description' => 'Mekanik klavye',     'price' => 1499.90, 'stock' => 25],
            ['name' => 'Mouse',      'description' => 'Kablosuz mouse',     'price' => 599.50,  'stock' => 40],
            ['name' => 'Monitor',    'description' => '27 inc 4K monitor',  'price' => 8999.00, 'stock' => 10],
            ['name' => 'Kulaklik',   'description' => 'ANC kulaklik',       'price' => 2799.00, 'stock' => 15],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(['name' => $p['name']], $p);
        }
    }
}
