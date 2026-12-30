<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransClient
{
    public function baseUrl(): string
    {
        return (bool) config('services.midtrans.is_production', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Charge QRIS dinamis melalui Midtrans Core API (POST /v2/charge).
     *
     * @return array{
     *     transaction_id: ?string,
     *     acquirer: string,
     *     qr_string: ?string,
     *     qr_url: ?string,
     *     expires_at: Carbon,
     *     raw: array<string, mixed>
     * }
     */
    public function chargeQris(Invoice $invoice, string $orderId): array
    {
        $invoice->loadMissing(['tenant', 'room']);
        $acquirer = (string) config('services.midtrans.qris_acquirer', 'gopay');
        $expiryMinutes = max(5, min(1440, (int) config('services.midtrans.qris_expiry_minutes', 60)));
        $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $invoice->total_amount,
            ],
            'qris' => [
                'acquirer' => $acquirer,
            ],
            'item_details' => [
                [
                    'id' => $invoice->invoice_number,
                    'price' => $invoice->total_amount,
                    'quantity' => 1,
                    'name' => mb_substr("Sewa {$invoice->room->code} {$invoice->period_label}", 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => mb_substr($invoice->tenant->name, 0, 50),
                'phone' => $invoice->tenant->phone,
                ...(($invoice->tenant->email) ? ['email' => $invoice->tenant->email] : []),
            ],
            'custom_expiry' => [
                'order_time' => $now->format('Y-m-d H:i:s O'),
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ];

        $response = $this->http()->post($this->baseUrl().'/v2/charge', $payload);
        $body = $response->json();

        if (! $response->successful() || ! is_array($body)) {
            $message = is_array($body) ? (string) ($body['status_message'] ?? 'Gagal menghubungi Midtrans.') : 'Gagal menghubungi Midtrans.';
            throw new RuntimeException("Midtrans QRIS error: {$message}");
        }

        $statusCode = (string) ($body['status_code'] ?? '');
        if (! in_array($statusCode, ['200', '201'], true)) {
            throw new RuntimeException('Midtrans menolak permintaan QRIS: '.($body['status_message'] ?? "status {$statusCode}"));
        }

        $qrUrl = $this->extractQrUrl($body['actions'] ?? []);
        $expiresAt = isset($body['expiry_time'])
            ? Carbon::parse((string) $body['expiry_time'], config('kos.timezone', 'Asia/Jakarta'))
            : $now->copy()->addMinutes($expiryMinutes);

        return [
            'transaction_id' => isset($body['transaction_id']) ? (string) $body['transaction_id'] : null,
            'acquirer' => (string) ($body['acquirer'] ?? $acquirer),
            'qr_string' => isset($body['qr_string']) ? (string) $body['qr_string'] : null,
            'qr_url' => $qrUrl,
            'expires_at' => $expiresAt,
            'raw' => $body,
        ];
    }

    /**
     * Cek status transaksi langsung ke Midtrans (GET /v2/{order_id}/status).
     *
     * @return array<string, mixed>
     */
    public function getStatus(string $orderId): array
    {
        $response = $this->http()->get($this->baseUrl().'/v2/'.rawurlencode($orderId).'/status');
        $body = $response->json();

        if (! is_array($body)) {
            throw new RuntimeException('Respons status Midtrans tidak valid.');
        }

        return $body;
    }

    /**
     * Verifikasi signature_key menggunakan Signature Secret Key Midtrans.
     * Mendukung rotasi kunci lewat MIDTRANS_PREVIOUS_SIGNATURE_SECRET_KEY.
     * Pastikan $grossAmount dikirim sebagai string mentah dari payload (jangan di-cast ke angka).
     */
    public function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $receivedSignature,
    ): bool {
        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $receivedSignature === '') {
            return false;
        }

        $candidates = array_filter([
            (string) config('services.midtrans.signature_secret_key', ''),
            (string) config('services.midtrans.previous_signature_secret_key', ''),
        ], static fn (string $k): bool => $k !== '');

        // Fallback khusus merchant lama yang belum memisahkan Signature Secret Key dari Server Key
        if ($candidates === []) {
            $serverKey = (string) config('services.midtrans.server_key', '');
            if ($serverKey !== '') {
                $candidates[] = $serverKey;
            }
        }

        $received = strtolower($receivedSignature);
        foreach ($candidates as $secret) {
            $expected = strtolower(hash('sha512', $orderId.$statusCode.$grossAmount.$secret));
            if (hash_equals($expected, $received)) {
                return true;
            }
        }

        return false;
    }

    private function http(): PendingRequest
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diatur di file .env.');
        }

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /**
     * @param array<int, mixed> $actions
     */
    private function extractQrUrl(array $actions): ?string
    {
        $fallback = null;
        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }

            $name = (string) ($action['name'] ?? '');
            $url = isset($action['url']) ? (string) $action['url'] : null;

            if ($name === 'generate-qr-code-v2' && $url) {
                return $url;
            }
            if ($name === 'generate-qr-code' && $url) {
                $fallback = $url;
            }
        }

        return $fallback;
    }
}