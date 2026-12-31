<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'slug',
        'floor',
        'dimensions',
        'size_m2',
        'monthly_price',
        'deposit_amount',
        'status',
        'description',
        'is_published',
    ];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'size_m2' => 'decimal:2',
            'monthly_price' => 'integer',
            'deposit_amount' => 'integer',
            'status' => RoomStatus::class,
            'is_published' => 'boolean',
        ];
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof RoomStatus
                ? $this->status->label()
                : RoomStatus::from((string) $this->status)->label(),
        );
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'room_facility');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function coverPhoto(): HasOne
    {
        return $this->hasOne(RoomPhoto::class)->ofMany(
            ['is_cover' => 'max', 'sort_order' => 'min', 'id' => 'min']
        );
    }

    public function surveyBookings(): HasMany
    {
        return $this->hasMany(SurveyBooking::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where('status', '!=', RoomStatus::Maintenance->value);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function maintenanceTickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }
}