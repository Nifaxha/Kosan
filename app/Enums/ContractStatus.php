<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case PendingSignature = 'pending_signature';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingSignature => 'Menunggu Tanda Tangan',
            self::Active => 'Aktif',
            self::Expired => 'Berakhir',
            self::Terminated => 'Diakhiri',
        };
    }
}