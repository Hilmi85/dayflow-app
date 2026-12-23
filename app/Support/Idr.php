<?php

namespace App\Support;

final class Idr
{
    /**
     * Format a monetary value for display in Indonesian Rupiah (rounded to whole rupiah).
     *
     * @param  string|int  $amount
     *
     * @throws \InvalidArgumentException When the amount is not a decimal string or integer.
     */
    public static function format(mixed $amount): string
    {
        $minor = Decimal::toMinor($amount);
        $negative = $minor < 0;
        $rupiah = intdiv(abs($minor) + 50, 100);

        $sign = ($negative && $rupiah > 0) ? '-' : '';

        return $sign.'Rp '.number_format($rupiah, 0, ',', '.');
    }
}
