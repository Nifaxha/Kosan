<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\Contract\ContractTemplateService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $templateService = new ContractTemplateService();

        Setting::setValue('kos_name', 'KosKu Residence', 'general');
        Setting::setValue('kos_address', 'Jl. Melati No. 10, Surabaya, Jawa Timur', 'general');
        Setting::setValue('owner_name', 'Pemilik KosKu', 'general');
        Setting::setValue('contract_template', $templateService->defaultTemplate(), 'contract_template');
    }
}