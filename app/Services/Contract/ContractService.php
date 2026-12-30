<?php

declare(strict_types=1);

namespace App\Services\Contract;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use App\Models\Room;
use App\Models\User;
use App\Services\Room\RoomStatusService;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContractService
{
    public function __construct(
        private readonly ContractTemplateService $templateService,
        private readonly ContractPdfService $pdfService,
        private readonly RoomStatusService $roomStatusService,
    ) {}

    /**
     * @param array{
     *     room_id: int,
     *     tenant_id: int,
     *     start_date: string,
     *     end_date: string,
     *     billing_day_mode: string,
     *     billing_day?: ?int,
     *     monthly_rent?: ?int,
     *     deposit_amount?: ?int,
     *     send_now?: bool
     * } $data
     */
    public function create(array $data, User $admin): Contract
    {
        $contract = DB::transaction(function () use ($data, $admin): Contract {
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);
            $tenant = User::query()->with('tenantProfile')->findOrFail($data['tenant_id']);

            if (! $tenant->isTenant()) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Pengguna yang dipilih bukan akun penyewa.',
                ]);
            }

            $overlappingActive = Contract::query()
                ->where('room_id', $room->id)
                ->where('status', ContractStatus::Active)
                ->whereDate('end_date', '>=', $data['start_date'])
                ->exists();

            if ($overlappingActive) {
                throw ValidationException::withMessages([
                    'room_id' => "Kamar {$room->code} masih memiliki kontrak aktif pada periode tersebut.",
                ]);
            }

            $mode = BillingDayMode::from($data['billing_day_mode']);
            $billingDay = $this->resolveBillingDay($mode, $data['start_date'], $data['billing_day'] ?? null);
            $monthlyRent = isset($data['monthly_rent']) && $data['monthly_rent'] !== null
                ? (int) $data['monthly_rent']
                : $room->monthly_price;
            $depositAmount = isset($data['deposit_amount']) && $data['deposit_amount'] !== null
                ? (int) $data['deposit_amount']
                : $room->deposit_amount;

            $contractNumber = $this->generateContractNumber($data['start_date']);
            $rendered = $this->templateService->render(
                contractNumber: $contractNumber,
                room: $room,
                tenant: $tenant,
                startDate: $data['start_date'],
                endDate: $data['end_date'],
                monthlyRent: $monthlyRent,
                depositAmount: $depositAmount,
                billingDayMode: $mode,
                billingDay: $billingDay,
            );

            $status = ($data['send_now'] ?? true)
                ? ContractStatus::PendingSignature
                : ContractStatus::Draft;

            return Contract::query()->create([
                'contract_number' => $contractNumber,
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'template_version' => ContractTemplateService::VERSION,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'billing_day_mode' => $mode,
                'billing_day' => $billingDay,
                'monthly_rent' => $monthlyRent,
                'deposit_amount' => $depositAmount,
                'rendered_content' => $rendered,
                'status' => $status,
                'created_by' => $admin->id,
            ]);
        });

        $contract->load(['room', 'tenant']);

        if ($contract->status === ContractStatus::PendingSignature) {
            $this->dispatchSignatureRequestNotification($contract);
        }

        return $contract;
    }

    public function sendForSignature(Contract $contract): Contract
    {
        if ($contract->status !== ContractStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Hanya kontrak berstatus Draf yang dapat dikirim untuk ditandatangani.',
            ]);
        }

        $contract->update(['status' => ContractStatus::PendingSignature]);
        $contract->load(['room', 'tenant']);

        $this->dispatchSignatureRequestNotification($contract);

        return $contract;
    }

    public function sign(
        Contract $contract,
        User $tenant,
        string $signatureDataUrl,
        string $ipAddress,
        ?string $userAgent,
    ): Contract {
        $pngBytes = $this->decodeAndValidateSignature($signatureDataUrl);
        $signedAt = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));
        $safeAgent = $userAgent !== null ? mb_substr($userAgent, 0, 255) : null;
        $safeNumber = str_replace(['/', '\\', ' '], '-', $contract->contract_number);

        $signaturePath = "contracts/{$contract->id}/signature.png";
        $pdfPath = "contracts/{$contract->id}/kontrak-{$safeNumber}.pdf";
        $disk = Storage::disk('private');

        $writtenFiles = [];
        $roomToOccupy = null;

        try {
            $updated = DB::transaction(function () use (
                $contract,
                $tenant,
                $pngBytes,
                $signedAt,
                $ipAddress,
                $safeAgent,
                $signaturePath,
                $pdfPath,
                $disk,
                &$writtenFiles,
                &$roomToOccupy,
            ): Contract {
                $locked = Contract::query()
                    ->with(['room', 'tenant'])
                    ->lockForUpdate()
                    ->findOrFail($contract->id);

                if ($locked->tenant_id !== $tenant->id || $locked->status !== ContractStatus::PendingSignature) {
                    throw ValidationException::withMessages([
                        'signature' => 'Kontrak ini sudah tidak dapat ditandatangani.',
                    ]);
                }

                $pdfBytes = $this->pdfService->generateBytes(
                    $locked,
                    $pngBytes,
                    $signedAt,
                    $ipAddress,
                    $safeAgent,
                );
                $documentHash = hash('sha256', $pdfBytes);

                $disk->put($signaturePath, $pngBytes);
                $writtenFiles[] = $signaturePath;

                $disk->put($pdfPath, $pdfBytes);
                $writtenFiles[] = $pdfPath;

                $locked->update([
                    'status' => ContractStatus::Active,
                    'signature_image_path' => $signaturePath,
                    'signed_pdf_path' => $pdfPath,
                    'signed_at' => $signedAt,
                    'signed_ip' => $ipAddress,
                    'signed_user_agent' => $safeAgent,
                    'document_hash' => $documentHash,
                ]);

                $roomToOccupy = $locked->room;

                return $locked;
            });
        } catch (Throwable $e) {
            foreach ($writtenFiles as $file) {
                $disk->delete($file);
            }

            throw $e;
        }

        // Ubah status kamar menjadi Terisi (otomatis batalkan survei mendatang & kirim WA rekomendasi)
        if ($roomToOccupy && $roomToOccupy->status !== RoomStatus::Occupied) {
            $this->roomStatusService->changeStatus($roomToOccupy, RoomStatus::Occupied, $tenant);
        }

        $shortHash = substr((string) $updated->document_hash, 0, 12);
        $url = route('tenant.contracts.show', $updated->id);

        SendWhatsAppMessageJob::dispatch(
            $updated->tenant->phone,
            "Halo {$updated->tenant->name}, kontrak sewa *{$updated->contract_number}* untuk kamar *{$updated->room->name}* ({$updated->room->code}) telah *AKTIF*.\n"
            ."Hash Dokumen: {$shortHash}...\n"
            ."Unduh PDF kontrak Anda di: {$url}",
            'contract_signed',
            Contract::class,
            $updated->id,
        );

        return $updated;
    }

    public function terminate(Contract $contract, User $admin, ?string $notes = null): Contract
    {
        if (! in_array($contract->status, [ContractStatus::Active, ContractStatus::PendingSignature, ContractStatus::Draft], true)) {
            throw ValidationException::withMessages([
                'status' => 'Kontrak ini sudah berakhir atau diakhiri.',
            ]);
        }

        return DB::transaction(function () use ($contract, $notes): Contract {
            $locked = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            $room = Room::query()->lockForUpdate()->findOrFail($locked->room_id);

            $locked->update([
                'status' => ContractStatus::Terminated,
                'terminated_at' => now(),
                'termination_notes' => $notes,
            ]);

            if ($room->status === RoomStatus::Occupied) {
                $hasOtherActive = Contract::query()
                    ->where('room_id', $room->id)
                    ->where('status', ContractStatus::Active)
                    ->exists();

                if (! $hasOtherActive) {
                    $room->update(['status' => RoomStatus::Available]);
                }
            }

            return $locked->load(['room', 'tenant']);
        });
    }

    public function resolveBillingDay(BillingDayMode $mode, string $startDate, ?int $customDay): int
    {
        if ($mode === BillingDayMode::ContractStart) {
            return min(28, (int) Carbon::parse($startDate)->day);
        }

        return max(1, min(28, (int) ($customDay ?? 1)));
    }

    private function generateContractNumber(string $startDate): string
    {
        $carbon = Carbon::parse($startDate);
        $prefix = 'KTR/'.$carbon->format('Y/m').'/';

        $lastNumber = Contract::query()
            ->where('contract_number', 'like', $prefix.'%')
            ->orderByDesc('contract_number')
            ->lockForUpdate()
            ->value('contract_number');

        $seq = 1;
        if (is_string($lastNumber)) {
            $tail = (int) substr($lastNumber, strlen($prefix));
            $seq = $tail + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function dispatchSignatureRequestNotification(Contract $contract): void
    {
        $url = route('tenant.contracts.show', $contract->id);
        $rent = Rupiah::format($contract->monthly_rent);

        SendWhatsAppMessageJob::dispatch(
            $contract->tenant->phone,
            "Halo {$contract->tenant->name}, kontrak sewa kamar *{$contract->room->name}* ({$contract->room->code}) sebesar {$rent}/bulan siap ditandatangani secara digital.\n"
            ."Nomor Kontrak: {$contract->contract_number}\n"
            ."Silakan login dengan nomor WA ini dan tanda tangani di: {$url}",
            'contract_signature_requested',
            Contract::class,
            $contract->id,
        );
    }

    private function decodeAndValidateSignature(string $dataUrl): string
    {
        $prefix = 'data:image/png;base64,';
        if (! str_starts_with($dataUrl, $prefix)) {
            throw ValidationException::withMessages([
                'signature' => 'Format tanda tangan tidak valid. Gunakan kanvas tanda tangan yang tersedia.',
            ]);
        }

        $encoded = substr($dataUrl, strlen($prefix));
        $binary = base64_decode($encoded, true);

        if ($binary === false || strlen($binary) < 32 || strlen($binary) > 512000) {
            throw ValidationException::withMessages([
                'signature' => 'Data tanda tangan tidak valid atau melebihi batas ukuran (500 KB).',
            ]);
        }

        if (! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            throw ValidationException::withMessages([
                'signature' => 'Gambar tanda tangan harus berupa file PNG asli.',
            ]);
        }

        $info = @getimagesizefromstring($binary);
        if (! is_array($info) || ($info['mime'] ?? null) !== 'image/png') {
            throw ValidationException::withMessages([
                'signature' => 'File tanda tangan tidak terbaca sebagai gambar PNG yang valid.',
            ]);
        }

        return $binary;
    }
}