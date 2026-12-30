<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\TenantProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['phone' => '6281111111111'],
            [
                'name' => 'Pemilik Kos',
                'email' => 'admin@kosku.test',
                'password' => 'password123',
                'role' => UserRole::Admin,
                'is_active' => true,
            ],
        );

        $tenants = [
            [
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
                'email' => 'budi@kosku.test',
                'nik' => '3512010101010001',
                'address' => 'Jl. Basuki Rahmat No. 12, Surabaya',
                'occupation' => 'Karyawan Swasta',
                'emergency_contact_name' => 'Siti Aminah',
                'emergency_contact_phone' => '081299998888',
            ],
            [
                'name' => 'Rina Putri',
                'phone' => '+62 813-4567-8901',
                'email' => null,
                'nik' => '3512010202020002',
                'address' => 'Jl. Ahmad Yani No. 5, Situbondo',
                'occupation' => 'Mahasiswa',
                'emergency_contact_name' => 'Hendra Wijaya',
                'emergency_contact_phone' => '081377776666',
            ],
        ];

        foreach ($tenants as $data) {
            $user = User::query()->updateOrCreate(
                ['phone' => \App\Support\PhoneNormalizer::normalize($data['phone'])],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => 'password123',
                    'role' => UserRole::Tenant,
                    'is_active' => true,
                ],
            );

            TenantProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nik' => $data['nik'],
                    'address' => $data['address'],
                    'occupation' => $data['occupation'],
                    'emergency_contact_name' => $data['emergency_contact_name'],
                    'emergency_contact_phone' => $data['emergency_contact_phone'],
                ],
            );
        }
    }
}