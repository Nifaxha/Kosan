<?php

declare(strict_types=1);

namespace App\Enums;

enum SurveyStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Rescheduled = 'rescheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function holdsSlot(): bool
    {
        return in_array($this, [self::Pending, self::Approved, self::Rescheduled], true);
    }
}