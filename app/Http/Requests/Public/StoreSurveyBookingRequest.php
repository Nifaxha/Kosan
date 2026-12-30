<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Support\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurveyBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $slots = (array) config('kos.survey.slots', ['09:00', '11:00', '13:00', '15:00', '17:00']);

        return [
            'visitor_name' => ['required', 'string', 'min:2', 'max:120'],
            'visitor_phone' => [
                'required',
                'string',
                'max:25',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValidIndonesianMobile((string) $value)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan format 08xxx atau 628xxx.');
                    }
                },
            ],
            'scheduled_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'scheduled_time' => ['required', 'string', Rule::in($slots)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'visitor_name.required' => 'Nama lengkap wajib diisi.',
            'visitor_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'scheduled_date.after_or_equal' => 'Tanggal survei tidak boleh sebelum hari ini.',
            'scheduled_time.in' => 'Pilih jam survei yang tersedia.',
        ];
    }
}