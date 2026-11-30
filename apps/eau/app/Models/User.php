<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canAccess(string $ability): bool
    {
        return match ($ability) {
            'sales', 'customers', 'payments' => in_array($this->role, ['admin', 'sales'], true),
            'production' => in_array($this->role, ['admin', 'production'], true),
            'catalog' => in_array($this->role, ['admin', 'sales', 'production'], true),
            'stock.adjust', 'expenses', 'settings', 'reports.finance' => $this->role === 'admin',
            'reports.sales' => in_array($this->role, ['admin', 'sales'], true),
            'reports.production' => in_array($this->role, ['admin', 'production'], true),
            default => false,
        };
    }

    public function canDiscount(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role === 'sales' && Setting::get('sales_can_discount', '0') === '1';
    }

    public function roleLabel(): string
    {
        return (string) config('eau.roles.'.$this->role, $this->role);
    }
}
