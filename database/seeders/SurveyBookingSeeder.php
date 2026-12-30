<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SurveyStatus;
use App\Models\Room;
use App\Models\SurveyBooking;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SurveyBookingSeeder extends Seeder
{
    public function run(): void
    {
        $tomorrow = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->addDay()->format('Y-m-d');
        $dayAfter = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->addDays(2)->format('Y-m-d');

        $b201 = Room::query()->where('code', 'B-201')->first();
        $a102 = Room::query()->where('code', 'A-102')->first();

        if ($b201) {
            SurveyBooking::query()->updateOrCreate(
                ['booking_code' => 'SRV-DEMO-0001'],
                [
                    'room_id' => $b201->id,
                    'visitor_name' => 'Dimas Pratama',
                    'visitor_phone' => '085612345678',
                    'scheduled_date' => $tomorrow,
                    'scheduled_time' => '11:00',
                    'status' => SurveyStatus::Approved,
                    'notes' => 'Ingin cek kondisi balkon dan parkiran motor.',
                ],
            );
        }

        if ($a102) {
            SurveyBooking::query()->updateOrCreate(
                ['booking_code' => 'SRV-DEMO-0002'],
                [
                    'room_id' => $a102->id,
                    'visitor_name' => 'Nadia Kusuma',
                    'visitor_phone' => '085798765432',
                    'scheduled_date' => $dayAfter,
                    'scheduled_time' => '15:00',
                    'status' => SurveyStatus::Pending,
                    'notes' => 'Rencana masuk awal bulan depan.',
                ],
            );
        }
    }
}