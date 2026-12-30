<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $room = $this->route('room');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('rooms', 'code')->ignore($room?->id)],
            'name' => ['required', 'string', 'max:120'],
            'floor' => ['required', 'integer', 'min:1', 'max:50'],
            'dimensions' => ['required', 'string', 'max:40'],
            'size_m2' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'monthly_price' => ['required', 'integer', 'min:50000', 'max:100000000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', Rule::enum(RoomStatus::class)],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_published' => ['boolean'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}