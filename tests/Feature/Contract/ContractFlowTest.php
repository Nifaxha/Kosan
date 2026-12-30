<?php

declare(strict_types=1);

namespace Tests\Feature\Contract;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Models\TenantProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContractFlowTest extends TestCase
{
    use RefreshDatabase;

    // PNG valid 1x1 transparan
    private const VALID_PNG_DATA_URL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function createRoom(string $code, int $price = 1000000, RoomStatus $status = RoomStatus::Available): Room
    {
        return Room::query()->create([
            'code' => $code,
            'name' => "Kamar {$code}",
            'slug' => strtolower("kamar-{$code}"),
            'floor' => 1,
            'dimensions' => '3x4 m',
            'monthly_price' => $price,
            'deposit_amount' => 300000,
            'status' => $status,
            'is_published' => true,
        ]);
    }

    public function test_admin_can_create_contract_with_capped_billing_day_from_start_date(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281234567890']);
        $room = $this->createRoom('A-101', 1200000);

        $this->actingAs($admin)->post('/admin/kontrak', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-12-31',
            'end_date' => '2027-12-30',
            'billing_day_mode' => 'contract_start',
            'send_now' => true,
        ])->assertRedirect();

        $contract = Contract::query()->firstOrFail();
        $this->assertSame(28, $contract->billing_day);
        $this->assertSame(ContractStatus::PendingSignature, $contract->status);
        $this->assertStringContainsString($tenant->name, $contract->rendered_content);

        Queue::assertPushed(
            SendWhatsAppMessageJob::class,
            static fn (SendWhatsAppMessageJob $job): bool => $job->templateName === 'contract_signature_requested',
        );
    }

    public function test_tenant_can_sign_contract_creates_private_pdf_hash_and_occupies_room(): void
    {
        Storage::fake('private');
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281234567890']);
        $room = $this->createRoom('A-101', 1200000, RoomStatus::Booked);
        $altRoom = $this->createRoom('A-102', 1100000, RoomStatus::Available);

        $survey = SurveyBooking::query()->create([
            'booking_code' => 'SRV-SIGN-1',
            'room_id' => $room->id,
            'visitor_name' => 'Calon Lain',
            'visitor_phone' => '081988887777',
            'scheduled_date' => Carbon::now('Asia/Jakarta')->addDays(2)->format('Y-m-d'),
            'scheduled_time' => '11:00',
            'status' => SurveyStatus::Approved,
        ]);

        $this->actingAs($admin)->post('/admin/kontrak', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-12-30',
            'end_date' => '2027-12-29',
            'billing_day_mode' => 'custom',
            'billing_day' => 5,
            'send_now' => true,
        ]);

        $contract = Contract::query()->firstOrFail();

        $this->actingAs($tenant)
            ->post("/penyewa/kontrak/{$contract->id}/tanda-tangan", [
                'signature' => self::VALID_PNG_DATA_URL,
                'agreed' => '1',
            ])
            ->assertRedirect();

        $contract->refresh();
        $this->assertSame(ContractStatus::Active, $contract->status);
        $this->assertNotNull($contract->signed_at);
        $this->assertNotNull($contract->signed_ip);
        $this->assertSame(64, strlen((string) $contract->document_hash));

        // Pastikan file PDF & PNG berada di disk privat dan hash SHA-256 cocok 100%
        Storage::disk('private')->assertExists((string) $contract->signature_image_path);
        Storage::disk('private')->assertExists((string) $contract->signed_pdf_path);
        $pdfBytes = Storage::disk('private')->get((string) $contract->signed_pdf_path);
        $this->assertSame(hash('sha256', (string) $pdfBytes), $contract->document_hash);

        // Kamar menjadi Terisi & survei mendatang batal otomatis
        $this->assertSame(RoomStatus::Occupied, $room->fresh()->status);
        $this->assertSame(SurveyStatus::Cancelled, $survey->fresh()->status);

        Queue::assertPushed(
            SendWhatsAppMessageJob::class,
            static fn (SendWhatsAppMessageJob $job): bool => $job->templateName === 'survey_cancelled_room_occupied'
                && str_contains($job->message, $altRoom->name),
        );
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281234567890']);
        $room = $this->createRoom('A-101');

        Queue::fake();
        $this->actingAs($admin)->post('/admin/kontrak', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-12-30',
            'end_date' => '2027-12-29',
            'billing_day_mode' => 'contract_start',
            'send_now' => true,
        ]);

        $contract = Contract::query()->firstOrFail();

        $this->actingAs($tenant)
            ->post("/penyewa/kontrak/{$contract->id}/tanda-tangan", [
                'signature' => 'data:image/jpeg;base64,not-a-png',
                'agreed' => '1',
            ])
            ->assertSessionHasErrors('signature');
    }

    public function test_tenant_cannot_access_other_tenants_contract_or_ktp(): void
    {
        Storage::fake('private');

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $ownerTenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281234567890']);
        $otherTenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281299999999']);
        $room = $this->createRoom('A-101');

        $ktpPath = Storage::disk('private')->putFile("ktp/{$ownerTenant->id}", UploadedFile::fake()->image('ktp.jpg'));
        $profile = TenantProfile::query()->create([
            'user_id' => $ownerTenant->id,
            'ktp_path' => $ktpPath,
        ]);

        Queue::fake();
        $this->actingAs($admin)->post('/admin/kontrak', [
            'room_id' => $room->id,
            'tenant_id' => $ownerTenant->id,
            'start_date' => '2026-12-30',
            'end_date' => '2027-12-29',
            'billing_day_mode' => 'contract_start',
            'send_now' => true,
        ]);

        $contract = Contract::query()->firstOrFail();
        $this->actingAs($ownerTenant)->post("/penyewa/kontrak/{$contract->id}/tanda-tangan", [
            'signature' => self::VALID_PNG_DATA_URL,
            'agreed' => '1',
        ]);

        // Penyewa lain ditolak (403)
        $this->actingAs($otherTenant)->get("/penyewa/kontrak/{$contract->id}")->assertForbidden();
        $this->actingAs($otherTenant)->get("/files/kontrak/{$contract->id}/pdf")->assertForbidden();
        $this->actingAs($otherTenant)->get("/files/ktp/{$profile->id}")->assertForbidden();

        // Pemilik & admin diizinkan
        $this->actingAs($ownerTenant)->get("/files/kontrak/{$contract->id}/pdf")->assertOk();
        $this->actingAs($ownerTenant)->get("/files/ktp/{$profile->id}")->assertOk();
        $this->actingAs($admin)->get("/files/ktp/{$profile->id}")->assertOk();
    }

    public function test_expiry_reminder_command_sends_once_for_contracts_within_30_days(): void
    {
        Queue::fake();

        $tenantA = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281200000001']);
        $tenantB = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281200000002']);
        $roomA = $this->createRoom('A-01');
        $roomB = $this->createRoom('A-02');
        $tz = 'Asia/Jakarta';

        Contract::query()->create([
            'contract_number' => 'KTR/EXP/001',
            'room_id' => $roomA->id,
            'tenant_id' => $tenantA->id,
            'start_date' => Carbon::now($tz)->subYear()->format('Y-m-d'),
            'end_date' => Carbon::now($tz)->addDays(25)->format('Y-m-d'),
            'billing_day_mode' => 'contract_start',
            'billing_day' => 10,
            'monthly_rent' => 1000000,
            'deposit_amount' => 0,
            'rendered_content' => '<p>Test</p>',
            'status' => ContractStatus::Active,
        ]);

        Contract::query()->create([
            'contract_number' => 'KTR/EXP/002',
            'room_id' => $roomB->id,
            'tenant_id' => $tenantB->id,
            'start_date' => Carbon::now($tz)->subMonths(2)->format('Y-m-d'),
            'end_date' => Carbon::now($tz)->addDays(60)->format('Y-m-d'),
            'billing_day_mode' => 'contract_start',
            'billing_day' => 10,
            'monthly_rent' => 1000000,
            'deposit_amount' => 0,
            'rendered_content' => '<p>Test</p>',
            'status' => ContractStatus::Active,
        ]);

        $this->artisan('kos:send-contract-expiry-reminders')->assertSuccessful();
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);

        // Eksekusi kedua tidak mengirim ulang
        $this->artisan('kos:send-contract-expiry-reminders')->assertSuccessful();
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);
    }
}