<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentSettlementService
{
    public function __construct(
        private readonly ReceiptPdfService $receiptPdfService,
    ) {}

    /**
     * Settle transaksi QRIS secara idempoten (aman jika webhook dikirim berulang).
     *
     * @param array<string, mixed> $payload
     */
    public function settleFromMidtrans(Payment $payment, array $payload): bool
    {
        $shouldDispatchWa = false;
        $writtenPath = null;
        $settledInvoice = null;

        try {
            DB::transaction(function () use (
                $payment,
                $payload,
                &$shouldDispatchWa,
                &$writtenPath,
                &$settledInvoice,
            ): void {
                $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                $lockedInvoice = Invoice::query()
                    ->with(['tenant', 'room', 'contract'])
                    ->lockForUpdate()
                    ->findOrFail($lockedPayment->invoice_id);

                // Jika sudah pernah lunas/settlement, abaikan duplikasi dengan aman
                if ($lockedPayment->status === PaymentStatus::Settlement && $lockedInvoice->status === InvoiceStatus::Paid) {
                    $lockedPayment->update([
                        'raw_webhook_payload' => $payload,
                    ]);

                    return;
                }

                $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));

                $lockedPayment->update([
                    'status' => PaymentStatus::Settlement,
                    'midtrans_transaction_id' => isset($payload['transaction_id'])
                        ? (string) $payload['transaction_id']
                        : $lockedPayment->midtrans_transaction_id,
                    'raw_webhook_payload' => $payload,
                    'settled_at' => $now,
                ]);

                if ($lockedInvoice->status !== InvoiceStatus::Paid) {
                    $receiptNumber = $lockedInvoice->receipt_number ?: $this->generateReceiptNumber($now);

                    $lockedInvoice->update([
                        'status' => InvoiceStatus::Paid,
                        'paid_at' => $now,
                        'paid_method' => PaymentMethod::QrisMidtrans,
                        'receipt_number' => $receiptNumber,
                    ]);

                    $pdfPath = $this->receiptPdfService->storePdf($lockedInvoice, $lockedPayment);
                    $writtenPath = $pdfPath;
                    $lockedInvoice->update(['receipt_pdf_path' => $pdfPath]);

                    $settledInvoice = $lockedInvoice;
                    $shouldDispatchWa = true;
                }
            });
        } catch (Throwable $e) {
            if ($writtenPath !== null) {
                Storage::disk('private')->delete($writtenPath);
            }

            throw $e;
        }

        if ($shouldDispatchWa && $settledInvoice instanceof Invoice) {
            $this->dispatchReceiptWa($settledInvoice);
        }

        return $shouldDispatchWa;
    }

    /**
     * Tandai status non-sukses Midtrans (expire/cancel/deny/failure) tanpa menurunkan status settlement.
     *
     * @param array<string, mixed> $payload
     */
    public function markNonSettledFromMidtrans(Payment $payment, PaymentStatus $status, array $payload): void
    {
        DB::transaction(function () use ($payment, $status, $payload): void {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status === PaymentStatus::Settlement) {
                return;
            }

            $locked->update([
                'status' => $status,
                'midtrans_transaction_id' => isset($payload['transaction_id'])
                    ? (string) $payload['transaction_id']
                    : $locked->midtrans_transaction_id,
                'raw_webhook_payload' => $payload,
            ]);
        });
    }

    public function markCashPaid(Invoice $invoice, User $admin, ?string $notes = null): Invoice
    {
        $writtenPath = null;

        try {
            $updated = DB::transaction(function () use ($invoice, $admin, $notes, &$writtenPath): Invoice {
                $locked = Invoice::query()
                    ->with(['tenant', 'room', 'contract'])
                    ->lockForUpdate()
                    ->findOrFail($invoice->id);

                if (! in_array($locked->status, [InvoiceStatus::Unpaid, InvoiceStatus::Overdue], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya tagihan Belum Dibayar atau Terlambat yang dapat ditandai lunas tunai.',
                    ]);
                }

                // Batalkan pembayaran QRIS yang masih pending
                Payment::query()
                    ->where('invoice_id', $locked->id)
                    ->where('status', PaymentStatus::Pending)
                    ->update(['status' => PaymentStatus::Cancel]);

                $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));
                $orderId = 'CASH-'.$locked->id.'-'.$now->format('YmdHis');

                $payment = Payment::query()->create([
                    'invoice_id' => $locked->id,
                    'recorded_by' => $admin->id,
                    'order_id' => $orderId,
                    'method' => PaymentMethod::Cash,
                    'amount' => $locked->total_amount,
                    'status' => PaymentStatus::Settlement,
                    'settled_at' => $now,
                    'notes' => $notes,
                ]);

                $receiptNumber = $this->generateReceiptNumber($now);
                $locked->update([
                    'status' => InvoiceStatus::Paid,
                    'paid_at' => $now,
                    'paid_method' => PaymentMethod::Cash,
                    'receipt_number' => $receiptNumber,
                ]);

                $pdfPath = $this->receiptPdfService->storePdf($locked, $payment);
                $writtenPath = $pdfPath;
                $locked->update(['receipt_pdf_path' => $pdfPath]);

                return $locked;
            });
        } catch (Throwable $e) {
            if ($writtenPath !== null) {
                Storage::disk('private')->delete($writtenPath);
            }

            throw $e;
        }

        $this->dispatchReceiptWa($updated);

        return $updated;
    }

    private function generateReceiptNumber(Carbon $now): string
    {
        $prefix = 'KWT/'.$now->format('Y/m').'/';

        $last = Invoice::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('receipt_number')
            ->lockForUpdate()
            ->value('receipt_number');

        $seq = 1;
        if (is_string($last)) {
            $seq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function dispatchReceiptWa(Invoice $invoice): void
    {
        $amount = Rupiah::format($invoice->total_amount);
        $method = $invoice->paid_method_label ?? '-';
        $url = route('files.invoices.receipt', ['invoice' => $invoice->id, 'download' => 1]);

        SendWhatsAppMessageJob::dispatch(
            $invoice->tenant->phone,
            "Halo {$invoice->tenant->name}, pembayaran tagihan *{$invoice->invoice_number}* (periode *{$invoice->period_label}*, kamar {$invoice->room->code}) sebesar *{$amount}* via *{$method}* telah *LUNAS*.\n"
            ."Nomor Kuitansi: {$invoice->receipt_number}\n"
            ."Unduh kuitansi PDF (login terlebih dahulu): {$url}",
            'invoice_paid_receipt',
            Invoice::class,
            $invoice->id,
        );
    }
}