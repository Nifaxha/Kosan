<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Room;
use App\Models\User;
use App\Services\Contract\ContractTemplateService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        $template = new ContractTemplateService();
        $admin = User::query()->where('phone', '6281111111111')->first();
        $budi = User::query()->where('phone', '6281234567890')->first();
        $rina = User::query()->where('phone', '6281345678901')->first();
        $b202 = Room::query()->where('code', 'B-202')->first();
        $a101 = Room::query()->where('code', 'A-101')->first();
        $tz = config('kos.timezone', 'Asia/Jakarta');

        // Kontrak aktif Budi (berakhir 20 hari lagi untuk uji pengingat WA H-30)
        if ($budi && $b202) {
            $end = Carbon::now($tz)->addDays(20)->format('Y-m-d');
            $start = Carbon::now($tz)->addDays(20)->subYear()->format('Y-m-d');
            $billingDay = min(28, Carbon::parse($start)->day);
            $number = 'KTR/DEMO/0001';

            Contract::query()->updateOrCreate(
                ['contract_number' => $number],
                [
                    'room_id' => $b202->id,
                    'tenant_id' => $budi->id,
                    'template_version' => ContractTemplateService::VERSION,
                    'start_date' => $start,
                    'end_date' => $end,
                    'billing_day_mode' => BillingDayMode::ContractStart,
                    'billing_day' => $billingDay,
                    'monthly_rent' => $b202->monthly_price,
                    'deposit_amount' => $b202->deposit_amount,
                    'rendered_content' => $template->render(
                        $number,
                        $b202,
                        $budi,
                        $start,
                        $end,
                        $b202->monthly_price,
                        $b202->deposit_amount,
                        BillingDayMode::ContractStart,
                        $billingDay,
                    ),
                    'status' => ContractStatus::Active,
                    'created_by' => $admin?->id,
                ],
            );
        }

        // Kontrak menunggu tanda tangan Rina (siap dites login sebagai Rina lalu TTD canvas)
        if ($rina && $a101) {
            $start = Carbon::now($tz)->format('Y-m-d');
            $end = Carbon::now($tz)->addYear()->subDay()->format('Y-m-d');
            $billingDay = min(28, Carbon::parse($start)->day);
            $number = 'KTR/DEMO/0002';

            Contract::query()->updateOrCreate(
                ['contract_number' => $number],
                [
                    'room_id' => $a101->id,
                    'tenant_id' => $rina->id,
                    'template_version' => ContractTemplateService::VERSION,
                    'start_date' => $start,
                    'end_date' => $end,
                    'billing_day_mode' => BillingDayMode::ContractStart,
                    'billing_day' => $billingDay,
                    'monthly_rent' => $a101->monthly_price,
                    'deposit_amount' => $a101->deposit_amount,
                    'rendered_content' => $template->render(
                        $number,
                        $a101,
                        $rina,
                        $start,
                        $end,
                        $a101->monthly_price,
                        $a101->deposit_amount,
                        BillingDayMode::ContractStart,
                        $billingDay,
                    ),
                    'status' => ContractStatus::PendingSignature,
                    'created_by' => $admin?->id,
                ],
            );
        }
    }
}