<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Billing\InvoiceService;
use Illuminate\Console\Command;

class SendInvoiceRemindersCommand extends Command
{
    protected $signature = 'kos:send-invoice-reminders';

    protected $description = 'Tandai tagihan terlambat dan kirim pengingat WhatsApp H-3, H, dan H+3';

    public function handle(InvoiceService $invoiceService): int
    {
        $result = $invoiceService->sendScheduledReminders();
        $this->info("Pengingat terkirim — H-3: {$result['h_minus_3']}, H: {$result['h']}, H+3: {$result['h_plus_3']}.");

        return self::SUCCESS;
    }
}