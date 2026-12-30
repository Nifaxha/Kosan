<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Settlement = 'settlement';
    case Expire = 'expire';
    case Cancel = 'cancel';
    case Deny = 'deny';
    case Failure = 'failure';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Settlement => 'Berhasil',
            self::Expire => 'Kedaluwarsa',
            self::Cancel => 'Dibatalkan',
            self::Deny => 'Ditolak',
            self::Failure => 'Gagal',
        };
    }
}