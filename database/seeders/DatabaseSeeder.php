<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hanout.test'],
            [
                'name' => 'Hanout Admin',
                'password' => Hash::make('password'),
            ]
        );

        $catalog = [
            'Boissons' => [
                ['Coca Cola 1L', 12.00, 50],
                ['Eau minérale 1.5L', 6.00, 80],
                ['Jus d\'orange 1L', 15.00, 25],
            ],
            'Snacks' => [
                ['Chips paprika', 8.00, 60],
                ['Biscuits chocolat', 10.00, 40],
                ['Cacahuètes salées', 7.50, 35],
            ],
            'Épicerie' => [
                ['Huile d\'olive 1L', 65.00, 20],
                ['Sucre 1kg', 14.00, 100],
                ['Riz 1kg', 18.00, 70],
            ],
        ];

        foreach ($catalog as $catName => $items) {
            $category = Category::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($catName)],
                ['name' => $catName]
            );

            foreach ($items as [$name, $price, $stock]) {
                Product::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    [
                        'description' => null,
                        'price' => $price,
                        'stock' => $stock,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
