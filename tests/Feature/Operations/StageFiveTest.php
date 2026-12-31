<?php

declare(strict_types=1);

namespace Tests\Feature\Operations;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use App\Models\MaintenanceTicket;
use App\Models\MaintenanceTicketPhoto;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageFiveTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveTenantWithRoom(string $phone = '6281234567890'): User
    {
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => $phone]);
        $room = Room::query()->create([
            'code' => 'B-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Kamar Uji',
            'slug' => 'kamar-uji-'.fake()->unique()->numberBetween(1000, 9999),
            'floor' => 1,
            'dimensions' => '3x4 m',
            'monthly_price' => 1200000,
            'deposit_amount' => 300000,
            'status' => RoomStatus::Occupied,
            'is_published' => true,
        ]);

        Contract::query()->create([
            'contract_number' => 'KTR/T5/'.fake()->unique()->numberBetween(1000, 9999),
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => Carbon::now('Asia/Jakarta')->subMonth()->format('Y-m-d'),
            'end_date' => Carbon::now('Asia/Jakarta')->addMonths(11)->format('Y-m-d'),
            'billing_day_mode' => BillingDayMode::Custom,
            'billing_day' => 10,
            'monthly_rent' => 1200000,
            'deposit_amount' => 300000,
            'rendered_content' => '<p>Kontrak uji</p>',
            'status' => ContractStatus::Active,
        ]);

        return $tenant;
    }

    public function test_tenant_can_create_ticket_with_private_photo_and_notify_admin(): void
    {
        Storage::fake('private');
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $tenant = $this->createActiveTenantWithRoom();
        $otherTenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281299999999']);

        $this->actingAs($tenant)->post('/penyewa/keluhan', [
            'category' => 'plumbing',
            'priority' => 'high',
            'title' => 'Pipa wastafel bocor',
            'description' => 'Air merembes di bawah wastafel kamar mandi.',
            'photos' => [UploadedFile::fake()->image('bocor.jpg', 600, 600)],
        ])->assertRedirect();

        $ticket = MaintenanceTicket::query()->firstOrFail();
        $photo = MaintenanceTicketPhoto::query()->firstOrFail();

        $this->assertNotNull($ticket->room_id);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        Storage::disk('private')->assertExists($photo->path);
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);

        // Privasi tiket & foto
        $this->actingAs($otherTenant)->get("/penyewa/keluhan/{$ticket->id}")->assertForbidden();
        $this->actingAs($otherTenant)->get("/files/keluhan/foto/{$photo->id}")->assertForbidden();
        $this->actingAs($tenant)->get("/files/keluhan/foto/{$photo->id}")->assertOk();
        $this->actingAs($admin)->get("/files/keluhan/foto/{$photo->id}")->assertOk();
    }

    public function test_admin_can_update_ticket_status_and_notify_tenant(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $tenant = $this->createActiveTenantWithRoom('6281230001111');

        $ticket = MaintenanceTicket::query()->create([
            'ticket_number' => 'TKT/TEST/0001',
            'tenant_id' => $tenant->id,
            'category' => 'electrical',
            'priority' => 'urgent',
            'status' => TicketStatus::Open,
            'title' => 'Sakelar konslet',
            'description' => 'Lampu depan berkedip keras.',
        ]);

        $this->actingAs($admin)->patch("/admin/keluhan/{$ticket->id}", [
            'status' => 'resolved',
            'priority' => 'urgent',
            'admin_notes' => 'Sakelar sudah diganti baru.',
            'notify_tenant' => true,
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertSame($admin->id, $ticket->handled_by);
        $this->assertNotNull($ticket->resolved_at);
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);
    }

    public function test_tenant_cannot_access_admin_stage_five_routes(): void
    {
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281230002222']);

        $this->actingAs($tenant)->get('/admin/keluhan')->assertForbidden();
        $this->actingAs($tenant)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($tenant)->get('/admin/notifikasi')->assertForbidden();
    }

    public function test_admin_can_update_kos_settings_and_normalize_owner_phone(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);

        $this->actingAs($admin)->put('/admin/pengaturan', [
            'kos_name' => 'KosKu Melati',
            'kos_address' => 'Jl. Teknik No. 10, Surabaya',
            'owner_name' => 'Pak Hendra',
            'owner_phone' => '0812-3456-7899',
            'contract_template' => '<p>Kontrak {{kos_name}}</p>',
        ])->assertRedirect();

        $this->assertSame('KosKu Melati', Setting::getValue('kos_name'));
        $this->assertSame('6281234567899', Setting::getValue('owner_phone'));
        $this->assertSame('<p>Kontrak {{kos_name}}</p>', Setting::getValue('contract_template'));
    }

    public function test_admin_can_view_notification_logs_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);

        $this->actingAs($admin)->get('/admin/notifikasi')->assertOk();
    }
}