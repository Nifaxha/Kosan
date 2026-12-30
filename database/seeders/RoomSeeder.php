<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoomStatus;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $facilityMap = Facility::query()->pluck('id', 'slug');

        $rooms = [
            [
                'code' => 'A-101',
                'name' => 'Kamar Standard Lantai 1',
                'floor' => 1,
                'dimensions' => '3x3 m',
                'size_m2' => 9,
                'monthly_price' => 850000,
                'deposit_amount' => 300000,
                'status' => RoomStatus::Available,
                'description' => 'Kamar nyaman dengan ventilasi baik di lantai dasar, cocok untuk mahasiswa atau pekerja.',
                'facilities' => ['wifi', 'kasur', 'lemari', 'parkir-motor', 'dapur-bersama'],
            ],
            [
                'code' => 'A-102',
                'name' => 'Kamar AC Nyaman',
                'floor' => 1,
                'dimensions' => '3x4 m',
                'size_m2' => 12,
                'monthly_price' => 1250000,
                'deposit_amount' => 500000,
                'status' => RoomStatus::Available,
                'description' => 'Kamar luas ber-AC dengan kamar mandi dalam dan meja kerja.',
                'facilities' => ['ac', 'kamar-mandi-dalam', 'wifi', 'kasur', 'lemari', 'meja-belajar', 'parkir-motor'],
            ],
            [
                'code' => 'B-201',
                'name' => 'Kamar Deluxe Balkon',
                'floor' => 2,
                'dimensions' => '4x4 m',
                'size_m2' => 16,
                'monthly_price' => 1650000,
                'deposit_amount' => 500000,
                'status' => RoomStatus::Booked,
                'description' => 'Unit premium di lantai 2 dilengkapi balkon pribadi dan water heater.',
                'facilities' => ['ac', 'kamar-mandi-dalam', 'water-heater', 'wifi', 'kasur', 'lemari', 'meja-belajar', 'balkon', 'parkir-motor'],
            ],
            [
                'code' => 'B-202',
                'name' => 'Kamar Minimalis Tenang',
                'floor' => 2,
                'dimensions' => '3x4 m',
                'size_m2' => 12,
                'monthly_price' => 1150000,
                'deposit_amount' => 400000,
                'status' => RoomStatus::Occupied,
                'description' => 'Posisi sudut yang tenang, pencahayaan alami maksimal.',
                'facilities' => ['ac', 'wifi', 'kasur', 'lemari', 'meja-belajar', 'dapur-bersama'],
            ],
            [
                'code' => 'B-203',
                'name' => 'Kamar Hemat Lantai 2',
                'floor' => 2,
                'dimensions' => '3x3 m',
                'size_m2' => 9,
                'monthly_price' => 750000,
                'deposit_amount' => 250000,
                'status' => RoomStatus::Available,
                'description' => 'Pilihan paling terjangkau dengan akses WiFi cepat dan dapur bersama.',
                'facilities' => ['wifi', 'kasur', 'lemari', 'dapur-bersama', 'parkir-motor'],
            ],
        ];

        foreach ($rooms as $item) {
            $slug = Str::slug("{$item['name']} {$item['code']}");
            $room = Room::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'slug' => $slug,
                    'floor' => $item['floor'],
                    'dimensions' => $item['dimensions'],
                    'size_m2' => $item['size_m2'],
                    'monthly_price' => $item['monthly_price'],
                    'deposit_amount' => $item['deposit_amount'],
                    'status' => $item['status'],
                    'description' => $item['description'],
                    'is_published' => true,
                ],
            );

            $ids = collect($item['facilities'])
                ->map(static fn (string $facilitySlug) => $facilityMap[$facilitySlug] ?? null)
                ->filter()
                ->values()
                ->all();

            $room->facilities()->sync($ids);
        }
    }
}