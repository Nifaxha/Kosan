<?php

declare(strict_types=1);

namespace App\Support;

final class Rupiah
{
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}