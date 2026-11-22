<?php

namespace App\Support;

class Rupiah
{
    /** Formats 150000 as "Rp 150.000". */
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
