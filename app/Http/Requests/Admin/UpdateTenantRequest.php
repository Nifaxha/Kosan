<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => PhoneNormalizer::normalize((string) $this->input('phone', '')),
            'emergency_contact_phone' => $this->filled('emergency_contact_phone')
                ? PhoneNormalizer::normalize((string) $this->input('emergency_contact_phone'))
                : null,
        ]);
    }

    public function rules(): array
    {
        $tenant = $this->route('tenant');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'required',
                'string',
                Rule::unique('users', 'phone')->ignore($tenant?->id),
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValidIndonesianMobile((string) $value)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan format 08xxx atau 628xxx.');
                    }
                },
            ],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($tenant?->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'is_active' => ['boolean'],
            'nik' => ['nullable', 'digits:16'],
            'address' => ['nullable', 'string', 'max:1000'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:25'],
            'ktp_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}