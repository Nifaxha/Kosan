<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketCategory: string
{
    case Plumbing = 'plumbing';
    case Electrical = 'electrical';
    case Internet = 'internet';
    case Ac = 'ac';
    case Furniture = 'furniture';
    case Security = 'security';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Plumbing => 'Air / Pipa',
            self::Electrical => 'Listrik / Lampu',
            self::Internet => 'Wi-Fi / Internet',
            self::Ac => 'AC / Ventilasi',
            self::Furniture => 'Perabotan / Pintu',
            self::Security => 'Keamanan / Kunci',
            self::Other => 'Lainnya',
        };
    }
}
