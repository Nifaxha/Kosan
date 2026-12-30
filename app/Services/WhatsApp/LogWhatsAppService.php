<?php

declare(strict_types=1);

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppServiceInterface;
use Illuminate\Support\Facades\Log;

class LogWhatsAppService implements WhatsAppServiceInterface
{
    public function providerName(): string
    {
        return 'log';
    }

    public function sendText(string $phone, string $message): array
    {
        Log::info('[WhatsApp:LOG] Pesan keluar', [
            'phone' => $phone,
            'message' => $message,
        ]);

        return [
            'success' => true,
            'response' => ['mode' => 'log', 'timestamp' => now()->toIso8601String()],
            'error' => null,
        ];
    }
}