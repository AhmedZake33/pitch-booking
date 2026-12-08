<?php

namespace App\Support;

/**
 * Money is stored and moved around as integer minor units (piastres, cents).
 * Floats never touch a price.
 */
final class Money
{
    public static function format(int $amountCents, string $currency = 'EGP'): string
    {
        return $currency.' '.number_format($amountCents / 100, 2, '.', ',');
    }
}
