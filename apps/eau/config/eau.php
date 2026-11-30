<?php

return [

    'payment_methods' => [
        'cash' => 'Espèces',
        'bank' => 'Virement bancaire',
        'mobile_money' => 'Mobile money',
        'other' => 'Autre',
    ],

    'roles' => [
        'admin' => 'Administrateur',
        'sales' => 'Opérateur de vente',
        'production' => 'Opérateur de production',
    ],

    'movement_types' => [
        'opening' => 'Stock initial',
        'production' => 'Production',
        'production_reversal' => 'Annulation de production',
        'sale' => 'Vente',
        'sale_reversal' => 'Annulation de vente',
        'adjustment' => 'Ajustement',
    ],

    'payment_statuses' => [
        'paid' => 'Payée',
        'partial' => 'Partielle',
        'unpaid' => 'À crédit',
    ],

    'customer_categories' => [
        'Particulier',
        'Grossiste',
        'Revendeur',
    ],

    'timezones' => [
        'Africa/Abidjan' => 'Abidjan (GMT)',
        'Africa/Dakar' => 'Dakar (GMT)',
        'Africa/Douala' => 'Douala (WAT)',
        'Africa/Lagos' => 'Lagos (WAT)',
        'Africa/Kinshasa' => 'Kinshasa (WAT)',
        'Africa/Porto-Novo' => 'Porto-Novo (WAT)',
        'UTC' => 'UTC',
    ],

];
