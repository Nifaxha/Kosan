<?php

declare(strict_types=1);

namespace App\Enums;

enum RoomStatus: string
{
    case Available = 'available';
    case Booked = 'booked';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Kosong',
            self::Booked => 'Dipesan',
            self::Occupied => 'Terisi',
            self::Maintenance => 'Perawatan',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this !== self::Maintenance;
    }

    public function allowsSurvey(): bool
    {
        return in_array($this, [self::Available, self::Booked], true);
    }
}