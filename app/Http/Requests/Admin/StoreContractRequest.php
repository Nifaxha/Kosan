<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\BillingDayMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'tenant_id' => ['required', 'integer', 'exists:users,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
            'billing_day_mode' => ['required', Rule::enum(BillingDayMode::class)],
            'billing_day' => ['nullable', 'required_if:billing_day_mode,custom', 'integer', 'min:1', 'max:28'],
            'monthly_rent' => ['nullable', 'integer', 'min:50000', 'max:100000000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'send_now' => ['boolean'],
        ];
    }
}