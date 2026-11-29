<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Électronique', 'Livres', 'Vêtements'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
        foreach ([['Ordinateur Lenovo', '8500.00', 10, 1], ['Casque audio', '129.99', 25, 1], ['Livre Laravel', '199.00', 30, 2]] as [$name,$price,$stock,$category]) {
            Product::firstOrCreate(['name' => $name], ['price' => $price, 'stock' => $stock, 'category_id' => $category, 'description' => 'Produit de démonstration']);
        }
        Client::firstOrCreate(['email' => 'client@example.test'], ['first_name' => 'Alice', 'last_name' => 'Martin']);
    }
}
