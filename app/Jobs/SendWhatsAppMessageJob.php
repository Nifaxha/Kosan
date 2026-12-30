<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\WhatsAppServiceInterface;
use App\Models\NotificationLog;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 90];

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
        public readonly string $templateName,
        public readonly ?string $notifiableType = null,
        public readonly ?int $notifiableId = null,
    ) {}

    public function handle(WhatsAppServiceInterface $whatsApp): void
    {
        $normalized = PhoneNormalizer::normalize($this->phone);

        $log = NotificationLog::query()->create([
            'channel' => 'whatsapp',
            'provider' => $whatsApp->providerName(),
            'recipient_phone' => $normalized,
            'template_name' => $this->templateName,
            'message' => $this->message,
            'notifiable_type' => $this->notifiableType,
            'notifiable_id' => $this->notifiableId,
            'status' => 'queued',
        ]);

        $result = $whatsApp->sendText($normalized, $this->message);

        if (! $result['success']) {
            $log->update([
                'status' => 'failed',
                'provider_response' => $result['response'],
                'error_message' => $result['error'] ?? 'Gagal mengirim pesan WhatsApp.',
            ]);

            throw new RuntimeException($result['error'] ?? 'Pengiriman WA gagal.');
        }

        $log->update([
            'status' => 'sent',
            'provider_response' => $result['response'],
            'sent_at' => now(),
        ]);
    }
}