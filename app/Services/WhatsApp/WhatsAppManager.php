<?php

declare(strict_types=1);

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppServiceInterface;
use InvalidArgumentException;

class WhatsAppManager
{
    public function driver(?string $name = null): WhatsAppServiceInterface
    {
        $driver = $name ?? (string) config('kos.whatsapp.driver', 'log');

        return match ($driver) {
            'log' => new LogWhatsAppService(),
            default => throw new InvalidArgumentException("Driver WhatsApp [{$driver}] belum dikonfigurasi."),
        };
    }
}