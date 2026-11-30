<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\BusinessException;
use App\Models\Setting;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class Money
{
    public static function decimals(): int
    {
        $decimals = (int) Setting::get('currency_decimals', '0');

        return max(0, min(2, $decimals));
    }

    public static function currency(): string
    {
        return Setting::get('currency', 'XOF') ?: 'XOF';
    }

    public static function of(mixed $amount): BigDecimal
    {
        if ($amount instanceof BigDecimal) {
            return $amount;
        }

        if ($amount === null) {
            throw new BusinessException('Montant invalide.');
        }

        $normalized = str_replace(["\u{00A0}", ' '], '', trim((string) $amount));

        if ($normalized === '') {
            throw new BusinessException('Montant invalide.');
        }

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $normalized) === 1) {
            $normalized = str_replace('.', '', $normalized);
        } else {
            $normalized = str_replace(',', '.', $normalized);
        }

        if (preg_match('/^-?\d+(\.\d+)?$/', $normalized) !== 1) {
            throw new BusinessException('Montant invalide.');
        }

        return BigDecimal::of($normalized);
    }

    public static function round(mixed $amount): string
    {
        return (string) self::of($amount)->toScale(self::decimals(), RoundingMode::HALF_UP);
    }

    public static function optional(mixed $amount): ?string
    {
        if ($amount === null || trim((string) $amount) === '') {
            return null;
        }

        return self::round($amount);
    }

    public static function add(mixed $a, mixed $b): string
    {
        return self::round(self::of($a)->plus(self::of($b)));
    }

    public static function sub(mixed $a, mixed $b): string
    {
        return self::round(self::of($a)->minus(self::of($b)));
    }

    public static function mul(mixed $a, mixed $b): string
    {
        return self::round(self::of($a)->multipliedBy(self::of($b)));
    }

    public static function cmp(mixed $a, mixed $b): int
    {
        return self::of(self::round($a))->compareTo(self::of(self::round($b)));
    }

    public static function gt(mixed $a, mixed $b): bool
    {
        return self::cmp($a, $b) > 0;
    }

    public static function gte(mixed $a, mixed $b): bool
    {
        return self::cmp($a, $b) >= 0;
    }

    public static function lt(mixed $a, mixed $b): bool
    {
        return self::cmp($a, $b) < 0;
    }

    public static function eq(mixed $a, mixed $b): bool
    {
        return self::cmp($a, $b) === 0;
    }

    public static function fromDatabase(mixed $value): string
    {
        if ($value === null || $value === '') {
            return self::round('0');
        }

        if (is_float($value)) {
            return self::round(number_format($value, 2, '.', ''));
        }

        return self::round((string) $value);
    }

    public static function format(mixed $amount): string
    {
        $rounded = self::round($amount);
        $formatted = number_format((float) $rounded, self::decimals(), ',', ' ');

        return $formatted.' '.self::currency();
    }
}
