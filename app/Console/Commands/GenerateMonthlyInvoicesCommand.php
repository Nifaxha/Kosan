<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Billing\InvoiceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyInvoicesCommand extends Command
{
    protected $signature = 'kos:generate-monthly-invoices {--date= : Tanggal target YYYY-MM-DD (default: hari ini WIB)}';

    protected $description = 'Generate tagihan bulanan otomatis untuk seluruh kontrak aktif secara idempoten';

    public function handle(InvoiceService $invoiceService): int
    {
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $dateOption = $this->option('date');
        $targetDate = is_string($dateOption) && $dateOption !== ''
            ? Carbon::parse($dateOption, $tz)
            : Carbon::now($tz);

        $count = $invoiceService->generateForPeriod($targetDate);
        $this->info("Tagihan baru dibuat untuk {$targetDate->format('Y-m')}: {$count} tagihan.");

        return self::SUCCESS;
    }
}