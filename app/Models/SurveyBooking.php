<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SurveyStatus;
use App\Support\PhoneNormalizer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SurveyBooking extends Model
{
    protected $fillable = [
        'booking_code',
        'room_id',
        'visitor_name',
        'visitor_phone',
        'scheduled_date',
        'scheduled_time',
        'status',
        'active_slot_key',
        'approved_day_key',
        'notes',
        'admin_notes',
        'handled_by',
        'handled_at',
    ];

    protected $appends = ['status_label', 'time_label'];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date:Y-m-d',
            'status' => SurveyStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SurveyBooking $booking): void {
            $date = $booking->scheduled_date instanceof CarbonInterface
                ? $booking->scheduled_date->format('Y-m-d')
                : substr((string) $booking->scheduled_date, 0, 10);

            $time = substr((string) $booking->scheduled_time, 0, 5);
            $booking->scheduled_time = $time.':00';

            $status = $booking->status instanceof SurveyStatus
                ? $booking->status
                : SurveyStatus::from((string) $booking->status);

            // Kunci slot jam aktif (pending / approved / rescheduled) per kamar
            $booking->active_slot_key = $status->holdsSlot()
                ? "{$booking->room_id}:{$date}:{$time}"
                : null;

            // Kunci 1 hari penuh untuk kamar ini saat ada 1 survei yang disetujui
            $booking->approved_day_key = $status === SurveyStatus::Approved
                ? "{$booking->room_id}:{$date}"
                : null;
        });
    }

    protected function visitorPhone(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => PhoneNormalizer::normalize($value),
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof SurveyStatus
                ? $this->status->label()
                : SurveyStatus::from((string) $this->status)->label(),
        );
    }

    protected function timeLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => substr((string) $this->scheduled_time, 0, 5),
        );
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function notificationLogs(): MorphMany
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }
}