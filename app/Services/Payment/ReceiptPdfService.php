<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Support\Rupiah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ReceiptPdfService
{
    public function storePdf(Invoice $invoice, Payment $payment): string
    {
        $invoice->loadMissing(['tenant', 'room', 'contract']);

        $paidAt = ($invoice->paid_at ?? now())->copy()->timezone(config('kos.timezone', 'Asia/Jakarta'));

        $bytes = Pdf::loadView('pdf.receipt', [
            'invoice' => $invoice,
            'payment' => $payment,
            'kosName' => Setting::getValue('kos_name', config('kos.name', 'KosKu')),
            'kosAddress' => Setting::getValue('kos_address', 'Alamat Kos belum diatur'),
            'ownerName' => Setting::getValue('owner_name', 'Pemilik Kos'),
            'paidAtFormatted' => $paidAt->locale('id')->translatedFormat('d F Y H:i').' WIB',
            'baseFormatted' => Rupiah::format($invoice->base_amount),
            'extraFormatted' => Rupiah::format($invoice->extra_amount),
            'discountFormatted' => Rupiah::format($invoice->discount_amount),
            'totalFormatted' => Rupiah::format($invoice->total_amount),
        ])->setPaper('a4', 'portrait')->output();

        $safeNumber = str_replace(['/', '\\', ' '], '-', (string) ($invoice->receipt_number ?? $invoice->invoice_number));
        $path = "receipts/{$invoice->id}/kuitansi-{$safeNumber}.pdf";

        Storage::disk('private')->put($path, $bytes);

        return $path;
    }
}