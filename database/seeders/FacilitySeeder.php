<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'AC', 'icon' => 'snowflake'],
            ['name' => 'Kamar Mandi Dalam', 'icon' => 'bath'],
            ['name' => 'WiFi', 'icon' => 'wifi'],
            ['name' => 'Kasur', 'icon' => 'bed'],
            ['name' => 'Lemari', 'icon' => 'door-closed'],
            ['name' => 'Meja Belajar', 'icon' => 'lamp-desk'],
            ['name' => 'Water Heater', 'icon' => 'flame'],
            ['name' => 'Parkir Motor', 'icon' => 'bike'],
            ['name' => 'Dapur Bersama', 'icon' => 'utensils'],
            ['name' => 'Balkon', 'icon' => 'sun'],
        ];

        foreach ($items as $item) {
            Facility::query()->updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                ['name' => $item['name'], 'icon' => $item['icon']],
            );
        }
    }
}