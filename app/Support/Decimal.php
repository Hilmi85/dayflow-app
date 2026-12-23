<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Small integer-based helper for exact decimal money math (2 decimal places).
 * Avoids binary floating-point arithmetic for stored or calculated money.
 */
final class Decimal
{
    /**
     * @param  string|int  $value
     *
     * @throws InvalidArgumentException When the value is not a decimal string or integer.
     */
    public static function toMinor(mixed $value): int
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException('Money values must be decimal strings or integers.');
        }

        $string = trim((string) $value);
        $negative = str_starts_with($string, '-');
        $string = ltrim($string, '+-');

        [$whole, $fraction] = array_pad(explode('.', $string, 2), 2, '');
        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);

        $minor = ((int) ($whole === '' ? '0' : $whole)) * 100 + (int) $fraction;

        return $negative ? -$minor : $minor;
    }

    public static function formatMinor(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Divide minor units by a positive divisor, rounding half up.
     */
    public static function divideMinor(int $minor, int $divisor): int
    {
        if ($divisor <= 0) {
            throw new InvalidArgumentException('Divisor must be positive.');
        }

        $sign = $minor < 0 ? -1 : 1;

        return $sign * intdiv(abs($minor) + intdiv($divisor, 2), $divisor);
    }

    public static function percent(int $part, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($part / $total) * 100);
    }
}
