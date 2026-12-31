<?php

namespace App\Support;

class Money
{
    /** Untuk email dan pemberitahuan. Halaman web memformat angkanya sendiri. */
    public static function format(int $amount, string $currency): string
    {
        return $currency === 'IDR' ? 'Rp'.number_format($amount, 0, ',', '.') : number_format($amount / 100, 2).' '.$currency;
    }
}
