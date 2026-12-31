<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Contract;
use App\Models\MaintenanceTicket;
use Illuminate\Database\Seeder;

class MaintenanceTicketSeeder extends Seeder
{
    public function run(): void
    {
        $contract = Contract::query()->where('contract_number', 'KTR/DEMO/0001')->first();
        if (! $contract) {
            return;
        }

        MaintenanceTicket::query()->updateOrCreate(
            ['ticket_number' => 'TKT/DEMO/0001'],
            [
                'tenant_id' => $contract->tenant_id,
                'room_id' => $contract->room_id,
                'category' => TicketCategory::Plumbing,
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Open,
                'title' => 'Keran kamar mandi menetes terus',
                'description' => 'Keran air di kamar mandi tidak bisa tertutup rapat sehingga air menetes terus sejak kemarin malam.',
            ],
        );

        MaintenanceTicket::query()->updateOrCreate(
            ['ticket_number' => 'TKT/DEMO/0002'],
            [
                'tenant_id' => $contract->tenant_id,
                'room_id' => $contract->room_id,
                'category' => TicketCategory::Internet,
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Resolved,
                'title' => 'Sinyal Wi-Fi lantai 1 sempat lambat',
                'description' => 'Koneksi sempat putus-nyambung di malam hari.',
                'admin_notes' => 'Router sudah di-restart dan channel dipindahkan. Mohon dicek kembali.',
                'resolved_at' => now()->subDays(2),
            ],
        );
    }
}