<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MaintenanceTicket extends Model
{
    protected $fillable = [
        'ticket_number',
        'tenant_id',
        'room_id',
        'handled_by',
        'category',
        'priority',
        'status',
        'title',
        'description',
        'admin_notes',
        'resolved_at',
    ];

    protected $appends = [
        'category_label',
        'priority_label',
        'status_label',
    ];

    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->category instanceof TicketCategory
                ? $this->category->label()
                : TicketCategory::from((string) $this->category)->label(),
        );
    }

    protected function priorityLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->priority instanceof TicketPriority
                ? $this->priority->label()
                : TicketPriority::from((string) $this->priority)->label(),
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof TicketStatus
                ? $this->status->label()
                : TicketStatus::from((string) $this->status)->label(),
        );
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenanceTicketPhoto::class);
    }

    public function notificationLogs(): MorphMany
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }
}