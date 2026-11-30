<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\ReferenceItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('EAU_ADMIN_EMAIL', 'admin@eau.local')],
            [
                'name' => 'Administrateur',
                'password' => env('EAU_ADMIN_PASSWORD', 'Admin#2026'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $settings = [
            'company_name' => 'Production d\'eau',
            'currency' => 'XOF',
            'currency_decimals' => '0',
            'timezone' => 'Africa/Abidjan',
            'phone' => '',
            'address' => '',
            'receipt_footer' => 'Merci pour votre confiance.',
            'sales_can_discount' => '0',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Customer::query()->firstOrCreate(
            ['is_walk_in' => true],
            [
                'name' => 'Client comptant',
                'category' => 'Particulier',
                'opening_balance' => 0,
                'opened_on' => now()->toDateString(),
                'is_active' => true,
                'notes' => 'Client de passage, sans crédit.',
            ]
        );

        $categories = [
            'Électricité',
            'Produits de traitement',
            'Emballages',
            'Carburant',
            'Transport et livraison',
            'Réparations et entretien',
            'Salaires et main-d\'œuvre',
            'Autres charges',
        ];

        foreach ($categories as $name) {
            ExpenseCategory::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        foreach (['Sachet', 'Bouteille', 'Bidon'] as $name) {
            ReferenceItem::query()->firstOrCreate(
                ['group' => 'packaging_format', 'name' => $name],
                ['is_active' => true]
            );
        }

        foreach (['sachet', 'bouteille', 'bidon'] as $name) {
            ReferenceItem::query()->firstOrCreate(
                ['group' => 'unit', 'name' => $name],
                ['is_active' => true]
            );
        }

        foreach ([['Pack', 20], ['Caisse', 12]] as [$name, $factor]) {
            ReferenceItem::query()->firstOrCreate(
                ['group' => 'sale_packaging', 'name' => $name],
                ['factor' => $factor, 'is_active' => true]
            );
        }

        foreach (config('eau.customer_categories') as $name) {
            ReferenceItem::query()->firstOrCreate(
                ['group' => 'customer_category', 'name' => $name],
                ['is_active' => true]
            );
        }

        foreach (config('eau.payment_methods') as $code => $name) {
            ReferenceItem::query()->firstOrCreate(
                ['group' => 'payment_method', 'code' => $code],
                ['name' => $name, 'is_active' => true]
            );
        }
    }
}
