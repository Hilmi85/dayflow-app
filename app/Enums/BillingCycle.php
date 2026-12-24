<?php

namespace App\Enums;

use App\Support\Decimal;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return __(match ($this) {
            self::Monthly => 'Monthly',
            self::Yearly => 'Yearly',
        });
    }

    /**
     * Convert a price in minor units to its monthly equivalent in minor units.
     */
    public function monthlyMinor(int $priceMinor): int
    {
        return match ($this) {
            self::Monthly => $priceMinor,
            self::Yearly => Decimal::divideMinor($priceMinor, 12),
        };
    }
}
