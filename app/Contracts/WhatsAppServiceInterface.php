<?php

declare(strict_types=1);

namespace App\Contracts;

interface WhatsAppServiceInterface
{
    public function providerName(): string;

    /**
     * @return array{success: bool, response: array<string, mixed>, error: ?string}
     */
    public function sendText(string $phone, string $message): array;
}