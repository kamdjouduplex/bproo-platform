<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ReferenceItem extends Model
{
    public const GROUPS = [
        'packaging_format' => [
            'label' => 'Formats d\'emballage',
            'help' => 'Sachet, bouteille, bidon. Un produit choisit son format dans cette liste.',
        ],
        'unit' => [
            'label' => 'Unités de stock',
            'help' => 'L\'unité dans laquelle la production et le stock sont comptés.',
        ],
        'sale_packaging' => [
            'label' => 'Conditionnements de vente',
            'help' => 'Pack, sac, caisse. Le facteur indique combien d\'unités de stock ce conditionnement contient.',
        ],
        'customer_category' => [
            'label' => 'Catégories de clients',
            'help' => 'Particulier, grossiste, revendeur, ou toute autre catégorie utile.',
        ],
        'payment_method' => [
            'label' => 'Modes de paiement',
            'help' => 'Espèces, virement, mobile money. Le code technique ne change plus une fois le mode créé.',
        ],
    ];

    protected $fillable = [
        'group',
        'name',
        'code',
        'factor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function choices(string $group, ?string $currentName = null, array $includeIds = []): Collection
    {
        return static::query()
            ->where('group', $group)
            ->where(function ($query) use ($currentName, $includeIds) {
                $query->where('is_active', true);
                if ($currentName !== null && $currentName !== '') {
                    $query->orWhere('name', $currentName);
                }
                if ($includeIds !== []) {
                    $query->orWhereIn('id', $includeIds);
                }
            })
            ->orderBy('name')
            ->get();
    }

    /** @return array<string, string> */
    public static function paymentMethods(?string $current = null): array
    {
        return static::query()
            ->where('group', 'payment_method')
            ->where(function ($query) use ($current) {
                $query->where('is_active', true);
                if ($current !== null && $current !== '') {
                    $query->orWhere('code', $current);
                }
            })
            ->orderBy('name')
            ->pluck('name', 'code')
            ->all();
    }

    public static function paymentLabel(?string $code): string
    {
        if ($code === null || $code === '') {
            return '—';
        }

        $name = static::query()->where('group', 'payment_method')->where('code', $code)->value('name');

        return $name ?: (string) config('eau.payment_methods.'.$code, $code);
    }
}
