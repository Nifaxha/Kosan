<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RescheduleSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $slots = (array) config('kos.survey.slots', ['09:00', '11:00', '13:00', '15:00', '17:00']);

        return [
            'scheduled_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'scheduled_time' => ['required', 'string', Rule::in($slots)],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}