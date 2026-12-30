<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ContractStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendContractExpiryRemindersCommand extends Command
{
    protected $signature = 'kos:send-contract-expiry-reminders';

    protected $description = 'Kirim pengingat WhatsApp 30 hari sebelum kontrak sewa habis';

    public function handle(): int
    {
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->format('Y-m-d');
        $threshold = Carbon::now($tz)->addDays(30)->format('Y-m-d');

        $contracts = Contract::query()
            ->with(['tenant', 'room'])
            ->where('status', ContractStatus::Active)
            ->whereNull('expiry_reminded_at')
            ->whereDate('end_date', '>=', $today)
            ->whereDate('end_date', '<=', $threshold)
            ->get();

        $dispatched = 0;

        foreach ($contracts as $contract) {
            // Klaim atomik agar eksekusi scheduler ganda tidak mengirim pengingat dua kali
            $claimed = Contract::query()
                ->whereKey($contract->id)
                ->whereNull('expiry_reminded_at')
                ->update(['expiry_reminded_at' => now()]);

            if ($claimed === 0) {
                continue;
            }

            $endDateLabel = Carbon::parse($contract->end_date->format('Y-m-d'))
                ->locale('id')
                ->translatedFormat('d F Y');
            $daysLeft = max(0, (int) Carbon::parse($today)->diffInDays(Carbon::parse($contract->end_date->format('Y-m-d')), false));

            SendWhatsAppMessageJob::dispatch(
                $contract->tenant->phone,
                "Halo {$contract->tenant->name}, pengingat bahwa kontrak sewa Anda (*{$contract->contract_number}*) untuk kamar *{$contract->room->name}* ({$contract->room->code}) akan berakhir pada *{$endDateLabel}* ({$daysLeft} hari lagi).\n"
                .'Silakan konfirmasi kepada pemilik kos jika ingin memperpanjang sewa atau rencana selesai menempati kamar. Terima kasih!',
                'contract_expiry_h30',
                Contract::class,
                $contract->id,
            );

            $dispatched++;
        }

        $this->info("Pengingat kontrak H-30 terkirim ke antrean: {$dispatched} kontrak.");

        return self::SUCCESS;
    }
}