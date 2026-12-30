<?php

declare(strict_types=1);

namespace App\Enums;

enum BillingDayMode: string
{
    case ContractStart = 'contract_start';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::ContractStart => 'Mengikuti Tanggal Mulai Kontrak (maks. tgl 28)',
            self::Custom => 'Tanggal Kustom',
        };
    }
}