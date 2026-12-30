<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Contract extends Model
{
    protected $fillable = [
        'contract_number',
        'room_id',
        'tenant_id',
        'template_version',
        'start_date',
        'end_date',
        'billing_day_mode',
        'billing_day',
        'monthly_rent',
        'deposit_amount',
        'rendered_content',
        'status',
        'signature_image_path',
        'signed_pdf_path',
        'signed_at',
        'signed_ip',
        'signed_user_agent',
        'document_hash',
        'expiry_reminded_at',
        'terminated_at',
        'termination_notes',
        'created_by',
    ];

    protected $hidden = [
        'signature_image_path',
        'signed_pdf_path',
    ];

    protected $appends = [
        'status_label',
        'billing_day_mode_label',
        'has_pdf',
        'remaining_days',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'billing_day_mode' => BillingDayMode::class,
            'billing_day' => 'integer',
            'monthly_rent' => 'integer',
            'deposit_amount' => 'integer',
            'status' => ContractStatus::class,
            'signed_at' => 'datetime',
            'expiry_reminded_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof ContractStatus
                ? $this->status->label()
                : ContractStatus::from((string) $this->status)->label(),
        );
    }

    protected function billingDayModeLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->billing_day_mode instanceof BillingDayMode
                ? $this->billing_day_mode->label()
                : BillingDayMode::from((string) $this->billing_day_mode)->label(),
        );
    }

    protected function hasPdf(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->signed_pdf_path !== null && $this->signed_pdf_path !== '',
        );
    }

    protected function remainingDays(): Attribute
    {
        return Attribute::get(function (): ?int {
            if (! $this->end_date) {
                return null;
            }

            $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->startOfDay();
            $end = Carbon::parse($this->end_date->format('Y-m-d'), config('kos.timezone', 'Asia/Jakarta'))->startOfDay();

            return (int) $today->diffInDays($end, false);
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function notificationLogs(): MorphMany
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}