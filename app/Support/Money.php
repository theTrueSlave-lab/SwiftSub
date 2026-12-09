<?php

namespace App\Support;

/**
 * Kobo-safe money helper. All balances are DECIMAL(12,2) on the wire; all
 * arithmetic inside WalletService happens in integer kobo to eliminate
 * floating-point drift.
 */
final class Money
{
    public static function toKobo(float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromKobo(int $kobo): string
    {
        return number_format($kobo / 100, 2, '.', '');
    }

    public static function naira(float|string $amount): string
    {
        return '₦'.number_format((float) $amount, 2);
    }
}
