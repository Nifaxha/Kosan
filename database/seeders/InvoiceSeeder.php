<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Payment\ReceiptPdfService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $contract = Contract::query()->where('contract_number', 'KTR/DEMO/0001')->first();
        if (! $contract) {
            return;
        }

        $tz = config('kos.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->startOfDay();
        $receiptPdf = new ReceiptPdfService();

        // 1. Tagihan bulan lalu — LUNAS (dengan PDF kuitansi asli)
        $prevMonth = $today->copy()->subMonth();
        $paidInvoice = Invoice::query()->updateOrCreate(
            [
                'contract_id' => $contract->id,
                'period_year' => $prevMonth->year,
                'period_month' => $prevMonth->month,
            ],
            [
                'invoice_number' => 'INV/DEMO/0001',
                'room_id' => $contract->room_id,
                'tenant_id' => $contract->tenant_id,
                'due_date' => $prevMonth->copy()->day(min(28, $contract->billing_day))->format('Y-m-d'),
                'base_amount' => $contract->monthly_rent,
                'extra_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => $contract->monthly_rent,
                'status' => InvoiceStatus::Paid,
                'paid_at' => $prevMonth->copy()->day(min(28, $contract->billing_day))->setTime(10, 15),
                'paid_method' => PaymentMethod::Cash,
                'receipt_number' => 'KWT/DEMO/0001',
            ],
        );

        $paidPayment = Payment::query()->updateOrCreate(
            ['order_id' => 'CASH-DEMO-0001'],
            [
                'invoice_id' => $paidInvoice->id,
                'method' => PaymentMethod::Cash,
                'amount' => $paidInvoice->total_amount,
                'status' => PaymentStatus::Settlement,
                'settled_at' => $paidInvoice->paid_at,
                'notes' => 'Pembayaran demo tunai bulan lalu.',
            ],
        );

        $pdfPath = $receiptPdf->storePdf($paidInvoice, $paidPayment);
        $paidInvoice->update(['receipt_pdf_path' => $pdfPath]);

        // 2. Tagihan jatuh tempo 3 hari lagi (siap uji pengingat H-3 & bayar QRIS)
        $dueSoon = $today->copy()->addDays(3);
        Invoice::query()->updateOrCreate(
            [
                'contract_id' => $contract->id,
                'period_year' => $dueSoon->year,
                'period_month' => $dueSoon->month,
            ],
            [
                'invoice_number' => 'INV/DEMO/0002',
                'room_id' => $contract->room_id,
                'tenant_id' => $contract->tenant_id,
                'due_date' => $dueSoon->format('Y-m-d'),
                'base_amount' => $contract->monthly_rent,
                'extra_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => $contract->monthly_rent,
                'status' => InvoiceStatus::Unpaid,
            ],
        );
    }
}