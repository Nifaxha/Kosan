<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case QrisMidtrans = 'qris_midtrans';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::QrisMidtrans => 'QRIS Midtrans',
            self::Cash => 'Tunai',
        };
    }
}