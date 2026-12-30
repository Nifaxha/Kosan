<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nik',
        'ktp_path',
        'address',
        'occupation',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    protected $hidden = [
        'nik',
        'ktp_path',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
        ];
    }

    protected function emergencyContactPhone(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): ?string => ($value !== null && $value !== '')
                ? PhoneNormalizer::normalize($value)
                : null,
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}