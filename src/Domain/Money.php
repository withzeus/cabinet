<?php

declare(strict_types=1);

namespace App\Domain;

final class Money
{
    public static function mills(string $value): int
    {
        if (!preg_match('/^\d{1,6}(?:\.\d{1,3})?$/D', $value)) {
            throw new \InvalidArgumentException(
                'Use a decimal price with up to three decimal places.',
            );
        }
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');

        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    public static function decimal(int $mills): string
    {
        return intdiv($mills, 1000) . '.' . str_pad((string) ($mills % 1000), 3, '0', STR_PAD_LEFT);
    }

    public static function display(string $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');
        $fraction = str_pad(rtrim($fraction, '0'), 2, '0');

        return '$' . number_format((int) $whole) . '.' . $fraction;
    }
}
