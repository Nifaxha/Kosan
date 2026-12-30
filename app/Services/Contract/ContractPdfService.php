<?php

declare(strict_types=1);

namespace App\Services\Contract;

use App\Models\Contract;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

class ContractPdfService
{
    public function generateBytes(
        Contract $contract,
        string $signaturePngBytes,
        CarbonInterface $signedAt,
        string $signedIp,
        ?string $signedUserAgent,
    ): string {
        $contract->loadMissing(['tenant', 'room']);

        $pdf = Pdf::loadView('pdf.contract', [
            'contract' => $contract,
            'kosName' => Setting::getValue('kos_name', config('kos.name', 'KosKu')),
            'kosAddress' => Setting::getValue('kos_address', 'Alamat Kos belum diatur'),
            'ownerName' => Setting::getValue('owner_name', 'Pemilik Kos'),
            'signatureDataUri' => 'data:image/png;base64,'.base64_encode($signaturePngBytes),
            'signedAtFormatted' => $signedAt->copy()->timezone(config('kos.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('l, d F Y H:i:s').' WIB',
            'signedIp' => $signedIp,
            'signedUserAgent' => $signedUserAgent ?: '-',
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }
}