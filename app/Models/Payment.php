<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'recorded_by',
        'order_id',
        'method',
        'amount',
        'status',
        'midtrans_transaction_id',
        'qris_acquirer',
        'qr_string',
        'qr_url',
        'raw_charge_response',
        'raw_webhook_payload',
        'expires_at',
        'settled_at',
        'notes',
    ];

    protected $hidden = [
        'raw_charge_response',
        'raw_webhook_payload',
    ];

    protected $appends = [
        'method_label',
        'status_label',
        'is_expired',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'integer',
            'status' => PaymentStatus::class,
            'raw_charge_response' => 'array',
            'raw_webhook_payload' => 'array',
            'expires_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    protected function methodLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->method instanceof PaymentMethod
                ? $this->method->label()
                : PaymentMethod::from((string) $this->method)->label(),
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof PaymentStatus
                ? $this->status->label()
                : PaymentStatus::from((string) $this->status)->label(),
        );
    }

    protected function isExpired(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->status === PaymentStatus::Expire
                || ($this->status === PaymentStatus::Pending && $this->expires_at !== null && $this->expires_at->isPast()),
        );
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}