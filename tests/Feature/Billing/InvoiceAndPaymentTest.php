<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function seedActiveContract(string $phone = '6281234567890', int $billingDay = 10, int $rent = 1200000): Contract
    {
        $tz = 'Asia/Jakarta';
        $tenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => $phone]);
        $room = Room::query()->create([
            'code' => 'A-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Kamar Uji',
            'slug' => 'kamar-uji-'.fake()->unique()->numberBetween(1000, 9999),
            'floor' => 1,
            'dimensions' => '3x4 m',
            'monthly_price' => $rent,
            'deposit_amount' => 300000,
            'status' => RoomStatus::Occupied,
            'is_published' => true,
        ]);

        return Contract::query()->create([
            'contract_number' => 'KTR/TEST/'.fake()->unique()->numberBetween(1000, 9999),
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => Carbon::now($tz)->subMonths(2)->format('Y-m-d'),
            'end_date' => Carbon::now($tz)->addMonths(10)->format('Y-m-d'),
            'billing_day_mode' => BillingDayMode::Custom,
            'billing_day' => $billingDay,
            'monthly_rent' => $rent,
            'deposit_amount' => 300000,
            'rendered_content' => '<p>Kontrak uji</p>',
            'status' => ContractStatus::Active,
        ]);
    }

    public function test_monthly_invoice_generation_is_idempotent(): void
    {
        $this->seedActiveContract('6281200000001', 28, 1300000);

        $this->artisan('kos:generate-monthly-invoices', ['--date' => '2026-12-01'])->assertSuccessful();
        $this->assertDatabaseCount('invoices', 1);

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('2026-12-28', $invoice->due_date->format('Y-m-d'));
        $this->assertSame(1300000, $invoice->total_amount);

        // Jalankan dua kali — tidak boleh duplikat
        $this->artisan('kos:generate-monthly-invoices', ['--date' => '2026-12-15'])->assertSuccessful();
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_reminders_mark_overdue_and_dispatch_h_minus_3_h_and_h_plus_3_once(): void
    {
        Queue::fake();
        $tz = 'Asia/Jakarta';
        $today = Carbon::now($tz)->startOfDay();
        $contract = $this->seedActiveContract();

        $dates = [
            [$today->copy()->addDays(3), 2026, 1],
            [$today->copy(), 2026, 2],
            [$today->copy()->subDays(3), 2026, 3],
        ];

        foreach ($dates as [$date, $year, $month]) {
            Invoice::query()->create([
                'invoice_number' => "INV/REM/{$year}/{$month}",
                'contract_id' => $contract->id,
                'room_id' => $contract->room_id,
                'tenant_id' => $contract->tenant_id,
                'period_year' => $year,
                'period_month' => $month,
                'due_date' => $date->format('Y-m-d'),
                'base_amount' => 1000000,
                'total_amount' => 1000000,
                'status' => InvoiceStatus::Unpaid,
            ]);
        }

        $this->artisan('kos:send-invoice-reminders')->assertSuccessful();
        $this->assertSame(InvoiceStatus::Overdue, Invoice::query()->where('invoice_number', 'INV/REM/2026/3')->firstOrFail()->status);
        Queue::assertPushed(SendWhatsAppMessageJob::class, 3);

        // Eksekusi ulang tidak mengirim duplikat
        $this->artisan('kos:send-invoice-reminders')->assertSuccessful();
        Queue::assertPushed(SendWhatsAppMessageJob::class, 3);
    }

    public function test_tenant_qris_charge_reuses_valid_pending_payment(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-TEST');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'mid-tx-123',
                'acquirer' => 'gopay',
                'qr_string' => '000201010212MOCKQRIS',
                'actions' => [
                    ['name' => 'generate-qr-code-v2', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/mock/qr-code'],
                ],
                'expiry_time' => now()->addHour()->format('Y-m-d H:i:s'),
            ], 201),
        ]);

        $contract = $this->seedActiveContract();
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV/QRIS/0001',
            'contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'tenant_id' => $contract->tenant_id,
            'period_year' => 2026,
            'period_month' => 12,
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'base_amount' => 1200000,
            'total_amount' => 1200000,
            'status' => InvoiceStatus::Unpaid,
        ]);

        $tenant = $contract->tenant;
        $this->actingAs($tenant)->post("/penyewa/tagihan/{$invoice->id}/bayar-qris")->assertRedirect();
        $this->actingAs($tenant)->post("/penyewa/tagihan/{$invoice->id}/bayar-qris")->assertRedirect();

        Http::assertSentCount(1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('mid-tx-123', Payment::query()->firstOrFail()->midtrans_transaction_id);
    }

    public function test_webhook_verifies_signature_secret_key_amount_and_is_idempotent(): void
    {
        Storage::fake('private');
        Queue::fake();

        config()->set('services.midtrans.server_key', 'SB-Mid-server-KEY');
        config()->set('services.midtrans.signature_secret_key', 'SB-Mid-sig-SECRET-NEW');
        config()->set('services.midtrans.previous_signature_secret_key', 'SB-Mid-sig-SECRET-OLD');

        $contract = $this->seedActiveContract();
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV/WH/0001',
            'contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'tenant_id' => $contract->tenant_id,
            'period_year' => 2026,
            'period_month' => 12,
            'due_date' => now()->addDays(3)->format('Y-m-d'),
            'base_amount' => 1200000,
            'total_amount' => 1200000,
            'status' => InvoiceStatus::Unpaid,
        ]);

        $payment = Payment::query()->create([
            'invoice_id' => $invoice->id,
            'order_id' => 'KOS-WH-ORDER-1',
            'method' => PaymentMethod::QrisMidtrans,
            'amount' => 1200000,
            'status' => PaymentStatus::Pending,
        ]);

        $grossAmount = '1200000.00';
        $validSig = hash('sha512', $payment->order_id.'200'.$grossAmount.'SB-Mid-sig-SECRET-NEW');

        // 1. Signature salah -> 403
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => 'palsu',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // 2. Nominal salah (dengan signature valid) -> 422
        $wrongAmount = '500000.00';
        $wrongAmountSig = hash('sha512', $payment->order_id.'200'.$wrongAmount.'SB-Mid-sig-SECRET-NEW');
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $wrongAmount,
            'signature_key' => $wrongAmountSig,
            'transaction_status' => 'settlement',
        ])->assertStatus(422);

        // 3. Webhook valid -> 200, lunas, PDF kuitansi privat dibuat, WA terkirim
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $validSig,
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-final-001',
        ])->assertOk();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(PaymentMethod::QrisMidtrans, $invoice->paid_method);
        Storage::disk('private')->assertExists((string) $invoice->receipt_pdf_path);
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);

        // 4. Webhook duplikat (bahkan pakai kunci lama saat rotasi) -> 200 idempoten, tidak dobel WA
        $oldKeySig = hash('sha512', $payment->order_id.'200'.$grossAmount.'SB-Mid-sig-SECRET-OLD');
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $oldKeySig,
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-final-001',
        ])->assertOk();

        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);
    }

    public function test_admin_cash_payment_and_receipt_privacy(): void
    {
        Storage::fake('private');
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $otherTenant = User::factory()->create(['role' => UserRole::Tenant, 'phone' => '6281299999999']);
        $contract = $this->seedActiveContract('6281234567890');

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV/CASH/0001',
            'contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'tenant_id' => $contract->tenant_id,
            'period_year' => 2026,
            'period_month' => 12,
            'due_date' => now()->format('Y-m-d'),
            'base_amount' => 1200000,
            'total_amount' => 1200000,
            'status' => InvoiceStatus::Overdue,
        ]);

        $this->actingAs($admin)
            ->post("/admin/tagihan/{$invoice->id}/bayar-tunai", ['notes' => 'Diterima langsung'])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(PaymentMethod::Cash, $invoice->paid_method);
        Storage::disk('private')->assertExists((string) $invoice->receipt_pdf_path);
        Queue::assertPushed(SendWhatsAppMessageJob::class, 1);

        // Penyewa lain ditolak (403), pemilik & admin diizinkan
        $this->actingAs($otherTenant)->get("/penyewa/tagihan/{$invoice->id}")->assertForbidden();
        $this->actingAs($otherTenant)->get("/files/tagihan/{$invoice->id}/kuitansi")->assertForbidden();
        $this->actingAs($contract->tenant)->get("/files/tagihan/{$invoice->id}/kuitansi")->assertOk();
        $this->actingAs($admin)->get("/files/tagihan/{$invoice->id}/kuitansi")->assertOk();
    }
}