<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ReferenceItem;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Exemples facultatifs. Les produits réels se configurent dans l'application.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $examples = [
            [
                'name' => 'Sachet (exemple)',
                'sku' => 'EX-SACHET',
                'packaging_format' => 'Sachet',
                'volume' => '50 cl',
                'unit' => 'sachet',
                'selling_price' => 25,
                'production_cost' => 8,
                'min_stock' => 100,
                'pack' => ['Pack', 20, 450],
            ],
            [
                'name' => 'Bouteille (exemple)',
                'sku' => 'EX-BOUTEILLE',
                'packaging_format' => 'Bouteille',
                'volume' => '1,5 L',
                'unit' => 'bouteille',
                'selling_price' => 300,
                'production_cost' => 120,
                'min_stock' => 24,
                'pack' => ['Carton', 12, 3300],
            ],
        ];

        foreach ($examples as $example) {
            $pack = $example['pack'];
            unset($example['pack']);

            $product = Product::query()->firstOrCreate(['sku' => $example['sku']], $example + [
                'stock_quantity' => 0,
                'is_active' => true,
            ]);

            ProductUnit::query()->firstOrCreate(
                ['product_id' => $product->id, 'name' => $product->unit],
                ['factor' => 1, 'selling_price' => $product->selling_price, 'is_base' => true]
            );

            $reference = ReferenceItem::query()->firstOrCreate(
                ['group' => 'sale_packaging', 'name' => $pack[0]],
                ['factor' => $pack[1], 'is_active' => true]
            );

            ProductUnit::query()->firstOrCreate(
                ['product_id' => $product->id, 'name' => $pack[0]],
                [
                    'reference_item_id' => $reference->id,
                    'factor' => $reference->factor,
                    'selling_price' => $pack[2],
                    'is_base' => false,
                ]
            );
        }

        $admin = User::query()->where('role', 'admin')->first();
        if ($admin) {
            User::query()->firstOrCreate(
                ['email' => 'vente@eau.local'],
                ['name' => 'Vente', 'password' => 'Vente#2026', 'role' => 'sales', 'is_active' => true]
            );
            User::query()->firstOrCreate(
                ['email' => 'production@eau.local'],
                ['name' => 'Production', 'password' => 'Production#2026', 'role' => 'production', 'is_active' => true]
            );
        }
    }
}
