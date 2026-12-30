<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'contract_id',
        'room_id',
        'tenant_id',
        'period_year',
        'period_month',
        'due_date',
        'base_amount',
        'extra_amount',
        'discount_amount',
        'total_amount',
        'status',
        'notes',
        'paid_at',
        'paid_method',
        'receipt_number',
        'receipt_pdf_path',
        'reminder_h_minus_3_sent_at',
        'reminder_h_sent_at',
        'reminder_h_plus_3_sent_at',
    ];

    protected $hidden = [
        'receipt_pdf_path',
    ];

    protected $appends = [
        'status_label',
        'paid_method_label',
        'period_label',
        'has_receipt',
        'is_payable',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'due_date' => 'date:Y-m-d',
            'base_amount' => 'integer',
            'extra_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'status' => InvoiceStatus::class,
            'paid_at' => 'datetime',
            'paid_method' => PaymentMethod::class,
            'reminder_h_minus_3_sent_at' => 'datetime',
            'reminder_h_sent_at' => 'datetime',
            'reminder_h_plus_3_sent_at' => 'datetime',
        ];
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->status instanceof InvoiceStatus
                ? $this->status->label()
                : InvoiceStatus::from((string) $this->status)->label(),
        );
    }

    protected function paidMethodLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->paid_method === null) {
                return null;
            }

            return $this->paid_method instanceof PaymentMethod
                ? $this->paid_method->label()
                : PaymentMethod::from((string) $this->paid_method)->label();
        });
    }

    protected function periodLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => Carbon::create($this->period_year, $this->period_month, 1)
                ->locale('id')
                ->translatedFormat('F Y'),
        );
    }

    protected function hasReceipt(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->receipt_pdf_path !== null && $this->receipt_pdf_path !== '',
        );
    }

    protected function isPayable(): Attribute
    {
        return Attribute::get(
            fn (): bool => in_array($this->status, [InvoiceStatus::Unpaid, InvoiceStatus::Overdue], true),
        );
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPendingPayment(): HasOne
    {
        return $this->hasOne(Payment::class)
            ->where('status', PaymentStatus::Pending)
            ->latestOfMany();
    }

    public function settledPayment(): HasOne
    {
        return $this->hasOne(Payment::class)
            ->where('status', PaymentStatus::Settlement)
            ->latestOfMany();
    }

    public function notificationLogs(): MorphMany
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }
}