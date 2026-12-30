<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\PaymentSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransClient $midtransClient,
        PaymentSettlementService $settlementService,
    ): JsonResponse {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $txStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', 'accept');

        if (! $midtransClient->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        // Tangani ping uji dari dashboard Midtrans (tanpa data order lokal)
        if (str_starts_with($orderId, 'payment_notif_test_')) {
            return response()->json(['message' => 'Test notification diterima.']);
        }

        $payment = Payment::query()->where('order_id', $orderId)->first();
        if (! $payment) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        if (! is_numeric($grossAmount) || abs((float) $grossAmount - $payment->amount) > 0.001) {
            return response()->json(['message' => 'Nominal transaksi tidak sesuai.'], 422);
        }

        $payload = $request->all();

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $newlySettled = $settlementService->settleFromMidtrans($payment, $payload);

            return response()->json([
                'message' => $newlySettled ? 'Pembayaran berhasil dilunasi.' : 'Sudah diproses sebelumnya (idempoten).',
            ]);
        }

        $mapped = PaymentStatus::tryFrom($txStatus);
        if ($mapped !== null && in_array($mapped, [
            PaymentStatus::Expire,
            PaymentStatus::Cancel,
            PaymentStatus::Deny,
            PaymentStatus::Failure,
        ], true)) {
            $settlementService->markNonSettledFromMidtrans($payment, $mapped, $payload);
        }

        return response()->json(['message' => 'Status diperbarui.']);
    }
}